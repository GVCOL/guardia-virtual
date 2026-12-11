'use client';

import { usePathname } from 'next/navigation';
import { buildWhatsAppUrl } from '../../lib/site';

export function WhatsAppButton() {
  // On the quoter the sticky Continuar bar sits bottom-right on phones: lift the button above it.
  const inQuoter = usePathname().startsWith('/cotizar');
  const href = buildWhatsAppUrl(
    'Hola, quiero información sobre seguridad electrónica.',
  );
  if (!href) return null;

  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Escríbanos por WhatsApp"
      className={`fixed right-5 ${inQuoter ? 'bottom-24 md:bottom-5' : 'bottom-5'} z-50 inline-flex size-14 items-center justify-center rounded-full bg-primary-container text-on-primary shadow-lg hover:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary`}
    >
      <svg
        aria-hidden="true"
        width="26"
        height="26"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
      >
        <path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20.5l1.7-5.2A8.5 8.5 0 1 1 21 11.5z" />
      </svg>
      <span className="sr-only">Escríbanos por WhatsApp</span>
    </a>
  );
}
