import { expect, test } from '@playwright/test';
import { hasPublished } from './sample-content';

test('home has a single h1 and the two main buttons', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
  const main = page.getByRole('main');
  await expect(
    main.getByRole('link', { name: 'Cotizar ahora', exact: true }).first(),
  ).toHaveAttribute('href', '/cotizar/?tipo=camaras');
  await expect(
    main.getByRole('link', { name: 'Ver productos', exact: true }),
  ).toHaveAttribute('href', '/productos/');
});

test('featured products shows the coming soon banner without published products', async ({
  page,
}) => {
  test.skip(
    test.info().project.name !== 'default' || hasPublished('products'),
    'sample content is published',
  );
  await page.goto('/');
  const section = page.locator('#productos-destacados');
  await expect(section.getByRole('status')).toContainText(/próximamente/i);
});

test('segments open the quoter with the property already chosen', async ({
  page,
}) => {
  await page.goto('/');
  const links = page.locator('#soluciones').getByRole('link');
  await expect(links).toHaveCount(3);
  await expect(links.nth(0)).toHaveAttribute(
    'href',
    '/cotizar/?tipo=camaras&inmueble=casa',
  );
  await expect(links.nth(1)).toHaveAttribute(
    'href',
    '/cotizar/?tipo=camaras&inmueble=local',
  );
  await expect(links.nth(2)).toHaveAttribute(
    'href',
    '/cotizar/?tipo=camaras&inmueble=edificio',
  );
});

test('services preview links to /servicios/', async ({ page }) => {
  await page.goto('/');
  await expect(
    page.locator('#servicios').getByRole('link', { name: /ver servicios/i }),
  ).toHaveAttribute('href', '/servicios/');
});

test.describe('reduced motion', () => {
  test.use({ reducedMotion: 'reduce' });

  test('Reveal content is visible at once', async ({ page }) => {
    await page.goto('/');
    // Wait for hydration so a (wrong) post-hydration hide could have happened.
    await page.locator('[data-reveal][data-hydrated]').last().waitFor({
      state: 'attached',
    });
    const reveals = page.locator('[data-reveal]');
    expect(await reveals.count()).toBeGreaterThan(0);
    for (const el of await reveals.all()) {
      await expect(el).toHaveCSS('opacity', '1');
      await expect(el).toBeVisible();
    }
  });
});

test('below-the-fold Reveal hides after hydration, shows on scroll and stays', async ({
  page,
}) => {
  await page.setViewportSize({ width: 1280, height: 800 });
  await page.goto('/');
  const target = page.locator('#productos-destacados [data-reveal]');
  await target.waitFor({ state: 'attached' });
  await page.locator('[data-reveal][data-hydrated]').last().waitFor({
    state: 'attached',
  });
  await expect(target).toHaveCSS('opacity', '0');
  await target.scrollIntoViewIfNeeded();
  await expect(target).toHaveCSS('opacity', '1');
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.waitForTimeout(900);
  await expect(target).toHaveCSS('opacity', '1');
});

test('Reveal content is in the server HTML and not hidden before JS', async ({
  browser,
}) => {
  const context = await browser.newContext({ javaScriptEnabled: false });
  const page = await context.newPage();
  await page.goto('/');
  const reveals = page.locator('[data-reveal]');
  expect(await reveals.count()).toBeGreaterThan(0);
  for (const el of await reveals.all()) {
    await expect(el).toHaveCSS('opacity', '1');
  }
  await context.close();
});

test('home makes no external requests', async ({ page, baseURL }) => {
  const urls: string[] = [];
  page.on('request', (r) => urls.push(r.url()));
  await page.goto('/', { waitUntil: 'networkidle' });
  const origin = new URL(baseURL as string).origin;
  const external = urls.filter(
    (u) =>
      !u.startsWith(origin) && !u.startsWith('data:') && !u.startsWith('blob:'),
  );
  expect(external).toEqual([]);
});
