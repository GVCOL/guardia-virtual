'use client';

import Link from 'next/link';
import { useEffect, useRef, useState } from 'react';

const links = [
  { href: '/productos/', label: 'Productos' },
  { href: '/servicios/', label: 'Servicios' },
  { href: '/proyectos/', label: 'Proyectos' },
  { href: '/nosotros/', label: 'Nosotros' },
  { href: '/contacto/', label: 'Contacto' },
];

const focusRing =
  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';

export function Header() {
  const [open, setOpen] = useState(false);
  const toggleRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    if (!open) return;
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setOpen(false);
        toggleRef.current?.focus();
      }
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [open]);

  return (
    <header className="header-scroll sticky top-0 z-40 border-b border-outline-variant bg-surface-container-lowest/95 backdrop-blur">
      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-margin md:px-margin-desktop">
        <Link href="/" className={`shrink-0 rounded-sm ${focusRing}`}>
          {/* biome-ignore lint/performance/noImgElement: static export, plain img */}
          <img
            src="/brand/logo-ojo-rojo-sin-eslogan.png"
            alt="Guardia Virtual, seguridad electrónica"
            width={140}
            height={41}
            className="h-10 w-auto"
          />
        </Link>

        <nav
          aria-label="Principal"
          className="hidden items-center gap-8 md:flex"
        >
          {links.map((link) => (
            <Link
              key={link.href}
              href={link.href}
              className={`rounded-sm text-label-md text-on-surface hover:text-primary ${focusRing}`}
            >
              {link.label}
            </Link>
          ))}
          <Link
            href="/cotizar/"
            className={`rounded-full bg-primary-container px-5 py-2 text-label-md text-on-primary hover:bg-primary ${focusRing}`}
          >
            Cotizar
          </Link>
        </nav>

        <button
          ref={toggleRef}
          type="button"
          aria-expanded={open}
          aria-controls="mobile-menu"
          aria-label={open ? 'Cerrar menú' : 'Abrir menú'}
          onClick={() => setOpen((value) => !value)}
          className={`inline-flex size-11 items-center justify-center rounded-md text-on-surface md:hidden ${focusRing}`}
        >
          <svg
            aria-hidden="true"
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
          >
            {open ? (
              <path d="M6 6l12 12M18 6L6 18" />
            ) : (
              <path d="M4 7h16M4 12h16M4 17h16" />
            )}
          </svg>
        </button>
      </div>

      <div
        aria-hidden="true"
        className="scroll-progress absolute inset-x-0 bottom-[-1px] h-0.5 bg-primary-container"
      />
      <div
        className={`grid transition-[grid-template-rows] duration-200 ease-out motion-reduce:transition-none md:hidden ${
          open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'
        }`}
      >
        <nav
          id="mobile-menu"
          aria-label="Principal móvil"
          inert={!open}
          className={`overflow-hidden bg-surface-container-lowest px-margin ${
            open ? 'border-t border-outline-variant pb-5 pt-2' : ''
          }`}
        >
          <ul className="flex flex-col">
            {links.map((link) => (
              <li key={link.href}>
                <Link
                  href={link.href}
                  onClick={() => setOpen(false)}
                  className={`block rounded-sm py-3 text-body-md text-on-surface ${focusRing}`}
                >
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
          <Link
            href="/cotizar/"
            onClick={() => setOpen(false)}
            className={`mt-3 block rounded-full bg-primary-container px-5 py-3 text-center text-label-md text-on-primary ${focusRing}`}
          >
            Cotizar
          </Link>
        </nav>
      </div>
    </header>
  );
}
