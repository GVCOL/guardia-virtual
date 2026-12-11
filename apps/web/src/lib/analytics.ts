import { type HitEvent, sendHit } from './hits';

/**
 * Cookie-free analytics (Plausible-compatible: Plausible Cloud or a
 * self-hosted Plausible/Umami script). Off unless NEXT_PUBLIC_ANALYTICS_DOMAIN
 * is set. Events never carry personal data: only fixed event names.
 */
const DEFAULT_SRC = 'https://plausible.io/js/script.js';

export function parseAnalytics(
  domain: string | undefined,
  src: string | undefined,
): { domain: string; src: string } | undefined {
  const d = domain?.trim();
  if (!d) return undefined;
  const s = src?.trim() || DEFAULT_SRC;
  let url: URL;
  try {
    url = new URL(s);
  } catch {
    throw new Error(`NEXT_PUBLIC_ANALYTICS_SRC is not a valid URL: "${s}"`);
  }
  if (url.protocol !== 'https:') {
    throw new Error('NEXT_PUBLIC_ANALYTICS_SRC must be an https URL');
  }
  return { domain: d, src: url.href };
}

export const analyticsConfig = parseAnalytics(
  process.env.NEXT_PUBLIC_ANALYTICS_DOMAIN,
  process.env.NEXT_PUBLIC_ANALYTICS_SRC,
);

export type AnalyticsEvent =
  | 'cotizador_paso_2'
  | 'cotizador_paso_3'
  | 'cotizador_paso_4'
  | 'cotizacion_enviada';

/** Sends a custom event; does nothing when analytics is off or blocked. */
export function trackEvent(name: AnalyticsEvent): void {
  if (typeof window === 'undefined') return;
  // First-party counter: the quoter steps feed the funnel (the sent quote comes from the database).
  if (name !== 'cotizacion_enviada') sendHit(name as HitEvent);
  (window as unknown as { plausible?: (event: string) => void }).plausible?.(
    name,
  );
}
