import { expect, test } from '@playwright/test';

test('home responds 200 with a title', async ({ page }) => {
  const response = await page.goto('/');
  expect(response?.status()).toBe(200);
  expect((await page.title()).length).toBeGreaterThan(0);
});

test('unknown route shows the custom 404 page', async ({ page }) => {
  const response = await page.goto('/ruta-inexistente/');
  expect(response?.status()).toBe(404);
  await expect(
    page.getByRole('heading', { name: 'Página no encontrada' }),
  ).toBeVisible();
});
