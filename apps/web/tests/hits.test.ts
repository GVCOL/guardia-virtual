import { describe, expect, it } from 'vitest';
import { buildHit, normalizePath, optedOut } from '../src/lib/hits';
import { hitsEnabled } from '../src/lib/quoter-flag';

describe('hits', () => {
  it('normalizes paths: no query or hash, trailing slash', () => {
    expect(normalizePath('/productos')).toBe('/productos/');
    expect(normalizePath('/cotizar/?email=a@b.co#x')).toBe('/cotizar/');
    expect(normalizePath('')).toBe('/');
  });

  it('sends the referrer only with a view', () => {
    expect(buildHit('view', '/', 'https://google.com/')).toEqual({
      e: 'view',
      p: '/',
      r: 'https://google.com/',
    });
    expect(buildHit('cotizador_paso_2', '/cotizar', 'https://x.co/')).toEqual({
      e: 'cotizador_paso_2',
      p: '/cotizar/',
    });
    expect(buildHit('view', '/')).toEqual({ e: 'view', p: '/' });
  });

  it('caps a long referrer', () => {
    expect(buildHit('view', '/', 'h'.repeat(500)).r).toHaveLength(300);
  });

  it('respects Do Not Track and Global Privacy Control', () => {
    expect(optedOut({ doNotTrack: '1' })).toBe(true);
    expect(optedOut({ globalPrivacyControl: true })).toBe(true);
    expect(optedOut({ doNotTrack: '0' })).toBe(false);
    expect(optedOut({})).toBe(false);
  });

  it('is off unless the quoter build and its own flag are both on', () => {
    expect(hitsEnabled(true, 'true')).toBe(true);
    expect(hitsEnabled(true, undefined)).toBe(false);
    expect(hitsEnabled(true, '1')).toBe(false);
    expect(hitsEnabled(false, 'true')).toBe(false);
  });
});
