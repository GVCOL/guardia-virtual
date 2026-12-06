import { describe, expect, it } from 'vitest';
import { parseAnalytics } from '../src/lib/analytics';

describe('parseAnalytics', () => {
  it('is off without a domain', () => {
    expect(parseAnalytics(undefined, undefined)).toBeUndefined();
    expect(parseAnalytics('  ', 'https://a.test/s.js')).toBeUndefined();
  });

  it('defaults to the Plausible script', () => {
    expect(parseAnalytics('guardiavirtual.co', undefined)).toEqual({
      domain: 'guardiavirtual.co',
      src: 'https://plausible.io/js/script.js',
    });
  });

  it('accepts a self-hosted https script', () => {
    expect(parseAnalytics('a.co', 'https://stats.a.co/js/script.js')?.src).toBe(
      'https://stats.a.co/js/script.js',
    );
  });

  it('rejects invalid or non-https scripts', () => {
    expect(() => parseAnalytics('a.co', 'nope')).toThrow(/valid URL/);
    expect(() => parseAnalytics('a.co', 'http://a.co/s.js')).toThrow(/https/);
  });
});
