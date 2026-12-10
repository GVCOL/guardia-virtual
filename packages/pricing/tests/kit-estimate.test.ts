import { describe, expect, it } from 'vitest';
import { estimateFromKit, loadCatalog, loadKits } from '../src/index';

const catalog = loadCatalog();
const kits = loadKits();

describe('estimateFromKit', () => {
  it('prices every kit item from the catalog', () => {
    for (const t of Object.keys(kits.technologies))
      expect(() => estimateFromKit(catalog, kits, t, 1)).not.toThrow();
  });

  it('is close to the real Los Almendros quote (18 analog cameras)', () => {
    const e = estimateFromKit(catalog, kits, 'analogico', 18);
    expect(Math.abs(e.totalCop - 20_545_000) / 20_545_000).toBeLessThan(0.2);
  });

  it('is close to the real Portal de Santa Fe quote (7 IP cameras)', () => {
    const e = estimateFromKit(catalog, kits, 'ip', 7);
    expect(Math.abs(e.totalCop - 15_998_000) / 15_998_000).toBeLessThan(0.2);
  });

  it('rounds up to 1000 and total = materials + labor', () => {
    const e = estimateFromKit(catalog, kits, 'ip', 5);
    expect(e.totalCop % 1000).toBe(0);
    expect(e.totalCop).toBe(e.materialsCop + e.laborCop);
  });

  it('adds a second PoE switch above 8 cameras', () => {
    const sw = (n: number) =>
      estimateFromKit(catalog, kits, 'ip', n).lines.find((l) =>
        l.item.startsWith('switch-poe'),
      )?.qty;
    expect([sw(8), sw(9)]).toEqual([1, 2]);
  });

  it('rejects unknown technology and out-of-range cameras', () => {
    expect(() => estimateFromKit(catalog, kits, 'x', 4)).toThrow();
    expect(() => estimateFromKit(catalog, kits, 'ip', 17)).toThrow();
    expect(() => estimateFromKit(catalog, kits, 'ip', 0)).toThrow();
  });
});
