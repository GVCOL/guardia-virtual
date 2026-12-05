import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, test } from '@playwright/test';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];

// Routes per Playwright project. `fixtures` has published products; `configured`
// has fake WhatsApp/email so the contact and quote pages render those branches.
const routesByProject: Record<string, string[]> = {
  default: [
    '/',
    '/servicios/',
    '/proyectos/',
    '/nosotros/',
    '/contacto/',
    '/cotizar/',
    '/productos/',
    '/ruta-inexistente/',
  ],
  fixtures: [
    '/productos/',
    '/productos/fixture-grabador/',
    '/proyectos/',
    '/servicios/',
  ],
  configured: ['/contacto/', '/cotizar/'],
};

async function seriousViolations(page: Page) {
  const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
  return results.violations
    .filter((v) => v.impact === 'serious' || v.impact === 'critical')
    .map(
      (v) =>
        `${v.id} (${v.impact}): ${v.help}\n` +
        v.nodes
          .map((n) => `  - ${n.target.join(' ')}: ${n.failureSummary}`)
          .join('\n'),
    );
}

// Reduced motion renders Reveal content in its final state; otherwise axe
// would measure below-the-fold sections mid-fade (opacity 0) and report
// bogus contrast. Hidden-until-scrolled content is a transient, not a color.
test.describe('axe', () => {
  test.use({ reducedMotion: 'reduce' });

  test('no serious or critical axe violations on main pages', async ({
    page,
  }, info) => {
    const routes = routesByProject[info.project.name] ?? [];
    const report: string[] = [];
    for (const route of routes) {
      await page.goto(route);
      // Let Reveal hydrate and settle so axe measures final colors.
      await page.waitForTimeout(300);
      for (const v of await seriousViolations(page))
        report.push(`${route}\n${v}`);
    }
    expect(report, report.join('\n\n')).toEqual([]);
  });
});

test.describe('default project only', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'default');
  });

  test('keyboard reaches the Cotizar link in the header', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/');
    const header = page.getByRole('banner');
    const cotizar = header.getByRole('link', { name: 'Cotizar' });
    let reached = false;
    for (let i = 0; i < 10 && !reached; i++) {
      await page.keyboard.press('Tab');
      reached = await cotizar.evaluate((el) => el === document.activeElement);
    }
    expect(reached).toBe(true);
  });

  test('mobile menu is operable by keyboard', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 700 });
    await page.goto('/');
    const toggle = page.getByRole('button', { name: /menú/i });
    await toggle.focus();
    await page.keyboard.press('Enter');
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    const menu = page.locator('#mobile-menu');
    await page.keyboard.press('Tab');
    await expect(menu.getByRole('link', { name: 'Productos' })).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(toggle).toBeFocused();
    await page.keyboard.press('Space');
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
  });

  test('skip link is the first focusable element and targets main', async ({
    page,
  }) => {
    await page.goto('/nosotros/');
    await expect(page.getByRole('main')).toHaveCount(1);
    await expect(page.locator('main')).toHaveAttribute('id', 'contenido');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Saltar al contenido' });
    await expect(skip).toBeFocused();
    await expect(skip).toBeInViewport();
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/#contenido$/);
  });

  test('every route has exactly one main landmark', async ({ page }) => {
    for (const route of routesByProject.default) {
      await page.goto(route);
      await expect(page.locator('main'), route).toHaveCount(1);
    }
  });
});

test.describe('reduced motion', () => {
  test.use({ reducedMotion: 'reduce' });
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'default');
  });

  test('hero has no running animations and Reveal content is visible', async ({
    page,
  }) => {
    await page.goto('/');
    await page.waitForSelector('[data-reveal][data-hydrated]', {
      state: 'attached',
    });
    const running = await page.evaluate(() =>
      document
        .getAnimations()
        .filter((a) => a.playState === 'running')
        .map((a) => (a as CSSAnimation).animationName ?? a.id),
    );
    expect(running).toEqual([]);
    await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
    const reveals = page.locator('[data-reveal]');
    const count = await reveals.count();
    expect(count).toBeGreaterThan(0);
    for (let i = 0; i < count; i++) {
      await expect(reveals.nth(i)).toHaveCSS('opacity', '1');
    }
  });
});
