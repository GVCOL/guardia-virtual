import { expect, type Page } from '@playwright/test';

/** Asserts there is one h1 first and no heading level jumps by more than one. */
export async function expectHeadingOrder(page: Page) {
  const levels = await page
    .locator('h1, h2, h3, h4, h5, h6')
    .evaluateAll((els) => els.map((e) => Number(e.tagName.slice(1))));
  expect(levels[0]).toBe(1);
  expect(levels.filter((l) => l === 1)).toHaveLength(1);
  levels.slice(1).forEach((level, i) => {
    expect(
      level,
      `heading #${i + 2} follows h${levels[i]}`,
    ).toBeLessThanOrEqual(levels[i] + 1);
  });
}
