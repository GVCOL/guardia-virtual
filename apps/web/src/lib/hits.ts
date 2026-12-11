import { QUOTER_ENABLED } from './quoter-flag';

/**
 * First-party, cookie-free visit counter. Posts to the PHP API (only present in
 * the enabled build). Sends a fixed event name, the path without query string
 * and, for the first page view of a load, the referrer. Nothing else: no IDs,
 * no storage. Skipped when the browser sends Do Not Track or Global Privacy Control.
 */
export type HitEvent =
  | 'view'
  | 'cotizador_paso_2'
  | 'cotizador_paso_3'
  | 'cotizador_paso_4';

export type HitPayload = { e: HitEvent; p: string; r?: string };

/** Normalizes the path the way the API stores it: no query/hash, trailing slash. */
export function normalizePath(pathname: string): string {
  const clean = pathname.split(/[?#]/)[0] || '/';
  return clean.endsWith('/') ? clean : `${clean}/`;
}

export function buildHit(
  event: HitEvent,
  pathname: string,
  referrer?: string,
): HitPayload {
  const hit: HitPayload = { e: event, p: normalizePath(pathname) };
  if (event === 'view' && referrer) hit.r = referrer.slice(0, 300);
  return hit;
}

export function optedOut(nav: {
  doNotTrack?: string | null;
  globalPrivacyControl?: boolean;
}): boolean {
  return nav.doNotTrack === '1' || nav.globalPrivacyControl === true;
}

// Same base as lib/api.ts, repeated so this module never pulls in the pricing package.
const apiBase = () =>
  (process.env.NEXT_PUBLIC_API_BASE || '/api').replace(/\/+$/, '');

let referrerSent = false;

export function sendHit(event: HitEvent, pathname?: string): void {
  if (!QUOTER_ENABLED || typeof window === 'undefined') return;
  if (optedOut(navigator as Parameters<typeof optedOut>[0])) return;
  const hit = buildHit(
    event,
    pathname ?? window.location.pathname,
    referrerSent ? undefined : document.referrer,
  );
  if (event === 'view') referrerSent = true;
  try {
    void fetch(`${apiBase()}/hit`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(hit),
      keepalive: true,
    }).catch(() => {});
  } catch {
    // The counter must never break the page.
  }
}
