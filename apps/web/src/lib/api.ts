import {
  assertPriceMap,
  type Estimate,
  type Level,
  type PriceMap,
  type PropertyType,
  type ZoneId,
} from '@guardia/pricing';

export type QuotePayload = {
  kind: 'cameras';
  details: {
    property: PropertyType;
    zones: ZoneId[];
    cameras: number;
    level: Level;
  };
  municipio: string;
  contact: { name: string; email: string; phone: string };
  consent: { accepted: true; policyVersion: string };
  /** The price snapshot the client saw; the server recalculates with it or answers 409. */
  snapshotId: number;
  turnstileToken: string;
  /** Honeypot: must stay empty. */
  website: string;
};

export type QuoteResponse =
  | { status: 'ok'; quoteId: string; estimate: Estimate; notified: boolean }
  | { status: 'invalid'; errors: Record<string, string> }
  | { status: 'rate_limited' }
  | { status: 'prices_changed'; snapshotId: number; prices: PriceMap }
  | { status: 'unavailable' }
  | { status: 'network' }
  | { status: 'timeout' }
  | { status: 'error' };

// The API may wait up to ~30 s for mail before answering.
const DEFAULT_TIMEOUT_MS = 40_000;

const isRecord = (v: unknown): v is Record<string, unknown> =>
  v !== null && typeof v === 'object' && !Array.isArray(v);

function apiBase(): string {
  return (process.env.NEXT_PUBLIC_API_BASE || '/api').replace(/\/+$/, '');
}

export type PricesResponse =
  | { status: 'ok'; snapshotId: number; publishedAt: string; prices: PriceMap }
  | { status: 'unavailable' };

function parsePriceMap(v: unknown): PriceMap | null {
  try {
    assertPriceMap(v);
    return v;
  } catch {
    return null;
  }
}

/** Any failure (network, 503, malformed answer) means "no prices": the quoter must not guess. */
export async function fetchPrices(timeoutMs = 10_000): Promise<PricesResponse> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    const res = await fetch(`${apiBase()}/prices`, {
      headers: { Accept: 'application/json' },
      cache: 'no-store',
      signal: controller.signal,
    });
    if (res.status !== 200) return { status: 'unavailable' };
    const body: unknown = await res.json();
    if (!isRecord(body) || body.ok !== true) return { status: 'unavailable' };
    const prices = parsePriceMap(body.items);
    if (
      !prices ||
      typeof body.snapshotId !== 'number' ||
      !Number.isInteger(body.snapshotId) ||
      body.snapshotId < 1 ||
      typeof body.publishedAt !== 'string'
    )
      return { status: 'unavailable' };
    return {
      status: 'ok',
      snapshotId: body.snapshotId,
      publishedAt: body.publishedAt,
      prices,
    };
  } catch {
    return { status: 'unavailable' };
  } finally {
    clearTimeout(timer);
  }
}

export async function submitQuote(
  payload: QuotePayload,
  { timeoutMs = DEFAULT_TIMEOUT_MS }: { timeoutMs?: number } = {},
): Promise<QuoteResponse> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  let res: Response;
  try {
    res = await fetch(`${apiBase()}/quote`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
      signal: controller.signal,
    });
  } catch (e) {
    return e instanceof DOMException && e.name === 'AbortError'
      ? { status: 'timeout' }
      : { status: 'network' };
  } finally {
    clearTimeout(timer);
  }

  if (res.status === 429) return { status: 'rate_limited' };

  let body: unknown;
  try {
    body = await res.json();
  } catch {
    return { status: 'error' };
  }
  if (!isRecord(body)) return { status: 'error' };

  if (res.status === 503 && body.error === 'prices_unavailable')
    return { status: 'unavailable' };
  if (res.status === 409 && body.error === 'prices_changed') {
    const prices = parsePriceMap(body.items);
    if (prices && typeof body.snapshotId === 'number')
      return { status: 'prices_changed', snapshotId: body.snapshotId, prices };
    return { status: 'error' };
  }

  if (res.status === 422 && isRecord(body.errors)) {
    const errors: Record<string, string> = {};
    for (const [k, v] of Object.entries(body.errors)) {
      if (typeof v === 'string') errors[k] = v;
    }
    return { status: 'invalid', errors };
  }
  if (
    res.status === 201 &&
    body.ok === true &&
    typeof body.quoteId === 'string' &&
    isRecord(body.estimate) &&
    typeof body.estimate.totalCop === 'number' &&
    Array.isArray(body.estimate.breakdown) &&
    typeof body.notified === 'boolean'
  ) {
    return {
      status: 'ok',
      quoteId: body.quoteId,
      estimate: body.estimate as unknown as Estimate,
      notified: body.notified,
    };
  }
  return { status: 'error' };
}

export type ReviewPayload = {
  author: string;
  detail: string;
  category: 'hogar' | 'negocios' | 'constructoras';
  rating: number;
  text: string;
  consent: { accepted: true; policyVersion: string };
  turnstileToken: string;
  /** Honeypot: must stay empty. */
  website: string;
};

export type ReviewResponse =
  | { status: 'ok' }
  | { status: 'invalid'; errors: Record<string, string> }
  | { status: 'rate_limited' }
  | { status: 'network' }
  | { status: 'timeout' }
  | { status: 'error' };

export async function submitReview(
  payload: ReviewPayload,
  { timeoutMs = 15_000 }: { timeoutMs?: number } = {},
): Promise<ReviewResponse> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  let res: Response;
  try {
    res = await fetch(`${apiBase()}/review`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
      signal: controller.signal,
    });
  } catch (e) {
    return e instanceof DOMException && e.name === 'AbortError'
      ? { status: 'timeout' }
      : { status: 'network' };
  } finally {
    clearTimeout(timer);
  }
  if (res.status === 429) return { status: 'rate_limited' };
  let body: unknown;
  try {
    body = await res.json();
  } catch {
    return { status: 'error' };
  }
  if (!isRecord(body)) return { status: 'error' };
  if (res.status === 422 && isRecord(body.errors)) {
    const errors: Record<string, string> = {};
    for (const [k, v] of Object.entries(body.errors)) {
      if (typeof v === 'string') errors[k] = v;
    }
    return { status: 'invalid', errors };
  }
  if ((res.status === 201 || res.status === 200) && body.ok === true)
    return { status: 'ok' };
  return { status: 'error' };
}
