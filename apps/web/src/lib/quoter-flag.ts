/**
 * Build-time switch. Next inlines NEXT_PUBLIC_* values, so a false constant lets
 * the bundler drop everything behind it (the quoter and the pricing rules).
 */
export const QUOTER_ENABLED = process.env.NEXT_PUBLIC_QUOTER_ENABLED === 'true';

/**
 * The first-party visit counter needs the quoter build (it posts to the PHP API)
 * and its own switch, off by default: turn it on only once the privacy policy
 * mentions it (see docs/legal/preguntas-para-abogado.md).
 */
export function hitsEnabled(
  quoter: boolean,
  flag: string | undefined,
): boolean {
  return quoter && flag === 'true';
}

export const HITS_ENABLED = hitsEnabled(
  QUOTER_ENABLED,
  process.env.NEXT_PUBLIC_HITS_ENABLED,
);
