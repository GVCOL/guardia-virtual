import { z } from 'zod';
import kitsJson from '../data/catalog/kits.json';
import { type Catalog, latestPrice } from './catalog';

const slug = z.string().regex(/^[a-z0-9-]+$/);
const qtyLine = z.object({ item: slug, qty: z.number().positive() }).strict();
const meterLine = z
  .object({ item: slug, meters: z.number().positive() })
  .strict();

export const kitsSchema = z
  .object({
    meta: z.object({ version: z.string(), note: z.string() }).strict(),
    laborPct: z.number().int().nonnegative(),
    miscMaterialsPct: z.number().int().nonnegative(),
    technologies: z.record(
      z.string(),
      z
        .object({
          label: z.string(),
          maxCameras: z.number().int().positive(),
          perCamera: z.array(z.union([qtyLine, meterLine])),
          perGroup: z
            .array(
              z
                .object({
                  item: slug,
                  per: z.number().int().positive(),
                  qty: z.number().positive(),
                })
                .strict(),
            )
            .default([]),
          fixed: z.array(qtyLine),
        })
        .strict(),
    ),
  })
  .strict();

export type Kits = z.infer<typeof kitsSchema>;
export type Technology = string;

export interface KitLine {
  item: string;
  qty: number;
  unit: string;
  unitCop: number;
  amountCop: number;
}

export interface KitEstimate {
  technology: Technology;
  cameras: number;
  materialsCop: number;
  laborCop: number;
  totalCop: number;
  lines: KitLine[];
}

export function loadKits(): Kits {
  return kitsSchema.parse(kitsJson);
}

/**
 * Bill-of-materials estimate: per-camera kit + fixed kit + group items
 * (e.g. one PoE switch per 8 cameras), priced from the latest real quote,
 * plus labor as a percentage of materials. Total rounds up to 1000.
 */
export function estimateFromKit(
  catalog: Catalog,
  kits: Kits,
  technology: Technology,
  cameras: number,
): KitEstimate {
  const tech = kits.technologies[technology];
  if (!tech) throw new Error(`unknown technology: ${technology}`);
  if (!Number.isInteger(cameras) || cameras < 1 || cameras > tech.maxCameras)
    throw new Error(`cameras out of range: ${cameras}`);
  const byId = new Map(catalog.items.map((i) => [i.id, i]));
  const lines: KitLine[] = [];
  const add = (item: string, qty: number, perMeter?: number) => {
    const price = latestPrice(catalog, item);
    const def = byId.get(item);
    if (price === undefined || !def) throw new Error(`no price for ${item}`);
    if (perMeter !== undefined && !def.lengthM)
      throw new Error(`${item} has no lengthM`);
    const unitCop =
      perMeter !== undefined ? price / (def.lengthM as number) : price;
    lines.push({
      item,
      qty,
      unit: perMeter !== undefined ? 'metro' : def.unit,
      unitCop: Math.round(unitCop),
      amountCop: Math.round(unitCop * qty),
    });
  };
  for (const l of tech.perCamera)
    'meters' in l
      ? add(l.item, l.meters * cameras, 1)
      : add(l.item, l.qty * cameras);
  for (const g of tech.perGroup)
    add(g.item, Math.ceil(cameras / g.per) * g.qty);
  for (const l of tech.fixed) add(l.item, l.qty);
  const itemsCop = lines.reduce((s, l) => s + l.amountCop, 0);
  const materialsCop =
    itemsCop + Math.round((itemsCop * kits.miscMaterialsPct) / 100);
  const laborCop = Math.round((materialsCop * kits.laborPct) / 100);
  const totalCop = Math.ceil((materialsCop + laborCop) / 1000) * 1000;
  return {
    technology,
    cameras,
    materialsCop,
    laborCop: totalCop - materialsCop,
    totalCop,
    lines,
  };
}
