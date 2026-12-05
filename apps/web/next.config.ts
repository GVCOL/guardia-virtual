import type { NextConfig } from 'next';

const quoterEnabled = process.env.NEXT_PUBLIC_QUOTER_ENABLED === 'true';
const quoterEntry = quoterEnabled
  ? './src/components/quoter/entry-on.tsx'
  : './src/components/quoter/entry-off.tsx';

const nextConfig: NextConfig = {
  output: 'export',
  trailingSlash: true,
  images: { unoptimized: true },
  // Build-time gate: only the enabled build resolves to the real quoter.
  turbopack: { resolveAlias: { '#quoter-entry': quoterEntry } },
  transpilePackages: ['@guardia/pricing'],
  // NEXT_DIST_DIR lets the fixtures build export somewhere other than out/.
  ...(process.env.NEXT_DIST_DIR && { distDir: process.env.NEXT_DIST_DIR }),
};

export default nextConfig;
