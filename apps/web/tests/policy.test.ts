import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import {
  apiEntryLine,
  assertSourceAllowed,
  computePolicy,
  findForbiddenMarker,
  isIsoDate,
  normalizePolicy,
  policySha256,
  policyVersion,
  resolveEffectiveDate,
} from '../scripts/lib/policy-core.mjs';

const root = path.resolve(__dirname, '..');
const fixture = path.join(root, 'tests/fixtures/policy/politica-de-datos.md');
const fixtureText = readFileSync(fixture, 'utf8');
// Golden value: what the API config must hold for the fixture.
const FIXTURE_SHA =
  '654d9d014b039ad740768a2eceec31fb5fdc3e983d6df4c66ac5f8d985c08fa3';

function runScript(args: string[], env: Record<string, string>) {
  try {
    const stdout = execFileSync('node', ['scripts/build-policy.mjs', ...args], {
      cwd: root,
      env: {
        PATH: process.env.PATH ?? '',
        ...env,
      } as unknown as NodeJS.ProcessEnv,
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'pipe'],
    });
    return { code: 0, stdout, stderr: '' };
  } catch (e) {
    const err = e as { status: number; stdout: string; stderr: string };
    return { code: err.status, stdout: err.stdout, stderr: err.stderr };
  }
}

describe('policy core', () => {
  it('finds draft markers with their line', () => {
    expect(findForbiddenMarker('ok\nEstado: BORRADOR\n')).toEqual({
      marker: 'Estado: BORRADOR',
      line: 2,
    });
    expect(findForbiddenMarker('a\nb {{x}}')).toEqual({
      marker: '{{',
      line: 2,
    });
    expect(findForbiddenMarker('[VALIDAR CON ABOGADO: x]')?.line).toBe(1);
    expect(findForbiddenMarker('versión borrador BORRADOR')?.marker).toBe(
      'BORRADOR',
    );
    expect(findForbiddenMarker(fixtureText)).toBeNull();
  });

  it('hash is stable, golden and changes with one character', () => {
    expect(policySha256(fixtureText)).toBe(FIXTURE_SHA);
    expect(policySha256(fixtureText)).toBe(policySha256(fixtureText));
    expect(policySha256(fixtureText.replace('Primer', 'Primero'))).not.toBe(
      FIXTURE_SHA,
    );
  });

  it('CRLF and LF give the same hash', () => {
    const crlf = fixtureText.replace(/\n/g, '\r\n');
    expect(normalizePolicy(crlf)).toBe(fixtureText);
    expect(policySha256(crlf)).toBe(FIXTURE_SHA);
  });

  it('version is YYYY-MM-DD-<5 hex of the sha> and fits 16 chars', () => {
    const p = computePolicy({ text: fixtureText, effectiveDate: '2026-12-01' });
    expect(p.version).toBe(`2026-12-01-${FIXTURE_SHA.slice(0, 5)}`);
    expect(p.version).toMatch(/^\d{4}-\d{2}-\d{2}-[0-9a-f]{5}$/);
    expect(p.version.length).toBeLessThanOrEqual(16);
    expect(() => policyVersion('2026-13-01', FIXTURE_SHA)).toThrow();
    expect(isIsoDate('2026-02-30')).toBe(false);
  });

  it('API entry line is what policy_versions needs', () => {
    const p = computePolicy({ text: fixtureText, effectiveDate: '2026-12-01' });
    expect(apiEntryLine(p)).toBe(`'${p.version}' => '${FIXTURE_SHA}',`);
  });
});

describe('build-policy.mjs', () => {
  const gen = path.join(tmpdir(), `policy-gen-${process.pid}`);
  const base = {
    POLICY_GENERATED_DIR: gen,
    POLICY_EFFECTIVE_DATE: '2026-12-01',
  };

  const tmp = mkdtempSync(path.join(tmpdir(), 'policy-src-'));
  const withText = (name: string, text: string) => {
    const f = path.join(tmp, name);
    writeFileSync(f, text);
    return f;
  };
  const on = { ...base, NEXT_PUBLIC_QUOTER_ENABLED: 'true' };

  it('builds the real reviewed policy when the quoter is enabled', () => {
    const r = runScript([], { ...on, POLICY_EFFECTIVE_DATE: '2026-12-11' });
    expect(r.code).toBe(0);
    const meta = readFileSync(path.join(gen, 'policy-meta.ts'), 'utf8');
    expect(meta).toMatch(/"2026-12-11-[0-9a-f]{5}"/);
  });

  it.each([
    ['Estado: BORRADOR', 'ok\nEstado: BORRADOR\n', 'line 2'],
    ['{{', 'a\nb\nc {{x}}', 'line 3'],
    ['[VALIDAR CON ABOGADO', 'x [VALIDAR CON ABOGADO: y]', 'line 1'],
    ['BORRADOR', 'ok\n\nun borrador', 'line 3'],
  ])('check:policy fails for %s with the line', (marker, text, line) => {
    const f = withText('p.md', text);
    const r = runScript(['--check'], {
      ...base,
      POLICY_SOURCE: f,
      GUARDIA_E2E: '1',
    });
    expect(r.code).not.toBe(0);
    expect(r.stderr).toContain(marker);
    expect(r.stderr).toContain(line);
  });

  it('refuses POLICY_SOURCE on CI and fixtures outside the e2e build', () => {
    const f = withText('ci.md', 'texto limpio');
    expect(
      runScript(['--check'], { ...base, CI: 'true', POLICY_SOURCE: f }).code,
    ).not.toBe(0);
    expect(
      runScript(['--check'], { ...base, POLICY_SOURCE: fixture }).code,
    ).not.toBe(0);
    expect(
      runScript(['--check'], {
        ...base,
        CI: 'true',
        POLICY_SOURCE: fixture,
        GUARDIA_E2E: '1',
      }).code,
    ).toBe(0);
  });

  it('does not fail on the draft when the quoter is disabled', () => {
    const r = runScript([], base);
    expect(r.code).toBe(0);
    expect(readFileSync(path.join(gen, 'policy-meta.ts'), 'utf8')).toContain(
      'POLICY_VERSION = ""',
    );
  });

  it('--check passes on the real reviewed policy even with the quoter disabled', () => {
    expect(
      runScript(['--check'], { ...base, POLICY_EFFECTIVE_DATE: '2026-12-11' })
        .code,
    ).toBe(0);
  });

  it('passes with the clean fixture and writes version and sha', () => {
    const r = runScript([], {
      ...base,
      NEXT_PUBLIC_QUOTER_ENABLED: 'true',
      POLICY_SOURCE: fixture,
      GUARDIA_E2E: '1',
    });
    expect(r.code).toBe(0);
    const meta = readFileSync(path.join(gen, 'policy-meta.ts'), 'utf8');
    expect(meta).toContain(`"2026-12-01-${FIXTURE_SHA.slice(0, 5)}"`);
    expect(meta).toContain(FIXTURE_SHA);
  });

  it('--entry prints the PHP line for the API config', () => {
    const r = runScript(['--entry'], {
      ...base,
      POLICY_SOURCE: fixture,
      GUARDIA_E2E: '1',
    });
    expect(r.stdout.trim()).toBe(
      `'2026-12-01-${FIXTURE_SHA.slice(0, 5)}' => '${FIXTURE_SHA}',`,
    );
  });

  it('rejects an invalid POLICY_EFFECTIVE_DATE', () => {
    const r = runScript(['--entry'], {
      ...base,
      POLICY_EFFECTIVE_DATE: '2026-1-1',
      POLICY_SOURCE: fixture,
      GUARDIA_E2E: '1',
    });
    expect(r.code).not.toBe(0);
    expect(r.stderr).toContain('POLICY_EFFECTIVE_DATE');
  });
});

describe('guards', () => {
  const resolved = '/repo/docs/legal/politica.md';
  it('source guard', () => {
    expect(() =>
      assertSourceAllowed({ ci: 'true', policySource: 'x', resolved }),
    ).toThrow();
    expect(() =>
      assertSourceAllowed({
        ci: 'true',
        e2e: '1',
        policySource: 'x',
        resolved,
      }),
    ).not.toThrow();
    expect(() =>
      assertSourceAllowed({
        resolved: '/r/apps/web/tests/fixtures/policy/a.md',
      }),
    ).toThrow();
    expect(() =>
      assertSourceAllowed({
        e2e: '1',
        resolved: '/r/tests/fixtures/policy/a.md',
      }),
    ).not.toThrow();
    expect(() => assertSourceAllowed({ resolved })).not.toThrow();
  });

  it('effective date: env, git, shallow, no git, untracked', () => {
    const f = '/x/p.md';
    expect(
      resolveEffectiveDate({ envDate: '2026-12-01', file: f, git: () => '' }),
    ).toBe('2026-12-01');
    expect(() =>
      resolveEffectiveDate({ envDate: '2026-1-1', file: f, git: () => '' }),
    ).toThrow('POLICY_EFFECTIVE_DATE');
    const git = (shallow: string, date: string) => (a: string[]) =>
      a[0] === 'rev-parse' ? shallow : date;
    expect(
      resolveEffectiveDate({ file: f, git: git('false', '2026-11-30') }),
    ).toBe('2026-11-30');
    expect(() =>
      resolveEffectiveDate({ file: f, git: git('true', '2026-11-30') }),
    ).toThrow('shallow');
    expect(() =>
      resolveEffectiveDate({ file: f, git: git('false', '') }),
    ).toThrow('file not tracked');
    expect(() =>
      resolveEffectiveDate({
        file: f,
        git: () => {
          throw new Error('no git');
        },
      }),
    ).toThrow('git is not available');
  });

  it('markers are case-insensitive for borrador and [VALIDAR', () => {
    expect(findForbiddenMarker('Borrador')?.marker).toBe('BORRADOR');
    expect(findForbiddenMarker('[validar con abogado]')?.line).toBe(1);
    expect(findForbiddenMarker('estado: borrador')?.marker).toBe('BORRADOR');
  });
});
