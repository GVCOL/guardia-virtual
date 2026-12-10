// Builds the static export of the test fixtures into out-fixtures/ without
// touching out/ or public/img/. See README.md.
import { execFileSync } from 'node:child_process';
import { cpSync, rmSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const imgOut = path.join(root, '.fixtures-img');
const distDir = 'out-fixtures';
const env = {
  ...process.env,
  NEXT_PUBLIC_SITE_URL: 'https://example.test',
  // Page photos are placeholders until the owners send real ones.
  ALLOW_PLACEHOLDERS: 'true',
  CONTENT_DIR: path.join(root, 'tests', 'fixtures', 'content'),
  IMAGES_SRC_DIR: path.join(root, 'tests', 'fixtures', 'images-src'),
  IMAGES_OUT_DIR: imgOut,
  MANIFEST_PATH: path.join(imgOut, 'manifest.json'),
  NEXT_DIST_DIR: distDir,
  POLICY_GENERATED_DIR: '.fixtures-policy',
};
const run = (cmd, args) =>
  execFileSync(cmd, args, { cwd: root, env, stdio: 'inherit' });

rmSync(path.join(root, distDir), { recursive: true, force: true });
rmSync(imgOut, { recursive: true, force: true });
run('node', ['scripts/build-policy.mjs']);
run('node', ['scripts/optimize-images.mjs']);
run('pnpm', ['exec', 'next', 'build']);
cpSync(imgOut, path.join(root, distDir, 'img'), { recursive: true });
