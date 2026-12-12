import { afterEach, describe, expect, it, vi } from 'vitest';
import {
  buildLocalBusinessJsonLd,
  buildRobots,
  buildSitemapEntries,
  isPreviewMode,
  pageMetadata,
} from '../src/lib/seo';

const products = [{ slug: 'camara-a' }, { slug: 'grabador-b' }];

describe('buildLocalBusinessJsonLd rating', () => {
  it('adds aggregateRating only with at least one real review', () => {
    const none = buildLocalBusinessJsonLd({}) as Record<string, unknown>;
    expect(none.aggregateRating).toBeUndefined();
    const zero = buildLocalBusinessJsonLd({}, { value: 0, count: 0 }) as Record<
      string,
      unknown
    >;
    expect(zero.aggregateRating).toBeUndefined();
    const some = buildLocalBusinessJsonLd(
      {},
      { value: 4.5, count: 2 },
    ) as Record<string, unknown>;
    expect(some.aggregateRating).toEqual({
      '@type': 'AggregateRating',
      ratingValue: 4.5,
      reviewCount: 2,
      bestRating: 5,
      worstRating: 1,
    });
  });
});

describe('buildLocalBusinessJsonLd', () => {
  it('is a LocalBusiness covering Antioquia, with no personal or review data', () => {
    const ld = buildLocalBusinessJsonLd({}) as Record<string, unknown>;
    expect(ld['@context']).toBe('https://schema.org');
    expect(ld['@type']).toBe('LocalBusiness');
    expect(ld.name).toBe('Guardia Virtual');
    expect(ld.areaServed).toBe('Antioquia');
    for (const key of [
      'aggregateRating',
      'review',
      'priceRange',
      'openingHours',
      'openingHoursSpecification',
      'telephone',
      'email',
      'url',
      'image',
    ]) {
      expect(ld).not.toHaveProperty(key);
    }
  });

  it('adds telephone, email, url and absolute image only when configured', () => {
    const ld = buildLocalBusinessJsonLd({
      url: 'https://example.test',
      whatsappNumber: '573001234567',
      email: 'contacto@example.com',
    }) as Record<string, unknown>;
    expect(ld.telephone).toBe('+573001234567');
    expect(ld.email).toBe('contacto@example.com');
    expect(ld.url).toBe('https://example.test');
    expect(ld.image).toBe(
      'https://example.test/brand/logo-ojo-rojo-con-eslogan.jpg',
    );
  });
});

describe('buildSitemapEntries', () => {
  it('is empty without a base url', () => {
    expect(buildSitemapEntries({ baseUrl: '', products })).toEqual([]);
  });

  it('lists static routes and published products with trailing slashes', () => {
    const urls = buildSitemapEntries({
      baseUrl: 'https://example.test/',
      products,
    }).map((e) => e.url);
    expect(urls).toEqual([
      'https://example.test/',
      'https://example.test/productos/',
      'https://example.test/productos/camara-a/',
      'https://example.test/productos/grabador-b/',
      'https://example.test/servicios/',
      'https://example.test/proyectos/',
      'https://example.test/nosotros/',
      'https://example.test/contacto/',
    ]);
    for (const u of urls) {
      expect(u).not.toContain('?');
      expect(u.endsWith('/')).toBe(true);
    }
  });

  it('by default never includes the placeholder, the quote page or lastModified', () => {
    const entries = buildSitemapEntries({
      baseUrl: 'https://example.test',
      products: [],
    });
    const urls = entries.map((e) => e.url);
    expect(urls.join()).not.toContain('sin-productos');
    expect(urls.join()).not.toContain('cotizar');
    for (const e of entries) expect(e).not.toHaveProperty('lastModified');
  });

  it('adds /cotizar/ only when the quoter is enabled', () => {
    const off = buildSitemapEntries({
      baseUrl: 'https://example.test',
      products,
      quoterEnabled: false,
    }).map((e) => e.url);
    expect(off).not.toContain('https://example.test/cotizar/');
    expect(off).not.toContain('https://example.test/politica-de-datos/');
    const on = buildSitemapEntries({
      baseUrl: 'https://example.test',
      products,
      quoterEnabled: true,
    }).map((e) => e.url);
    expect(on).toContain('https://example.test/cotizar/');
    expect(on).toContain('https://example.test/politica-de-datos/');
    expect(on).toHaveLength(off.length + 2);
  });
});

describe('buildRobots', () => {
  it('allows all, blocks the placeholder, and omits Sitemap without a url', () => {
    const r = buildRobots('');
    expect(r.rules).toEqual({
      userAgent: '*',
      allow: '/',
      disallow: '/productos/sin-productos/',
    });
    expect(r).not.toHaveProperty('sitemap');
  });

  it('points to sitemap.xml when the url is configured', () => {
    expect(buildRobots('https://example.test/').sitemap).toBe(
      'https://example.test/sitemap.xml',
    );
  });
});

describe('buildRobots preview mode', () => {
  afterEach(() => vi.unstubAllEnvs());

  it('blocks every crawler and omits the sitemap in preview mode', () => {
    const r = buildRobots('https://example.test', true);
    expect(r.rules).toEqual({ userAgent: '*', disallow: '/' });
    expect(r).not.toHaveProperty('sitemap');
  });

  it('turns on only with SITE_PREVIEW, never with ALLOW_PLACEHOLDERS alone', () => {
    // The e2e test sites are built with ALLOW_PLACEHOLDERS=true and must stay
    // indexable: that variable only lets placeholder photos through the build.
    expect(isPreviewMode({ SITE_PREVIEW: 'true' })).toBe(true);
    expect(isPreviewMode({ ALLOW_PLACEHOLDERS: 'true' })).toBe(false);
    expect(isPreviewMode({ SITE_PREVIEW: 'false' })).toBe(false);
    expect(isPreviewMode({})).toBe(false);
  });

  it('keeps the sitemap when only ALLOW_PLACEHOLDERS is set in the build', () => {
    vi.stubEnv('ALLOW_PLACEHOLDERS', 'true');
    vi.stubEnv('SITE_PREVIEW', '');
    const r = buildRobots('https://example.test');
    expect(r.sitemap).toBe('https://example.test/sitemap.xml');
  });

  it('blocks crawlers when the build sets SITE_PREVIEW', () => {
    vi.stubEnv('SITE_PREVIEW', 'true');
    expect(buildRobots('https://example.test').rules).toEqual({
      userAgent: '*',
      disallow: '/',
    });
  });
});

describe('pageMetadata', () => {
  it('builds canonical, open graph and twitter data only with a url', () => {
    const m = pageMetadata({
      title: 'Nosotros',
      description: 'Desc',
      path: '/nosotros/',
      siteUrl: 'https://example.test',
    });
    expect(m.alternates?.canonical).toBe('/nosotros/');
    expect(m.openGraph).toMatchObject({
      title: 'Nosotros | Guardia Virtual',
      locale: 'es_CO',
      siteName: 'Guardia Virtual',
      type: 'website',
    });
    expect(m.twitter).toMatchObject({ card: 'summary_large_image' });
    const bare = pageMetadata({
      title: 'Nosotros',
      description: 'Desc',
      path: '/nosotros/',
      siteUrl: '',
    });
    expect(bare.alternates).toBeUndefined();
  });
});
