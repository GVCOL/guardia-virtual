// Builds the real content with FAKE contact env vars into out-configured/,
// without touching out/ or public/img/. Used only by the e2e "configured"
// project. See README.md.
import { execFileSync } from 'node:child_process';
import { cpSync, rmSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const imgOut = path.join(root, '.configured-img');
const distDir = 'out-configured';
const env = {
  ...process.env,
  NEXT_PUBLIC_SITE_URL: 'https://example.test',
  // Test-only build, never deployed: allow the placeholder photos.
  ALLOW_PLACEHOLDERS: 'true',
  NEXT_PUBLIC_WHATSAPP_NUMBER: '573001234567',
  NEXT_PUBLIC_CONTACT_EMAIL: 'contacto@example.com',
  IMAGES_OUT_DIR: imgOut,
  MANIFEST_PATH: path.join(imgOut, 'manifest.json'),
  NEXT_DIST_DIR: distDir,
  POLICY_GENERATED_DIR: '.configured-policy',
};
const run = (cmd, args) =>
  execFileSync(cmd, args, { cwd: root, env, stdio: 'inherit' });

rmSync(path.join(root, distDir), { recursive: true, force: true });
rmSync(imgOut, { recursive: true, force: true });
run('node', ['scripts/build-policy.mjs']);
run('node', ['scripts/optimize-images.mjs']);
run('pnpm', ['exec', 'next', 'build']);
cpSync(imgOut, path.join(root, distDir, 'img'), { recursive: true });
