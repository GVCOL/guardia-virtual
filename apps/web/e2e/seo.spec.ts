import { expect, test } from '@playwright/test';
import { countPublished } from './sample-content';

// default: real content, no NEXT_PUBLIC_SITE_URL. fixtures/configured build
// with the fake origin below (see scripts/build-*.mjs).
const FAKE_ORIGIN = 'https://example.test';
const staticPaths = [
  '/',
  '/productos/',
  '/servicios/',
  '/proyectos/',
  '/nosotros/',
  '/contacto/',
];

test.describe('without a configured site url', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'default');
  });

  test('sitemap is empty and robots has no Sitemap line', async ({
    request,
  }) => {
    const sitemap = await (await request.get('/sitemap.xml')).text();
    expect(sitemap).toContain('<urlset');
    expect(sitemap).not.toContain('<loc>');
    const robots = await (await request.get('/robots.txt')).text();
    expect(robots).not.toMatch(/^Sitemap:/im);
    expect(robots).toMatch(/^Disallow: \/productos\/sin-productos\/$/m);
  });

  test('no canonical or og:image is emitted without an origin', async ({
    page,
  }) => {
    await page.goto('/nosotros/');
    await expect(page.locator('link[rel="canonical"]')).toHaveCount(0);
    await expect(page.locator('meta[property="og:image"]')).toHaveCount(0);
    await expect(page.locator('meta[property="og:title"]')).toHaveCount(1);
  });

  test('home JSON-LD has no contact data or url', async ({ page }) => {
    await page.goto('/');
    const ld = JSON.parse(
      (await page
        .locator('script[type="application/ld+json"]')
        .textContent()) ?? '',
    );
    expect(ld.areaServed).toBe('Antioquia');
    expect(ld).not.toHaveProperty('telephone');
    expect(ld).not.toHaveProperty('email');
    expect(ld).not.toHaveProperty('url');
  });
});

test.describe('with a configured site url', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name === 'default');
  });

  async function sitemapPaths(
    request: import('@playwright/test').APIRequestContext,
  ) {
    const xml = await (await request.get('/sitemap.xml')).text();
    return [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => {
      expect(m[1].startsWith(FAKE_ORIGIN)).toBe(true);
      return m[1].slice(FAKE_ORIGIN.length);
    });
  }

  test('sitemap lists published routes only; robots points to it', async ({
    request,
  }, info) => {
    const paths = await sitemapPaths(request);
    expect(paths).toEqual(expect.arrayContaining(staticPaths));
    expect(paths.join()).not.toContain('sin-productos');
    expect(paths.join()).not.toContain('cotizar');
    for (const p of paths) {
      expect(p).not.toContain('?');
      expect(p.endsWith('/')).toBe(true);
    }
    if (info.project.name === 'fixtures') {
      expect(paths).toContain('/productos/fixture-grabador/');
      expect(paths).toContain('/productos/fixture-camara-precio/');
      expect(paths).not.toContain('/productos/fixture-borrador/');
      expect(paths).toHaveLength(staticPaths.length + 4);
    } else {
      expect(paths).toHaveLength(
        staticPaths.length + countPublished('products'),
      );
    }
    const robots = await (await request.get('/robots.txt')).text();
    expect(robots).toContain(`Sitemap: ${FAKE_ORIGIN}/sitemap.xml`);
    expect(robots).toMatch(/^Disallow: \/productos\/sin-productos\/$/m);
  });

  test('titles and descriptions are unique; canonical and og are set', async ({
    page,
    request,
  }) => {
    const routes = [...(await sitemapPaths(request)), '/cotizar/'];
    const titles = new Set<string>();
    const descriptions = new Set<string>();
    for (const route of routes) {
      await page.goto(route);
      const title = await page.title();
      const description =
        (await page
          .locator('meta[name="description"]')
          .getAttribute('content')) ?? '';
      expect(title.length, route).toBeGreaterThan(0);
      expect(description.length, route).toBeGreaterThan(0);
      expect(titles.has(title), `duplicate title ${title}`).toBe(false);
      expect(
        descriptions.has(description),
        `duplicate description ${description}`,
      ).toBe(false);
      titles.add(title);
      descriptions.add(description);
      await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
        'href',
        `${FAKE_ORIGIN}${route}`,
      );
      for (const sel of [
        'meta[property="og:title"]',
        'meta[name="twitter:title"]',
      ]) {
        const og = (await page.locator(sel).getAttribute('content')) ?? '';
        expect(og, `${route} ${sel}`).not.toMatch(
          /Guardia Virtual \| .*Guardia Virtual/,
        );
        expect(og, `${route} ${sel}`).toContain('Guardia Virtual');
      }
      await expect(page.locator('meta[property="og:image"]')).toHaveAttribute(
        'content',
        `${FAKE_ORIGIN}/brand/logo-ojo-rojo-con-eslogan.jpg`,
      );
      await expect(page.locator('meta[property="og:locale"]')).toHaveAttribute(
        'content',
        'es_CO',
      );
      await expect(page.locator('meta[name="twitter:card"]')).toHaveAttribute(
        'content',
        'summary_large_image',
      );
    }
    // /cotizar/ stays noindex; the 404 page is unique and noindex too.
    await page.goto('/cotizar/');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
      'content',
      /noindex/,
    );
    const notFound = await (await request.get('/404.html')).text();
    expect(notFound).toContain(
      '<title>Página no encontrada | Guardia Virtual</title>',
    );
    expect(titles.has('Página no encontrada | Guardia Virtual')).toBe(false);
  });

  test('home JSON-LD is valid and escapes script-breaking characters', async ({
    page,
  }, info) => {
    await page.goto('/');
    const raw = await page
      .locator('script[type="application/ld+json"]')
      .textContent();
    expect(raw ?? '').not.toContain('<');
    const ld = JSON.parse(raw ?? '');
    expect(ld['@type']).toBe('LocalBusiness');
    expect(ld.areaServed).toBe('Antioquia');
    expect(ld.url).toBe(FAKE_ORIGIN);
    expect(ld).not.toHaveProperty('aggregateRating');
    if (info.project.name === 'configured') {
      expect(ld.telephone).toBe('+573001234567');
      expect(ld.email).toBe('contacto@example.com');
    } else {
      expect(ld).not.toHaveProperty('telephone');
    }
  });
});
