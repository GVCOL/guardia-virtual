'use client';

import type { PriceMap } from '@guardia/pricing';
import { useEffect, useState } from 'react';
import { fetchPrices } from '../../lib/api';

export type PricesState =
  | { state: 'loading' }
  | { state: 'unavailable' }
  | { state: 'ready'; snapshotId: number; prices: PriceMap };

/** The daily prices the server will use to recalculate. Loaded once per visit. */
export function usePrices() {
  const [prices, setPrices] = useState<PricesState>({ state: 'loading' });
  useEffect(() => {
    let live = true;
    fetchPrices().then((r) => {
      if (!live) return;
      setPrices(
        r.status === 'ok'
          ? { state: 'ready', snapshotId: r.snapshotId, prices: r.prices }
          : { state: 'unavailable' },
      );
    });
    return () => {
      live = false;
    };
  }, []);
  return [prices, setPrices] as const;
}
