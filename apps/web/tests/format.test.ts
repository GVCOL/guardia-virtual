import { describe, expect, it } from 'vitest';
import { formatCop } from '../src/lib/format';

describe('formatCop', () => {
  it('uses dots as thousands separators with a leading $', () => {
    expect(formatCop(1850000)).toBe('$1.850.000');
    expect(formatCop(580000)).toBe('$580.000');
    expect(formatCop(950)).toBe('$950');
    expect(formatCop(1000)).toBe('$1.000');
    expect(formatCop(12345678)).toBe('$12.345.678');
  });

  it.each([0, -1, 1.5, Number.NaN, Number.POSITIVE_INFINITY])(
    'throws for non-positive or non-integer amount %s',
    (amount) => {
      expect(() => formatCop(amount)).toThrow(RangeError);
    },
  );
});
