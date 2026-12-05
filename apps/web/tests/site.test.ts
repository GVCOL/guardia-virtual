import { describe, expect, it } from 'vitest';
import { whatsAppUrl } from '../src/lib/site';

describe('whatsAppUrl', () => {
  it('returns undefined without a number', () => {
    expect(whatsAppUrl(undefined, 'Hola')).toBeUndefined();
    expect(whatsAppUrl('', 'Hola')).toBeUndefined();
  });

  it('builds a wa.me url with digits only and encoded text', () => {
    expect(whatsAppUrl('+57 300 123 4567', 'Hola, quiero cotizar')).toBe(
      'https://wa.me/573001234567?text=Hola%2C%20quiero%20cotizar',
    );
  });
});
