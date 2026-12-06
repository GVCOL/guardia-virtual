import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';

/** Number of published (non-draft, with images) items in `content/<folder>`. */
export function countPublished(folder: 'products' | 'projects'): number {
  const dir = path.join(process.cwd(), 'content', folder);
  return readdirSync(dir)
    .filter((f) => f.endsWith('.json'))
    .map((f) => JSON.parse(readFileSync(path.join(dir, f), 'utf8')))
    .filter((c) => !c.draft && c.images.length > 0).length;
}

export function hasPublished(folder: 'products' | 'projects'): boolean {
  return countPublished(folder) > 0;
}
