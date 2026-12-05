import type { MetadataRoute } from 'next';
import { getProducts } from '../content/load';
import { QUOTER_ENABLED } from '../lib/quoter-flag';
import { buildSitemapEntries } from '../lib/seo';
import { siteConfig } from '../lib/site';

export const dynamic = 'force-static';

export default function sitemap(): MetadataRoute.Sitemap {
  if (!siteConfig.url) {
    console.warn(
      'sitemap.xml: NEXT_PUBLIC_SITE_URL is not set; emitting an empty sitemap.',
    );
  }
  return buildSitemapEntries({
    baseUrl: siteConfig.url,
    products: getProducts(),
    quoterEnabled: QUOTER_ENABLED,
  });
}
