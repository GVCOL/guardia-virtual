import type { Estimate, Level, PropertyType, ZoneId } from '@guardia/pricing';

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
  turnstileToken: string;
  /** Honeypot: must stay empty. */
  website: string;
};

export type QuoteResponse =
  | { status: 'ok'; quoteId: string; estimate: Estimate; notified: boolean }
  | { status: 'invalid'; errors: Record<string, string> }
  | { status: 'rate_limited' }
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
