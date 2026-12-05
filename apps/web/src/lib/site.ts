export const siteConfig = {
  name: 'Guardia Virtual',
  url: process.env.NEXT_PUBLIC_SITE_URL ?? '',
  whatsappNumber: process.env.NEXT_PUBLIC_WHATSAPP_NUMBER || undefined,
  email: process.env.NEXT_PUBLIC_CONTACT_EMAIL || undefined,
  coverage: 'Antioquia',
} as const;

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
