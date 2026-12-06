// Builds the real content with the quoter ON into out-quoter/, without touching
// out/ or public/img/. Used only by the e2e "quoter" project. See README.md.
// The Turnstile key is Cloudflare's documented always-passes TEST site key; the
// WhatsApp number and site URL are FAKE values.
import { execFileSync } from 'node:child_process';
import { cpSync, rmSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const imgOut = path.join(root, '.quoter-img');
const distDir = 'out-quoter';
const env = {
  ...process.env,
  NEXT_PUBLIC_QUOTER_ENABLED: 'true',
  NEXT_PUBLIC_TURNSTILE_SITE_KEY: '1x00000000000000000000AA',
  NEXT_PUBLIC_SITE_URL: 'https://example.test',
  // Test-only build, never deployed: allow the placeholder photos.
  ALLOW_PLACEHOLDERS: 'true',
  NEXT_PUBLIC_WHATSAPP_NUMBER: '573001234567',
  IMAGES_OUT_DIR: imgOut,
  MANIFEST_PATH: path.join(imgOut, 'manifest.json'),
  NEXT_DIST_DIR: distDir,
  // Clean TEST fixture, never the lawyer's draft. This build is never deployed.
  POLICY_SOURCE: path.join(
    root,
    'tests',
    'fixtures',
    'policy',
    'politica-de-datos.md',
  ),
  POLICY_EFFECTIVE_DATE: '2026-12-01',
  GUARDIA_E2E: '1',
  POLICY_GENERATED_DIR: '.quoter-policy',
};
const run = (cmd, args) =>
  execFileSync(cmd, args, { cwd: root, env, stdio: 'inherit' });

rmSync(path.join(root, distDir), { recursive: true, force: true });
rmSync(imgOut, { recursive: true, force: true });
run('node', ['scripts/build-policy.mjs']);
run('node', ['scripts/optimize-images.mjs']);
run('pnpm', ['exec', 'next', 'build']);
cpSync(imgOut, path.join(root, distDir, 'img'), { recursive: true });
