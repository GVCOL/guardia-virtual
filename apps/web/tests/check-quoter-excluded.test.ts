import { spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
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
});
