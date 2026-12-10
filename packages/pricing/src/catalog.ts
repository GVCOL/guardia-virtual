import { z } from 'zod';
import items from '../data/catalog/items.json';
import tikuna from '../data/catalog/quotes/2023-11-29-ed-tikuna.json';
import almendros from '../data/catalog/quotes/2025-10-21-club-los-almendros.json';
import misak from '../data/catalog/quotes/2026-01-24-ed-misak.json';
import santaFe from '../data/catalog/quotes/2026-10-01-portal-de-santa-fe.json';

// To add a quote: drop its JSON in data/catalog/quotes and register it below.
const rawQuotes: unknown[] = [tikuna, almendros, misak, santaFe];

const slug = z.string().regex(/^[a-z0-9-]+$/);
const cop = z.number().int().positive();

export const catalogItemSchema = z
  .object({
    id: slug,
    category: z.string().min(1),
    name: z.string().min(1),
    unit: z.string().min(1),
    brand: z.string().optional(),
    ref: z.string().optional(),
    lengthM: z.number().int().positive().optional(),
  })
  .strict();

export const catalogQuoteSchema = z
  .object({
    id: slug,
    client: z.string().min(1),
    date: z.iso.date(),
    totalCop: cop,
    totalNote: z.string().optional(),
    warrantyMonths: z.number().int().positive(),
    payment: z.string().min(1),
    lines: z
      .array(
        z
          .object({
            item: slug,
            qty: z.number().int().positive(),
            unitCop: cop,
            note: z.string().optional(),
          })
          .strict(),
      )
      .min(1),
  })
  .strict();

export type CatalogItem = z.infer<typeof catalogItemSchema>;
export type CatalogQuote = z.infer<typeof catalogQuoteSchema>;

export interface PriceObservation {
  quoteId: string;
  date: string;
  unitCop: number;
  qty: number;
  note?: string;
}

export interface Catalog {
  items: CatalogItem[];
  quotes: CatalogQuote[];
}

/** Parses and cross-checks the catalog; throws on unknown items or duplicate ids. */
export function loadCatalog(): Catalog {
  const parsedItems = z.array(catalogItemSchema).parse(items);
  const parsedQuotes = z.array(catalogQuoteSchema).parse(rawQuotes);
  const ids = new Set(parsedItems.map((i) => i.id));
  if (ids.size !== parsedItems.length) throw new Error('duplicate item id');
  if (new Set(parsedQuotes.map((q) => q.id)).size !== parsedQuotes.length)
    throw new Error('duplicate quote id');
  for (const q of parsedQuotes)
    for (const l of q.lines)
      if (!ids.has(l.item)) throw new Error(`${q.id}: unknown item ${l.item}`);
  return { items: parsedItems, quotes: parsedQuotes };
}

/** Real prices charged for an item, oldest first. */
export function priceHistory(
  catalog: Catalog,
  itemId: string,
): PriceObservation[] {
  return catalog.quotes
    .flatMap((q) =>
      q.lines
        .filter((l) => l.item === itemId)
        .map((l) => ({
          quoteId: q.id,
          date: q.date,
          unitCop: l.unitCop,
          qty: l.qty,
          ...(l.note ? { note: l.note } : {}),
        })),
    )
    .sort((a, b) => a.date.localeCompare(b.date));
}

/** Most recent real unit price, or undefined if never quoted. */
export function latestPrice(
  catalog: Catalog,
  itemId: string,
): number | undefined {
  return priceHistory(catalog, itemId).at(-1)?.unitCop;
}
