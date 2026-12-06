'use client';

import { usePathname } from 'next/navigation';

/**
 * Appears after scrolling down (CSS scroll timeline: hidden by default and in
 * browsers or modes without it). Not shown in the quoter, where the sticky
 * Atrás / Continuar bar already sits at the bottom.
 */
export function BackToTop() {
  if (usePathname().startsWith('/cotizar')) return null;
  return (
    <a
      href="#contenido"
      aria-label="Volver arriba"
      className="back-to-top fixed bottom-5 left-5 z-40 size-12 items-center justify-center rounded-full border border-outline-variant bg-surface-container-lowest text-on-surface shadow-md hover:border-primary hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
    >
      <svg
        aria-hidden="true"
        width="22"
        height="22"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
      >
        <path d="M6 15l6-6 6 6" />
      </svg>
      <span className="sr-only">Volver arriba</span>
    </a>
  );
}
