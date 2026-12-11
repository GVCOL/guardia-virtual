import { afterEach, describe, expect, it, vi } from 'vitest';
import prices from '../../../packages/pricing/fixtures/cameras-prices.json';
import { fetchPrices, type QuotePayload, submitQuote } from '../src/lib/api';
import { formatCop } from '../src/lib/format';

const payload: QuotePayload = {
  kind: 'cameras',
  details: {
    property: 'casa',
    zones: ['patio'],
    cameras: 2,
    level: 'estandar',
  },
  municipio: 'Bello',
  contact: { name: 'Ana', email: 'ana@example.com', phone: '3001234567' },
  consent: { accepted: true, policyVersion: '2026-12' },
  snapshotId: 5,
  turnstileToken: 'tok',
  website: '',
};

const json = (status: number, body: unknown) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { 'content-type': 'application/json' },
  });

afterEach(() => vi.unstubAllGlobals());

describe('submitQuote', () => {
  it('posts JSON to /api/quote and maps 201', async () => {
    const fetchMock = vi.fn().mockResolvedValue(
      json(201, {
        ok: true,
        quoteId: 'abc',
        estimate: { totalCop: 1850000, breakdown: [], rulesVersion: 'v' },
        notified: false,
      }),
    );
    vi.stubGlobal('fetch', fetchMock);
    const res = await submitQuote(payload);
    expect(res).toMatchObject({
      status: 'ok',
      quoteId: 'abc',
      notified: false,
    });
    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe('/api/quote');
    expect(init.method).toBe('POST');
    expect(init.headers['Content-Type']).toBe('application/json');
    expect(JSON.parse(init.body).website).toBe('');
    expect(JSON.parse(init.body).snapshotId).toBe(5);
  });

  it('maps 422 to field errors', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValue(
          json(422, { ok: false, errors: { municipio: 'No' } }),
        ),
    );
    expect(await submitQuote(payload)).toEqual({
      status: 'invalid',
      errors: { municipio: 'No' },
    });
  });

  it('maps 429', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValue(json(429, { ok: false, error: 'rate_limited' })),
    );
    expect(await submitQuote(payload)).toEqual({ status: 'rate_limited' });
  });

  it('maps network failure', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed')));
    expect(await submitQuote(payload)).toEqual({ status: 'network' });
  });

  it('maps timeout', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(
        (_u: string, init: RequestInit) =>
          new Promise((_res, rej) => {
            init.signal?.addEventListener('abort', () =>
              rej(new DOMException('aborted', 'AbortError')),
            );
          }),
      ),
    );
    expect(await submitQuote(payload, { timeoutMs: 20 })).toEqual({
      status: 'timeout',
    });
  });

  it('maps invalid JSON, odd shapes and server errors to error', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(new Response('<html>', { status: 201 })),
    );
    expect(await submitQuote(payload)).toEqual({ status: 'error' });
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(json(201, { ok: true })));
    expect(await submitQuote(payload)).toEqual({ status: 'error' });
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(json(500, { error: 'x' })),
    );
    expect(await submitQuote(payload)).toEqual({ status: 'error' });
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(json(422, { ok: false })));
    expect(await submitQuote(payload)).toEqual({ status: 'error' });
  });
});

describe('price formatting', () => {
  it('formats pesos like Money::cop', () => {
    expect(formatCop(1850000)).toBe('$1.850.000');
    expect(formatCop(980000)).toBe('$980.000');
    expect(formatCop(1000)).toBe('$1.000');
  });
});

describe('submitQuote prices', () => {
  it('maps 503 prices_unavailable to unavailable', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValue(
          json(503, { ok: false, error: 'prices_unavailable' }),
        ),
    );
    expect(await submitQuote(payload)).toEqual({ status: 'unavailable' });
  });

  it('maps 409 prices_changed with the new prices', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        json(409, {
          ok: false,
          error: 'prices_changed',
          snapshotId: 6,
          publishedAt: '2026-12-05T09:00:00Z',
          items: prices,
        }),
      ),
    );
    expect(await submitQuote(payload)).toEqual({
      status: 'prices_changed',
      snapshotId: 6,
      prices,
    });
  });

  it('treats a 409 with broken prices as a generic error', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        json(409, {
          ok: false,
          error: 'prices_changed',
          snapshotId: 6,
          items: { ...prices, camara_basico: 0 },
        }),
      ),
    );
    expect(await submitQuote(payload)).toEqual({ status: 'error' });
  });
});

describe('fetchPrices', () => {
  const okBody = {
    ok: true,
    snapshotId: 5,
    publishedAt: '2026-12-05T09:00:00Z',
    items: prices,
  };

  it('reads GET /api/prices', async () => {
    const fetchMock = vi.fn().mockResolvedValue(json(200, okBody));
    vi.stubGlobal('fetch', fetchMock);
    expect(await fetchPrices()).toEqual({
      status: 'ok',
      snapshotId: 5,
      publishedAt: '2026-12-05T09:00:00Z',
      prices,
    });
    expect(fetchMock.mock.calls[0][0]).toBe('/api/prices');
  });

  it.each([
    ['a 503', () => json(503, { ok: false, error: 'prices_unavailable' })],
    [
      'a missing item',
      () => json(200, { ...okBody, items: { camara_basico: 1 } }),
    ],
    [
      'a zero price',
      () => json(200, { ...okBody, items: { ...prices, grabador_premium: 0 } }),
    ],
    ['a bad snapshot id', () => json(200, { ...okBody, snapshotId: 'x' })],
    ['not JSON', () => new Response('<html>', { status: 200 })],
  ])('answers unavailable for %s', async (_name, make) => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(make()));
    expect(await fetchPrices()).toEqual({ status: 'unavailable' });
  });

  it('answers unavailable when the network fails', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('x')));
    expect(await fetchPrices()).toEqual({ status: 'unavailable' });
  });
});
