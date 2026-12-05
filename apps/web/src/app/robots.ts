import type { MetadataRoute } from 'next';
import { buildRobots } from '../lib/seo';
import { siteConfig } from '../lib/site';

export const dynamic = 'force-static';

export default function robots(): MetadataRoute.Robots {
  return buildRobots(siteConfig.url);
}
