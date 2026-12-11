import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import type { z } from 'zod';
import {
  type Product,
  type Project,
  productSchema,
  projectSchema,
  type Review,
  reviewSchema,
  type Service,
  serviceSchema,
} from './schema';

const webRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');

function defaultDir(): string {
  return process.env.CONTENT_DIR
    ? resolve(process.env.CONTENT_DIR)
    : join(webRoot, 'content');
}

function loadAll<T extends { slug: string }>(
  contentDir: string,
  folder: string,
  schema: z.ZodType<T>,
): T[] {
  const dir = join(contentDir, folder);
  if (!existsSync(dir)) return [];
  const files = readdirSync(dir)
    .filter((f) => f.endsWith('.json'))
    .sort();
  const seen = new Map<string, string>();
  const items: T[] = [];
  for (const file of files) {
    const path = join(dir, file);
    let raw: unknown;
    try {
      raw = JSON.parse(readFileSync(path, 'utf8'));
    } catch (e) {
      throw new Error(`Invalid JSON in ${path}: ${(e as Error).message}`);
    }
    const result = schema.safeParse(raw);
    if (!result.success) {
      const issues = result.error.issues
        .map((i) => `field "${i.path.join('.') || '(root)'}": ${i.message}`)
        .join('; ');
      throw new Error(`Invalid content in ${path}: ${issues}`);
    }
    const prev = seen.get(result.data.slug);
    if (prev) {
      throw new Error(
        `Duplicate slug "${result.data.slug}" in ${prev} and ${path}`,
      );
    }
    seen.set(result.data.slug, path);
    items.push(result.data);
  }
  return items;
}

/**
 * Placeholder photos (images-src/placeholder/) exist only to preview the
 * design. A real deploy (NEXT_PUBLIC_SITE_URL set) refuses to include them,
 * unless ALLOW_PLACEHOLDERS=true is set on purpose.
 */
function refusePlaceholders(slug: string, images: string[]): void {
  if (!process.env.NEXT_PUBLIC_SITE_URL) return;
  if (process.env.ALLOW_PLACEHOLDERS === 'true') return;
  if (images.some((i) => i.startsWith('placeholder/'))) {
    throw new Error(
      `Content "${slug}" uses a placeholder image. Replace it with a real photo before deploying (or set ALLOW_PLACEHOLDERS=true for a preview).`,
    );
  }
}

const byText =
  <T>(key: (x: T) => string) =>
  (a: T, b: T) =>
    key(a).localeCompare(key(b), 'es');

export function getProducts(contentDir: string = defaultDir()): Product[] {
  const products = loadAll(contentDir, 'products', productSchema)
    .filter((p) => !p.draft && p.images.length > 0)
    .sort(byText((p) => p.name));
  for (const p of products) refusePlaceholders(p.slug, p.images);
  return products;
}

export function getProduct(
  slug: string,
  contentDir?: string,
): Product | undefined {
  return getProducts(contentDir).find((p) => p.slug === slug);
}

// Services have an optional image, so only the draft flag excludes them.
export function getServices(contentDir: string = defaultDir()): Service[] {
  const services = loadAll(contentDir, 'services', serviceSchema)
    .filter((s) => !s.draft)
    .sort(byText((s) => s.name));
  for (const s of services)
    refusePlaceholders(s.slug, s.image ? [s.image] : []);
  return services;
}

export function getProjects(contentDir: string = defaultDir()): Project[] {
  const projects = loadAll(contentDir, 'projects', projectSchema)
    .filter((p) => !p.draft && p.images.length > 0)
    .sort(byText((p) => p.title));
  for (const p of projects) refusePlaceholders(p.slug, p.images);
  return projects;
}

/** Published reviews, newest first. Drafts (pending moderation) are excluded. */
export function getReviews(contentDir: string = defaultDir()): Review[] {
  return loadAll(contentDir, 'reviews', reviewSchema)
    .filter((r) => !r.draft)
    .sort((a, b) => b.date.localeCompare(a.date));
}

export function averageRating(
  reviews: Review[],
): { value: number; count: number } | undefined {
  if (reviews.length === 0) return undefined;
  const sum = reviews.reduce((s, r) => s + r.rating, 0);
  return {
    value: Math.round((sum / reviews.length) * 10) / 10,
    count: reviews.length,
  };
}
