/**
 * Formats a Colombian peso amount as `$1.850.000`.
 *
 * The thousands separator is applied explicitly so the output does not depend
 * on the ICU data of the running Node version. Non-integer or non-positive
 * amounts throw: a price of 0 or a fraction is always a data error here and
 * must never reach the page.
 */
export function formatCop(amount: number): string {
  if (!Number.isInteger(amount) || amount <= 0) {
    throw new RangeError(
      `formatCop: expected a positive integer, received ${amount}`,
    );
  }
  const digits = String(amount);
  const groups: string[] = [];
  for (let end = digits.length; end > 0; end -= 3) {
    groups.unshift(digits.slice(Math.max(0, end - 3), end));
  }
  return `$${groups.join('.')}`;
}
