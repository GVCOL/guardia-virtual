/**
 * Build-time switch. Next inlines NEXT_PUBLIC_* values, so a false constant lets
 * the bundler drop everything behind it (the quoter and the pricing rules).
 */
export const QUOTER_ENABLED = process.env.NEXT_PUBLIC_QUOTER_ENABLED === 'true';
