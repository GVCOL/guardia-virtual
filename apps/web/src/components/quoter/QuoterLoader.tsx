'use client';

import { QuoterEntry } from '#quoter-entry';

/**
 * `#quoter-entry` is aliased in next.config.ts at build time: the real quoter
 * when NEXT_PUBLIC_QUOTER_ENABLED is 'true', an empty stub otherwise. With the
 * stub, neither the quoter nor the pricing rules are in the client bundle.
 */
export function QuoterLoader() {
  return <QuoterEntry />;
}
