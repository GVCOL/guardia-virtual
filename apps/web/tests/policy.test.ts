import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import {
  apiEntryLine,
  computePolicy,
  findForbiddenMarker,
  isIsoDate,
  normalizePolicy,
  policySha256,
  policyVersion,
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

  it('version is YYYY-MM-DD-<8 hex of the sha>', () => {
    const p = computePolicy({ text: fixtureText, effectiveDate: '2026-12-01' });
    expect(p.version).toBe(`2026-12-01-${FIXTURE_SHA.slice(0, 8)}`);
    expect(p.version).toMatch(/^\d{4}-\d{2}-\d{2}-[0-9a-f]{8}$/);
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

  it('fails on the real draft when the quoter is enabled, naming marker and line', () => {
    const r = runScript([], { ...base, NEXT_PUBLIC_QUOTER_ENABLED: 'true' });
    expect(r.code).not.toBe(0);
    expect(r.stderr).toContain('Estado: BORRADOR');
    expect(r.stderr).toContain('line 2');
  });

  it('does not fail on the draft when the quoter is disabled', () => {
    const r = runScript([], base);
    expect(r.code).toBe(0);
    expect(readFileSync(path.join(gen, 'policy-meta.ts'), 'utf8')).toContain(
      'POLICY_VERSION = ""',
    );
  });

  it('--check is strict even with the quoter disabled', () => {
    expect(runScript(['--check'], base).code).not.toBe(0);
  });

  it('passes with the clean fixture and writes version and sha', () => {
    const r = runScript([], {
      ...base,
      NEXT_PUBLIC_QUOTER_ENABLED: 'true',
      POLICY_SOURCE: fixture,
    });
    expect(r.code).toBe(0);
    const meta = readFileSync(path.join(gen, 'policy-meta.ts'), 'utf8');
    expect(meta).toContain(`"2026-12-01-${FIXTURE_SHA.slice(0, 8)}"`);
    expect(meta).toContain(FIXTURE_SHA);
  });

  it('--entry prints the PHP line for the API config', () => {
    const r = runScript(['--entry'], { ...base, POLICY_SOURCE: fixture });
    expect(r.stdout.trim()).toBe(
      `'2026-12-01-${FIXTURE_SHA.slice(0, 8)}' => '${FIXTURE_SHA}',`,
    );
  });

  it('rejects an invalid POLICY_EFFECTIVE_DATE', () => {
    const r = runScript(['--entry'], {
      ...base,
      POLICY_EFFECTIVE_DATE: '2026-1-1',
      POLICY_SOURCE: fixture,
    });
    expect(r.code).not.toBe(0);
    expect(r.stderr).toContain('POLICY_EFFECTIVE_DATE');
  });
});
