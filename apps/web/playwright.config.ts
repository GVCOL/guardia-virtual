import { defineConfig } from '@playwright/test';

const port = 4173;
const fixturesPort = 4174;
const configuredPort = 4175;
const quoterPort = 4176;

export default defineConfig({
  testDir: './e2e',
  reporter: process.env.CI
    ? [['dot'], ['html', { open: 'never', outputFolder: 'playwright-report' }]]
    : 'list',
  use: { trace: 'retain-on-failure' },
  projects: [
    {
      name: 'default',
      use: { baseURL: `http://localhost:${port}` },
    },
    {
      // Built from tests/fixtures (published products), served on its own port.
      name: 'fixtures',
      testMatch: [
        'products.spec.ts',
        'sections.spec.ts',
        'seo.spec.ts',
        'a11y.spec.ts',
      ],
      use: { baseURL: `http://localhost:${fixturesPort}` },
    },
    {
      // Real content built with fake WhatsApp/email env vars (contact.spec.ts).
      name: 'configured',
      testMatch: ['contact.spec.ts', 'seo.spec.ts', 'a11y.spec.ts'],
      use: { baseURL: `http://localhost:${configuredPort}` },
    },
    {
      // Real content with the quoter ON (fake WhatsApp/site URL, Turnstile test
      // key). Turnstile and /api/quote are always intercepted in the specs.
      name: 'quoter',
      testMatch: ['quoter.spec.ts'],
      use: { baseURL: `http://localhost:${quoterPort}` },
    },
  ],
  webServer: [
    {
      // Always rebuilds: never serves a stale export.
      command: `sh -c "pnpm build && pnpm exec serve out -l ${port} -c ../serve.json"`,
      url: `http://localhost:${port}`,
      reuseExistingServer: false,
      timeout: 240_000,
    },
    {
      // Always rebuilds: never serves a stale export.
      command: `sh -c "node scripts/build-fixtures.mjs && pnpm exec serve out-fixtures -l ${fixturesPort} -c ../serve.json"`,
      url: `http://localhost:${fixturesPort}`,
      reuseExistingServer: false,
      timeout: 240_000,
    },
    {
      // Always rebuilds: never serves a stale export.
      command: `sh -c "node scripts/build-configured.mjs && pnpm exec serve out-configured -l ${configuredPort} -c ../serve.json"`,
      url: `http://localhost:${configuredPort}`,
      reuseExistingServer: false,
      timeout: 240_000,
    },
    {
      // Always rebuilds: never serves a stale export.
      command: `sh -c "node scripts/build-quoter.mjs && pnpm exec serve out-quoter -l ${quoterPort} -c ../serve.json"`,
      url: `http://localhost:${quoterPort}`,
      reuseExistingServer: false,
      timeout: 240_000,
    },
  ],
});
