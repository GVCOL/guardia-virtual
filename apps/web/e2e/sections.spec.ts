import { expect, test } from '@playwright/test';
import { expectHeadingOrder } from './headings';
import { hasPublished } from './sample-content';

// The default project builds the real content (all drafts): empty states.
// The fixtures project builds tests/fixtures/content (see playwright.config.ts).

const pages = ['/servicios/', '/proyectos/', '/nosotros/'];

test.describe('default content', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'default');
  });

  test('projects page shows the coming soon banner and no cards', async ({
    page,
  }) => {
    test.skip(hasPublished('projects'), 'sample content is published');
    await page.goto('/proyectos/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    await expect(page.getByRole('status')).toContainText(/próximamente/i);
    await expect(page.locator('[data-project-card]')).toHaveCount(0);
  });

  test('services page shows the static overview and the steps', async ({
    page,
  }) => {
    await page.goto('/servicios/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    const main = page.getByRole('main');
    await expect(main).toContainText('Cámaras de seguridad');
    await expect(main).toContainText('Internet satelital');
    await expect(main).toContainText('Próximamente');
    await expect(main.getByRole('list', { name: /pasos/i })).toBeVisible();
    await expect(main.locator('[data-step]')).toHaveCount(4);
  });

  test('about page states owners do everything and the coverage', async ({
    page,
  }) => {
    await page.goto('/nosotros/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    const main = page.getByRole('main');
    await expect(main).toContainText(/los dueños/i);
    await expect(main).toContainText('Antioquia');
    // Deliberate: the launch checklist greps production output for "{{".
    await expect(main).toContainText('{{pendiente}}');
    await expect(
      main.getByRole('link', { name: 'Cotizar' }).first(),
    ).toHaveAttribute('href', '/cotizar/?tipo=camaras');
  });

  const h1s: Record<string, string> = {
    '/servicios/': 'Instalamos y respondemos.',
    '/proyectos/': 'Proyectos',
    '/nosotros/': 'Una empresa antioqueña.',
  };
  for (const route of pages) {
    test(`no reviews and no forms on ${route}`, async ({ page }) => {
      await page.goto(route);
      await expect(page.getByRole('heading', { level: 1 })).toHaveText(
        h1s[route],
      );
      await expect(page.locator('body')).not.toContainText(
        /reseñ|opini|calificaci|testimonio/i,
      );
      await expect(page.locator('form')).toHaveCount(0);
    });

    test(`heading order on ${route}`, async ({ page }) => {
      await page.goto(route);
      await expectHeadingOrder(page);
    });
  }

  test('each page has a unique title and description', async ({ page }) => {
    const titles = new Set<string>();
    const descriptions = new Set<string>();
    for (const route of pages) {
      await page.goto(route);
      titles.add(await page.title());
      descriptions.add(
        (await page
          .locator('meta[name="description"]')
          .getAttribute('content')) ?? '',
      );
    }
    expect(titles.size).toBe(3);
    expect(descriptions.size).toBe(3);
  });
});

test.describe('published content', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'fixtures');
  });

  test('projects page lists the published project, not the draft', async ({
    page,
  }) => {
    await page.goto('/proyectos/');
    const cards = page.locator('[data-project-card]');
    await expect(cards).toHaveCount(1);
    await expect(cards).toContainText('Proyecto de prueba publicado');
    await expect(cards).toContainText('Medellín');
    await expect(cards).toContainText('2025');
    await expect(cards.locator('picture img')).toHaveCount(1);
    await expect(page.getByRole('status')).toHaveCount(0);
    await expect(page.getByText('borrador')).toHaveCount(0);
    await expectHeadingOrder(page);
    await expect(
      page.getByRole('main').getByRole('link', { name: 'Cotizar' }).first(),
    ).toHaveAttribute('href', '/cotizar/?tipo=camaras');
  });

  test('services page lists the published service with its steps', async ({
    page,
  }) => {
    await page.goto('/servicios/');
    const main = page.getByRole('main');
    await expect(main).toContainText('Servicio de prueba publicado');
    await expect(main).toContainText('Primer paso de prueba');
    await expect(main.locator('article [data-step]')).toHaveCount(2);
    await expect(main).not.toContainText('Servicio de prueba borrador');
    await expectHeadingOrder(page);
  });
});
