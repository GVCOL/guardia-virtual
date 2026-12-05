import { describe, expect, it } from 'vitest';
import { antioquiaMunicipios } from '../src/index';

describe('antioquiaMunicipios', () => {
  it('has 125 unique names including Medellín', () => {
    expect(antioquiaMunicipios).toHaveLength(125);
    expect(new Set(antioquiaMunicipios).size).toBe(125);
    expect(antioquiaMunicipios).toContain('Medellín');
  });

  it('is sorted in Spanish order', () => {
    const sorted = [...antioquiaMunicipios].sort((a, b) =>
      a.localeCompare(b, 'es'),
    );
    expect(antioquiaMunicipios).toEqual(sorted);
  });
});
