import { expect, test } from '@playwright/test';
import { hasPublished } from './sample-content';

// The default project builds the real content (all drafts): empty state.
// The fixtures project builds tests/fixtures/content (see playwright.config.ts).

test.describe('empty catalog', () => {
  test.beforeEach(() => {
    test.skip(
      test.info().project.name !== 'default' || hasPublished('products'),
      'sample content is published',
    );
  });

  test('shows the coming soon banner and no product links', async ({
    page,
  }) => {
    await page.goto('/productos/');
    await expect(page.getByRole('status')).toContainText(/próximamente/i);
    await expect(page.locator('main a[href^="/productos/"]')).toHaveCount(0);
  });
});

test.describe('published catalog', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'fixtures');
  });

  const cards = (page: import('@playwright/test').Page) =>
    page.locator('[data-product-card]:not([hidden])');

  test('lists published products only, drafts never appear', async ({
    page,
  }) => {
    await page.goto('/productos/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    await expect(cards(page)).toHaveCount(4);
    await expect(page.getByText('borrador', { exact: false })).toHaveCount(0);
    expect(
      (await page.request.get('/productos/fixture-borrador/')).status(),
    ).toBe(404);
  });

  test('product without price shows Cotizar and no figure', async ({
    page,
  }) => {
    await page.goto('/productos/');
    const card = page.locator('[data-product-card]', {
      hasText: 'Cámara de prueba sin precio',
    });
    await expect(card).toContainText('Cotizar');
    await expect(card).not.toContainText('$');
    const priced = page.locator('[data-product-card]', {
      hasText: 'Cámara de prueba con precio',
    });
    await expect(priced).toContainText('$1.850.000');
  });

  test('category filter hides other products without reloading', async ({
    page,
  }) => {
    await page.goto('/productos/');
    await page.evaluate(() => {
      (window as unknown as { __marker: boolean }).__marker = true;
    });
    const filter = page.getByRole('navigation', { name: /categoría/i });
    await filter.getByRole('link', { name: 'Grabadores' }).click();
    await expect(page).toHaveURL(/\?categoria=grabador/);
    await expect(cards(page)).toHaveCount(1);
    await expect(cards(page)).toContainText('Grabador de prueba');
    await expect(
      filter.getByRole('link', { name: 'Grabadores' }),
    ).toHaveAttribute('aria-current', 'true');
    expect(
      await page.evaluate(
        () => (window as unknown as { __marker?: boolean }).__marker,
      ),
    ).toBe(true);
    await filter.getByRole('link', { name: 'Todos' }).click();
    await expect(cards(page)).toHaveCount(4);
  });

  test('category filter is keyboard operable and reads the URL', async ({
    page,
  }) => {
    await page.goto('/productos/?categoria=camara');
    await expect(cards(page)).toHaveCount(2);
    const filter = page.getByRole('navigation', { name: /categoría/i });
    await filter.getByRole('link', { name: 'Accesorios' }).focus();
    await page.keyboard.press('Enter');
    await expect(cards(page)).toHaveCount(1);
    await filter.getByRole('link', { name: 'Internet satelital' }).click();
    await expect(cards(page)).toHaveCount(0);
    await expect(page.getByRole('status')).toContainText(/categoría/i);
  });

  test('server HTML lists every product (no JS)', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('/productos/?categoria=grabador');
    await expect(page.locator('[data-product-card]')).toHaveCount(4);
    await context.close();
  });

  test('detail page has gallery, specs, price and a Cotizar link', async ({
    page,
  }) => {
    await page.goto('/productos/fixture-camara-precio/');
    await expect(page).toHaveTitle(/Cámara de prueba con precio/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(
      'Cámara de prueba con precio',
    );
    await expect(
      page.getByRole('navigation', { name: /ruta de navegación/i }),
    ).toBeVisible();
    // The first section is the product itself; "Otros productos" follows it.
    const own = page.getByRole('main').locator('section').first();
    await expect(own.locator('picture img')).toHaveCount(2);
    await expect(page.getByText('Resolución')).toBeVisible();
    await expect(page.getByText('$1.850.000')).toBeVisible();
    await expect(
      page
        .getByRole('main')
        .getByRole('link', { name: 'Cotizar', exact: true }),
    ).toHaveAttribute('href', '/cotizar/?tipo=camaras');
    await expect(page.getByRole('banner')).toBeVisible();
    await expect(page.getByRole('contentinfo')).toBeVisible();
  });

  test('detail page without price says the price is to be quoted', async ({
    page,
  }) => {
    await page.goto('/productos/fixture-camara-cotiza/');
    const own = page.getByRole('main').locator('section').first();
    await expect(own).toContainText('Precio a cotizar');
    await expect(
      own.getByRole('link', { name: 'Cotizar', exact: true }),
    ).toBeVisible();
    await expect(own).not.toContainText('$');
  });

  test('every product has a unique title', async ({ page }) => {
    const titles = new Set<string>();
    for (const slug of [
      'fixture-camara-precio',
      'fixture-camara-cotiza',
      'fixture-grabador',
      'fixture-accesorio',
    ]) {
      await page.goto(`/productos/${slug}/`);
      titles.add(await page.title());
    }
    expect(titles.size).toBe(4);
  });
});
