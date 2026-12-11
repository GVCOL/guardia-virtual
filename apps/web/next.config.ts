import type { NextConfig } from 'next';

const quoterEnabled = process.env.NEXT_PUBLIC_QUOTER_ENABLED === 'true';
const quoterEntry = quoterEnabled
  ? './src/components/quoter/entry-on.tsx'
  : './src/components/quoter/entry-off.tsx';

const reviewEntry = quoterEnabled
  ? './src/components/reviews/entry-on.tsx'
  : './src/components/reviews/entry-off.tsx';

const hitsEnabled =
  quoterEnabled && process.env.NEXT_PUBLIC_HITS_ENABLED === 'true';
const pageViewsEntry = hitsEnabled
  ? './src/components/layout/page-views-on.tsx'
  : './src/components/layout/page-views-off.tsx';

// build-policy.mjs writes the policy modules here (per build, so parallel
// builds never share files).
const policyDir = process.env.POLICY_GENERATED_DIR || 'src/generated';

// The policy page exists only in the enabled build: its file has an extra
// extension that is a page extension only then, so it is not a route otherwise.
const pageExtensions = [
  'tsx',
  'ts',
  'jsx',
  'js',
  ...(quoterEnabled ? ['policy.tsx'] : []),
];

const nextConfig: NextConfig = {
  output: 'export',
  pageExtensions,
  trailingSlash: true,
  images: { unoptimized: true },
  // Build-time gate: only the enabled build resolves to the real quoter.
  // tsconfig.json maps #quoter-entry to entry-off.tsx on purpose: any resolver
  // that falls back to tsconfig paths (webpack, tooling) must default to the
  // disabled entry, never bundle the quoter by accident. Both export QuoterEntry.
  turbopack: {
    resolveAlias: {
      '#quoter-entry': quoterEntry,
      '#review-entry': reviewEntry,
      '#page-views-entry': pageViewsEntry,
      '#policy-meta': `./${policyDir}/policy-meta.ts`,
      '#policy-text': `./${policyDir}/policy-text.ts`,
    },
  },
  transpilePackages: ['@guardia/pricing'],
  // NEXT_DIST_DIR lets the fixtures build export somewhere other than out/.
  ...(process.env.NEXT_DIST_DIR && { distDir: process.env.NEXT_DIST_DIR }),
};

export default nextConfig;
