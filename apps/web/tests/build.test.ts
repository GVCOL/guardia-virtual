import { execSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { beforeAll, describe, expect, it } from 'vitest';

const root = path.resolve(__dirname, '..');
const out = path.join(root, 'out');

describe('static export', () => {
  beforeAll(() => {
    execSync('pnpm --filter @guardia/web build', {
      cwd: path.resolve(root, '../..'),
      stdio: 'pipe',
    });
  }, 180_000);

  it('generates the expected files', () => {
    expect(existsSync(path.join(out, 'index.html'))).toBe(true);
    expect(existsSync(path.join(out, '404.html'))).toBe(true);
    expect(existsSync(path.join(out, '.htaccess'))).toBe(true);
  });

  it('declares Spanish language', () => {
    expect(readFileSync(path.join(out, 'index.html'), 'utf8')).toContain(
      'lang="es"',
    );
  });

  it('uses only portable htaccess directives', () => {
    const htaccess = readFileSync(path.join(out, '.htaccess'), 'utf8');
    expect(htaccess).not.toMatch(/<If /i);
  });

  it('does not loop redirects behind a TLS-terminating proxy', () => {
    const htaccess = readFileSync(path.join(out, '.htaccess'), 'utf8');
    expect(htaccess).toContain('RewriteCond %{HTTPS} !=on');
    expect(htaccess).toContain('RewriteCond %{HTTP:X-Forwarded-Proto} !https');
    expect(htaccess).toContain('RewriteCond %{HTTP:X-Forwarded-SSL} !on');
  });

  it('denies public access to the deploy state file', () => {
    const htaccess = readFileSync(path.join(out, '.htaccess'), 'utf8');
    expect(htaccess).toMatch(/<Files "\.ftp-deploy-sync-state\.json">/);
    expect(htaccess).toContain('Require all denied');
    expect(htaccess).toContain('Deny from all');
  });
});
