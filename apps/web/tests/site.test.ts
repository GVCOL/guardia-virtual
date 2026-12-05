import { describe, expect, it } from 'vitest';
import { parseSiteUrl, whatsAppUrl } from '../src/lib/site';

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

describe('parseSiteUrl', () => {
  it('returns empty when unset or blank', () => {
    expect(parseSiteUrl(undefined)).toBe('');
    expect(parseSiteUrl('  ')).toBe('');
  });

  it('normalizes origins and strips the trailing slash', () => {
    expect(parseSiteUrl('https://example.com/')).toBe('https://example.com');
    expect(parseSiteUrl('http://localhost:3000')).toBe('http://localhost:3000');
  });

  it.each([
    'example.com',
    'ftp://example.com',
    'https://example.com/ruta',
    'https://example.com/?a=1',
    'https://example.com/#x',
  ])('throws naming the variable for %s', (value) => {
    expect(() => parseSiteUrl(value)).toThrow(/NEXT_PUBLIC_SITE_URL/);
  });
});
