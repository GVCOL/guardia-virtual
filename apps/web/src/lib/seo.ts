import type { Metadata, MetadataRoute } from 'next';
import { siteConfig } from './site';

export const LOGO_PATH = '/brand/logo-ojo-rojo-con-eslogan.jpg';
// 1200x630 card for link previews (WhatsApp, Facebook, X): the logo with its slogan, centered.
export const SHARE_IMAGE_PATH = '/brand/og-guardia-virtual.jpg';
const PLACEHOLDER_PRODUCT_PATH = '/productos/sin-productos/';

type SeoConfig = {
  url?: string;
  whatsappNumber?: string;
  email?: string;
};

function origin(url: string | undefined): string {
  return (url ?? '').replace(/\/+$/, '');
}

/**
 * schema.org LocalBusiness. Contact fields and absolute URLs are included only
 * when configured; never ratings, reviews, hours or price ranges.
 */
export function buildLocalBusinessJsonLd(
  config: SeoConfig = siteConfig,
  rating?: { value: number; count: number },
): object {
  const base = origin(config.url);
  const digits = config.whatsappNumber?.replace(/\D/g, '');
  return {
    '@context': 'https://schema.org',
    '@type': 'LocalBusiness',
    name: siteConfig.name,
    description:
      'Venta e instalación de cámaras de seguridad e internet satelital en Antioquia.',
    areaServed: siteConfig.coverage,
    ...(base && { url: base, image: `${base}${LOGO_PATH}` }),
    ...(digits && { telephone: `+${digits}` }),
    ...(config.email && { email: config.email }),
    // Only real, published reviews: never emitted without at least one.
    ...(rating &&
      rating.count > 0 && {
        aggregateRating: {
          '@type': 'AggregateRating',
          ratingValue: rating.value,
          reviewCount: rating.count,
          bestRating: 5,
          worstRating: 1,
        },
      }),
  };
}

/** Serialises JSON-LD safely for an inline script tag. */
export function serializeJsonLd(data: object): string {
  return JSON.stringify(data).replace(/</g, '\\u003c');
}

// /cotizar/ and /politica-de-datos/ are listed only when the quoter is enabled (QUOTER_ENABLED): the
// provisional page is noindex and must stay out of the sitemap.
const STATIC_BEFORE_PRODUCTS = ['/', '/productos/'];
const QUOTER_ROUTES = ['/cotizar/', '/politica-de-datos/'];
const STATIC_AFTER_PRODUCTS = [
  '/servicios/',
  '/proyectos/',
  '/nosotros/',
  '/contacto/',
];

/**
 * Pure sitemap builder. `products` must be the published products (from
 * getProducts()), never generateStaticParams, which may hold a placeholder.
 * Without a base URL the list is empty: sitemap URLs cannot be relative.
 * No lastModified: there is no reliable per-page modification date.
 */
export function buildSitemapEntries({
  baseUrl,
  products,
  quoterEnabled = false,
}: {
  baseUrl: string;
  products: { slug: string }[];
  quoterEnabled?: boolean;
}): MetadataRoute.Sitemap {
  const base = origin(baseUrl);
  if (!base) return [];
  return [
    ...STATIC_BEFORE_PRODUCTS,
    ...products.map((p) => `/productos/${p.slug}/`),
    ...(quoterEnabled ? QUOTER_ROUTES : []),
    ...STATIC_AFTER_PRODUCTS,
  ].map((p) => ({ url: `${base}${p}` }));
}

/**
 * Preview mode keeps the whole site out of search engines. It has its own
 * switch on purpose: ALLOW_PLACEHOLDERS only lets placeholder photos through
 * the build, and the e2e test sites set it while still being indexable.
 */
export function isPreviewMode(
  env: Record<string, string | undefined> = process.env,
): boolean {
  return env.SITE_PREVIEW === 'true';
}

export function buildRobots(
  baseUrl: string,
  preview = isPreviewMode(),
): MetadataRoute.Robots {
  const base = origin(baseUrl);
  // Preview mode: ask crawlers to stay out.
  if (preview) return { rules: { userAgent: '*', disallow: '/' } };
  return {
    rules: { userAgent: '*', allow: '/', disallow: PLACEHOLDER_PRODUCT_PATH },
    ...(base && { sitemap: `${base}/sitemap.xml` }),
  };
}

/**
 * Per-page metadata. Canonical and Open Graph images need an absolute origin,
 * so they are emitted only when NEXT_PUBLIC_SITE_URL is configured.
 * `title` is the short title; the layout template appends the site name.
 */
export function pageMetadata({
  title,
  description,
  path,
  siteUrl = siteConfig.url,
}: {
  title: string;
  description: string;
  path: string;
  siteUrl?: string;
}): Metadata {
  const configured = origin(siteUrl) !== '';
  const fullTitle = title.includes(siteConfig.name)
    ? title
    : `${title} | ${siteConfig.name}`;
  const images = configured
    ? [
        {
          url: SHARE_IMAGE_PATH,
          width: 1200,
          height: 630,
          alt: siteConfig.name,
        },
      ]
    : undefined;
  return {
    title,
    description,
    ...(configured && { alternates: { canonical: path } }),
    openGraph: {
      title: fullTitle,
      description,
      type: 'website',
      locale: 'es_CO',
      siteName: siteConfig.name,
      ...(configured && { url: path }),
      ...(images && { images }),
    },
    twitter: {
      card: 'summary_large_image',
      title: fullTitle,
      description,
      ...(images && { images: [SHARE_IMAGE_PATH] }),
    },
  };
}
