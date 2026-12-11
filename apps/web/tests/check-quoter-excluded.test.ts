import { spawnSync } from 'node:child_process';
import {
  mkdirSync,
  mkdtempSync,
  rmSync,
  symlinkSync,
  writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, describe, expect, it } from 'vitest';

const script = path.resolve(__dirname, '../scripts/check-quoter-excluded.mjs');
const dirs: string[] = [];

function makeDir(files: Record<string, string>) {
  const dir = mkdtempSync(path.join(tmpdir(), 'quoter-check-'));
  dirs.push(dir);
  for (const [name, content] of Object.entries(files)) {
    const file = path.join(dir, name);
    mkdirSync(path.dirname(file), { recursive: true });
    writeFileSync(file, content);
  }
  return dir;
}

function run(dir: string) {
  return spawnSync(process.execPath, [script, dir], { encoding: 'utf8' });
}

afterEach(() => {
  for (const d of dirs.splice(0)) rmSync(d, { recursive: true, force: true });
});

describe('check-quoter-excluded', () => {
  it('ignores the Turnstile host in the CSP of .htaccess', () => {
    const dir = makeDir({
      '.htaccess':
        'Header set Content-Security-Policy "frame-src https://challenges.cloudflare.com"',
      'index.html': '<p>hola</p>',
    });
    expect(run(dir).status).toBe(0);
  });

  it('still flags the Turnstile host in any other file', () => {
    const dir = makeDir({
      '.htaccess': 'nada',
      'a.js': 'https://challenges.cloudflare.com/turnstile',
    });
    expect(run(dir).status).toBe(1);
  });

  it('still flags other quoter markers inside .htaccess', () => {
    const dir = makeDir({ '.htaccess': 'gv-quoter-flow-v1' });
    expect(run(dir).status).toBe(1);
  });

  it('passes on a directory without markers', () => {
    const dir = makeDir({ 'index.html': '<p>hola</p>', 'a/b.txt': 'nada' });
    expect(run(dir).status).toBe(0);
  });

  it('fails on a marker in a nested non-HTML file, without dumping content', () => {
    const dir = makeDir({
      'index.html': '<p>hola</p>',
      '_next/static/chunk.js': 'secret-prefix gv-quoter-flow-v1 secret-suffix',
    });
    const r = run(dir);
    expect(r.status).toBe(1);
    expect(r.stderr).toContain('chunk.js');
    expect(r.stderr).toContain('gv-quoter-flow-v1');
    expect(r.stderr).not.toContain('secret-prefix');
  });

  it('fails on the policy link in an xml file', () => {
    const dir = makeDir({ 'sitemap.xml': '<loc>x/politica-de-datos/</loc>' });
    expect(run(dir).status).toBe(1);
  });

  it('fails on an empty directory instead of passing trivially', () => {
    const dir = makeDir({});
    const r = run(dir);
    expect(r.status).toBe(1);
    expect(r.stderr).toContain('no files found');
  });

  it('fails on a symlink in the export', () => {
    const dir = makeDir({ 'index.html': '<p>hola</p>' });
    symlinkSync(path.join(dir, 'index.html'), path.join(dir, 'link.html'));
    const r = run(dir);
    expect(r.status).toBe(1);
    expect(r.stderr).toContain('non-regular');
  });

  it('does not flag ordinary marketing copy that names a municipality', () => {
    const dir = makeDir({
      'index.html': '<p>Instalamos en Sabaneta y Envigado</p>',
    });
    expect(run(dir).status).toBe(0);
  });

  it('flags the municipality list bundled with the quoter', () => {
    const dir = makeDir({ 'c.js': '["Caldas","San Pedro de los Milagros"]' });
    expect(run(dir).status).toBe(1);
  });
});
