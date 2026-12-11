import { QuoteInputError } from './errors';
import type { Level } from './types';

export const PRICE_LEVELS: readonly Level[] = ['basico', 'estandar', 'premium'];

export type PriceItemKey = `${'camara' | 'grabador'}_${Level}`;
export type PriceMap = Record<PriceItemKey, number>;

export const PRICE_ITEM_KEYS: readonly PriceItemKey[] = (
  ['camara', 'grabador'] as const
).flatMap((kind) => PRICE_LEVELS.map((l) => `${kind}_${l}` as PriceItemKey));

/** Throws QuoteInputError('prices_invalid') unless every item is a positive integer. */
export function assertPriceMap(p: unknown): asserts p is PriceMap {
  if (p === null || typeof p !== 'object' || Array.isArray(p))
    throw new QuoteInputError('prices_invalid');
  for (const k of PRICE_ITEM_KEYS) {
    const v = (p as Record<string, unknown>)[k];
    if (!Number.isInteger(v) || (v as number) <= 0)
      throw new QuoteInputError('prices_invalid', `prices_invalid: ${k}`);
  }
}
