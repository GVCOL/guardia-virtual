import { describe, expect, it } from 'vitest';
import { latestPrice, loadCatalog, priceHistory } from '../src/index';

const catalog = loadCatalog();

describe('catalog', () => {
  it('loads and cross-references without errors', () => {
    expect(catalog.items.length).toBeGreaterThan(0);
    expect(catalog.quotes).toHaveLength(4);
  });

  it('has no unused items', () => {
    const used = new Set(
      catalog.quotes.flatMap((q) => q.lines.map((l) => l.item)),
    );
    expect(
      catalog.items.filter((i) => !used.has(i.id)).map((i) => i.id),
    ).toEqual([]);
  });

  it('line sums match the printed total unless a note explains it', () => {
    for (const q of catalog.quotes) {
      const sum = q.lines.reduce((s, l) => s + l.qty * l.unitCop, 0);
      if (q.totalNote) expect(sum).not.toBe(q.totalCop);
      else expect(sum, q.id).toBe(q.totalCop);
    }
  });

  it('returns price history and latest price', () => {
    expect(
      priceHistory(catalog, 'instalacion-cctv-global').map((p) => p.unitCop),
    ).toEqual([7000000, 5500000]);
    expect(latestPrice(catalog, 'disco-2tb')).toBe(550000);
    expect(latestPrice(catalog, 'nope')).toBeUndefined();
  });
});
