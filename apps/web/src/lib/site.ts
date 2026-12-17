/**
 * Validates NEXT_PUBLIC_SITE_URL: must be an http(s) origin (path only "/",
 * no query or hash). Returns it without trailing slash; '' when unset.
 */
export function parseSiteUrl(raw: string | undefined): string {
  const value = raw?.trim();
  if (!value) return '';
  let url: URL;
  try {
    url = new URL(value);
  } catch {
    throw new Error(
      `NEXT_PUBLIC_SITE_URL is not a valid URL: "${value}". Use an origin such as https://example.com`,
    );
  }
  if (
    (url.protocol !== 'http:' && url.protocol !== 'https:') ||
    url.pathname !== '/' ||
    url.search !== '' ||
    url.hash !== '' ||
    url.username !== '' ||
    url.password !== ''
  ) {
    throw new Error(
      `NEXT_PUBLIC_SITE_URL must be an http(s) origin without path, query or hash: "${value}"`,
    );
  }
  return url.origin;
}

export const siteConfig = {
  name: 'Guardia Virtual',
  url: parseSiteUrl(process.env.NEXT_PUBLIC_SITE_URL),
  whatsappNumber: process.env.NEXT_PUBLIC_WHATSAPP_NUMBER || undefined,
  email: process.env.NEXT_PUBLIC_CONTACT_EMAIL || undefined,
  coverage: 'Antioquia',
} as const;

// Prefilled message for the generic WhatsApp entry points (floating button, footer, contact, CTA band).
export const WHATSAPP_GREETING =
  '¡Hola, Guardia Virtual! Quiero cotizar cámaras de seguridad para mi hogar o negocio. ¿Me pueden ayudar?';

export function whatsAppUrl(
  number: string | undefined,
  message: string,
): string | undefined {
  const digits = number?.replace(/\D/g, '');
  if (!digits) return undefined;
  return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}

export function buildWhatsAppUrl(message: string): string | undefined {
  return whatsAppUrl(siteConfig.whatsappNumber, message);
}
