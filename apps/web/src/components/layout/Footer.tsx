import Link from 'next/link';
import { POLICY_PATH } from '../../lib/policy';
import { QUOTER_ENABLED } from '../../lib/quoter-flag';
import { siteConfig, whatsAppUrl } from '../../lib/site';

const links = [
  { href: '/productos/', label: 'Productos' },
  { href: '/servicios/', label: 'Servicios' },
  { href: '/proyectos/', label: 'Proyectos' },
  { href: '/nosotros/', label: 'Nosotros' },
  { href: '/contacto/', label: 'Contacto' },
];

const linkClass =
  'rounded-sm hover:text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';

export function Footer() {
  const whatsapp = whatsAppUrl(
    siteConfig.whatsappNumber,
    'Hola, quiero información',
  );
  return (
    <footer className="border-t border-outline-variant bg-surface-container-low">
      <div className="mx-auto grid max-w-6xl gap-8 px-margin py-10 text-body-sm text-on-surface-variant md:grid-cols-3 md:px-margin-desktop">
        <div>
          <p className="text-headline-sm text-on-surface">{siteConfig.name}</p>
          <p className="mt-2">
            Seguridad electrónica con instalación incluida.
          </p>
          <p className="mt-2">Cobertura: {siteConfig.coverage}</p>
        </div>
        <nav aria-label="Pie de página">
          <ul className="flex flex-col gap-2">
            {links.map((link) => (
              <li key={link.href}>
                <Link href={link.href} className={linkClass}>
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
        </nav>
        <div className="flex flex-col gap-2">
          {whatsapp && (
            <a href={whatsapp} className={linkClass}>
              WhatsApp
            </a>
          )}
          {siteConfig.email && (
            <a href={`mailto:${siteConfig.email}`} className={linkClass}>
              {siteConfig.email}
            </a>
          )}
          {QUOTER_ENABLED && (
            <Link href={POLICY_PATH} className={linkClass}>
              Política de datos
            </Link>
          )}
          <p className="mt-4 text-caption">
            © {new Date().getFullYear()} {siteConfig.name}
          </p>
        </div>
      </div>
    </footer>
  );
}
