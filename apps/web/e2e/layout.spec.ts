import { expect, test } from '@playwright/test';

// Later tasks extend this list with the routes they create.
const routes = [
  '/',
  '/productos/',
  '/servicios/',
  '/proyectos/',
  '/nosotros/',
  '/contacto/',
  '/cotizar/',
  '/ruta-inexistente/',
];

for (const route of routes) {
  test.describe(`layout on ${route}`, () => {
    test.beforeEach(async ({ page }) => {
      await page.goto(route);
    });

    test('header has navigation and the quote button', async ({ page }) => {
      const header = page.getByRole('banner');
      await expect(
        header.getByRole('link', { name: 'Cotizar' }).first(),
      ).toHaveAttribute('href', '/cotizar/');
      for (const [name, href] of [
        ['Productos', '/productos/'],
        ['Servicios', '/servicios/'],
        ['Proyectos', '/proyectos/'],
        ['Nosotros', '/nosotros/'],
      ]) {
        await expect(
          header.getByRole('link', { name, exact: true }).first(),
        ).toHaveAttribute('href', href);
      }
    });

    test('footer links to the data policy and shows coverage', async ({
      page,
    }) => {
      const footer = page.getByRole('contentinfo');
      await expect(
        footer.getByRole('link', { name: /política de datos/i }),
      ).toHaveAttribute('href', '/politica-de-datos/');
      await expect(footer).toContainText('Antioquia');
    });

    test('no WhatsApp button without a configured number', async ({ page }) => {
      await expect(page.getByRole('link', { name: /whatsapp/i })).toHaveCount(
        0,
      );
    });
  });
}

test('mobile menu toggles and closes with Escape', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 700 });
  await page.goto('/');
  const toggle = page.getByRole('button', { name: /menú/i });
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  await toggle.click();
  await expect(toggle).toHaveAttribute('aria-expanded', 'true');
  await page.keyboard.press('Escape');
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
});
