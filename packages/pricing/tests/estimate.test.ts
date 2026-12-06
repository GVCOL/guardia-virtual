import { describe, expect, it } from 'vitest';
import cases from '../fixtures/cameras-cases.json';
import prices from '../fixtures/cameras-prices.json';
import {
  type CameraQuoteInput,
  estimateCameras,
  loadRules,
  QuoteInputError,
  suggestCameras,
} from '../src/index';

const rules = loadRules();
const base: CameraQuoteInput = {
  property: 'casa',
  zones: ['entrada'],
  cameras: 2,
  level: 'basico',
};

describe('estimateCameras fixtures', () => {
  it('has the required coverage', () => {
    expect(cases.length).toBeGreaterThanOrEqual(8);
  });

  for (const c of cases) {
    it(`${c.input.property}/${c.input.level}/${c.input.cameras} -> ${c.expectedTotalCop}`, () => {
      const e = estimateCameras(c.input as CameraQuoteInput, rules, prices);
      expect(e.totalCop).toBe(c.expectedTotalCop);
      expect(e.breakdown).toEqual(c.expectedBreakdown);
      expect(e.totalCop % 1000).toBe(0);
      expect(e.breakdown.reduce((s, b) => s + b.amountCop, 0)).toBe(e.totalCop);
      expect(e.rulesVersion).toBe(rules.meta.version);
    });
  }
});

function codeOf(input: unknown): string | undefined {
  try {
    estimateCameras(input as CameraQuoteInput, rules, prices);
  } catch (err) {
    expect(err).toBeInstanceOf(QuoteInputError);
    return (err as QuoteInputError).code;
  }
  return undefined;
}

describe('estimateCameras validation', () => {
  it('rejects cameras out of range', () => {
    expect(codeOf({ ...base, cameras: 0 })).toBe('cameras_out_of_range');
    expect(codeOf({ ...base, cameras: 17 })).toBe('cameras_out_of_range');
    expect(codeOf({ ...base, cameras: 1.5 })).toBe('cameras_out_of_range');
  });
  it('rejects empty zones', () => {
    expect(codeOf({ ...base, zones: [] })).toBe('zones_empty');
  });
  it('rejects unknown values', () => {
    expect(codeOf({ ...base, level: 'oro' })).toBe('unknown_level');
    expect(codeOf({ ...base, property: 'castillo' })).toBe('unknown_property');
    expect(codeOf({ ...base, zones: ['techo'] })).toBe('unknown_zone');
  });
});

describe('suggestCameras', () => {
  it('sums zone suggestions', () => {
    expect(suggestCameras(['entrada', 'patio'], rules)).toBe(3);
  });
  it('clamps to the limits', () => {
    expect(suggestCameras([], rules)).toBe(1);
    const all = Array(10).fill('patio') as never[];
    expect(suggestCameras(all, rules)).toBe(16);
  });
});

describe('estimateCameras prices', () => {
  it('rejects a missing, non-integer or non-positive price', () => {
    for (const bad of [
      { ...prices, camara_basico: undefined },
      { ...prices, grabador_premium: 1000.5 },
      { ...prices, camara_estandar: 0 },
      { ...prices, grabador_basico: -5 },
      null,
    ]) {
      expect(() =>
        estimateCameras(base, rules, bad as unknown as typeof prices),
      ).toThrowError(expect.objectContaining({ code: 'prices_invalid' }));
    }
  });
});
