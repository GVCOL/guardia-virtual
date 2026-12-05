// Policy pipeline. Reads the policy Markdown, derives POLICY_VERSION and the
// sha256 and writes generated modules consumed through the #policy-meta and
// #policy-text aliases (see next.config.ts).
//
//   node scripts/build-policy.mjs            build step (stub when quoter off)
//   node scripts/build-policy.mjs --check    strict check only, writes nothing
//   node scripts/build-policy.mjs --entry    prints the API policy_versions line
//
// Env: NEXT_PUBLIC_QUOTER_ENABLED, POLICY_SOURCE (default
// ../../docs/legal/politica-tratamiento-datos.md), POLICY_EFFECTIVE_DATE
// (YYYY-MM-DD; else the git date of the file's last change, which is refused
// in shallow clones), POLICY_GENERATED_DIR (default src/generated).
import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import {
  apiEntryLine,
  assertPublishable,
  computePolicy,
  isIsoDate,
  renderModules,
} from './lib/policy-core.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const mode = process.argv[2];
const enabled = process.env.NEXT_PUBLIC_QUOTER_ENABLED === 'true';
const strict = enabled || mode === '--check' || mode === '--entry';

function fail(message) {
  console.error(`build-policy: ${message}`);
  process.exit(1);
}

function git(args, cwd) {
  return execFileSync('git', args, {
    cwd,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'ignore'],
  }).trim();
}

function effectiveDate(file) {
  const fromEnv = process.env.POLICY_EFFECTIVE_DATE;
  if (fromEnv) {
    if (!isIsoDate(fromEnv))
      fail(`POLICY_EFFECTIVE_DATE "${fromEnv}" is not YYYY-MM-DD`);
    return fromEnv;
  }
  const need = 'set POLICY_EFFECTIVE_DATE (YYYY-MM-DD) explicitly';
  try {
    const cwd = path.dirname(file);
    if (git(['rev-parse', '--is-shallow-repository'], cwd) === 'true') {
      fail(`shallow git clone cannot give the policy date: ${need}`);
    }
    const date = git(['log', '-1', '--format=%cs', '--', file], cwd);
    if (isIsoDate(date)) return date;
  } catch {
    // git missing or not a repository: fall through.
  }
  return fail(`no git date for ${file}: ${need}`);
}

const outDir = path.resolve(
  root,
  process.env.POLICY_GENERATED_DIR || 'src/generated',
);
const write = (policy) => {
  const m = renderModules(policy);
  mkdirSync(outDir, { recursive: true });
  writeFileSync(path.join(outDir, 'policy-meta.ts'), m.meta);
  writeFileSync(path.join(outDir, 'policy-text.ts'), m.text);
};

if (!strict) {
  write(null);
  console.log('build-policy: quoter disabled, wrote empty policy stub');
} else {
  const file = path.resolve(
    root,
    process.env.POLICY_SOURCE ||
      '../../docs/legal/politica-tratamiento-datos.md',
  );
  let text;
  try {
    text = readFileSync(file, 'utf8');
  } catch {
    fail(`cannot read the policy at ${file}`);
  }
  try {
    assertPublishable(text, path.relative(process.cwd(), file) || file);
  } catch (e) {
    fail(e.message);
  }
  const policy = computePolicy({ text, effectiveDate: effectiveDate(file) });
  if (mode === '--entry') {
    console.log(apiEntryLine(policy));
  } else if (mode === '--check') {
    console.log(`build-policy: policy ready (${policy.version})`);
  } else {
    write(policy);
    console.log(
      `build-policy: policy ${policy.version} (sha256 ${policy.sha256})`,
    );
  }
}
