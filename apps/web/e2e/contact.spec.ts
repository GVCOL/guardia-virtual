import { expect, test } from '@playwright/test';
import { expectHeadingOrder } from './headings';

// default project: build without WhatsApp/email. configured project: build
// with fake values (scripts/build-configured.mjs). See playwright.config.ts.
const isConfigured = () => test.info().project.name === 'configured';

const NUMBER = '573001234567';
const wa = (message: string) =>
  `https://wa.me/${NUMBER}?text=${encodeURIComponent(message)}`;

for (const route of ['/contacto/', '/cotizar/']) {
  test(`one h1, heading order and no form on ${route}`, async ({ page }) => {
    await page.goto(route);
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    await expectHeadingOrder(page);
    await expect(page.locator('form')).toHaveCount(0);
    await expect(page.locator('iframe')).toHaveCount(0);
  });
}

test('contact and quote pages have unique metadata', async ({ page }) => {
  const seen: string[] = [];
  for (const route of ['/contacto/', '/cotizar/', '/nosotros/']) {
    await page.goto(route);
    seen.push(await page.title());
  }
  expect(new Set(seen).size).toBe(3);
});

test('quote page is provisional, noindex and does not claim a live quoter', async ({
  page,
}) => {
  await page.goto('/cotizar/');
  const main = page.getByRole('main');
  await expect(main).toContainText('Estamos preparando el cotizador');
  await expect(main).toContainText(/instalación siempre está incluida/i);
  await expect(main).toContainText('Antioquia');
  await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
    'content',
    /noindex/,
  );
});

test.describe('without contact env vars', () => {
  test.beforeEach(() => {
    test.skip(isConfigured());
  });

  test('contact shows the fallback, coverage and no channels', async ({
    page,
  }) => {
    await page.goto('/contacto/');
    const main = page.getByRole('main');
    await expect(main.getByRole('heading', { level: 1 })).toHaveText(
      '¿En qué le ayudamos?',
    );
    await expect(main.getByRole('status')).toContainText(
      /estamos habilitando/i,
    );
    await expect(
      main.getByRole('link', { name: /cotizar/i }).first(),
    ).toHaveAttribute('href', '/cotizar/');
    await expect(main).toContainText('Antioquia');
    await expect(main).toContainText(/no tenemos formulario/i);
  });

  for (const route of ['/contacto/', '/cotizar/']) {
    test(`no wa.me or mailto link on ${route}`, async ({ page }) => {
      await page.goto(route);
      await expect(page.locator('a[href*="wa.me"]')).toHaveCount(0);
      await expect(page.locator('a[href^="mailto:"]')).toHaveCount(0);
    });
  }

  test('quote page shows a neutral line instead of WhatsApp', async ({
    page,
  }) => {
    await page.goto('/cotizar/');
    await expect(page.getByRole('main')).toContainText(
      'Pronto podrá cotizar aquí en pocos pasos',
    );
  });
});

test.describe('with contact env vars', () => {
  test.beforeEach(() => {
    test.skip(!isConfigured());
  });

  test('contact shows WhatsApp, email and coverage, no fallback', async ({
    page,
  }) => {
    await page.goto('/contacto/');
    const main = page.getByRole('main');
    const link = main.locator('a[href*="wa.me"]');
    await expect(link).toHaveCount(1);
    await expect(link).toHaveAttribute(
      'href',
      wa(
        '¡Hola, Guardia Virtual! Quiero cotizar cámaras de seguridad para mi hogar o negocio. ¿Me pueden ayudar?',
      ),
    );
    await expect(link).toHaveAttribute('rel', 'noopener noreferrer');
    await expect(link).toHaveAttribute('target', '_blank');
    await expect(main.locator('a[href^="mailto:"]')).toHaveAttribute(
      'href',
      'mailto:contacto@example.com',
    );
    await expect(main).toContainText('Antioquia');
    await expect(main.getByRole('status')).toHaveCount(0);
  });

  test('quote page has the WhatsApp button with the quote message', async ({
    page,
  }) => {
    await page.goto('/cotizar/');
    const link = page.getByRole('main').locator('a[href*="wa.me"]');
    await expect(link).toHaveAttribute('href', wa('Hola, quiero cotizar'));
    await expect(link).toHaveAttribute('rel', 'noopener noreferrer');
  });

  test('floating WhatsApp button is present and safe', async ({ page }) => {
    await page.goto('/contacto/');
    const fab = page.getByRole('link', { name: 'Escríbanos por WhatsApp' });
    await expect(fab).toHaveCount(1);
    await expect(fab).toHaveAttribute('rel', 'noopener noreferrer');
  });
});
