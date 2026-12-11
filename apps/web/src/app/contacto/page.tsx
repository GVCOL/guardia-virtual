import type { Metadata } from 'next';
import type { ReactNode } from 'react';
import { WhatsAppLink } from '../../components/contact/WhatsAppLink';
import { Button } from '../../components/ui/Button';
import { ComingSoonBanner } from '../../components/ui/ComingSoonBanner';
import { Picture } from '../../components/ui/Picture';
import { Reveal } from '../../components/ui/Reveal';
import { pageMetadata } from '../../lib/seo';
import { buildWhatsAppUrl, siteConfig } from '../../lib/site';

export const metadata: Metadata = pageMetadata({
  title: 'Contacto',
  description:
    'Cómo contactar a Guardia Virtual: canales directos con los dueños y cobertura en Antioquia. Las cotizaciones se piden en la página de cotización.',
  path: '/contacto/',
});

type Channel = { title: string; text: string; action: ReactNode };

export default function ContactPage() {
  const whatsappUrl = buildWhatsAppUrl('Hola, quiero información');
  const email = siteConfig.email;
  const hasChannels = Boolean(whatsappUrl || email);

  const channels: Channel[] = [];
  if (whatsappUrl) {
    channels.push({
      title: 'WhatsApp',
      text: 'La forma más rápida. Le respondemos directamente.',
      action: <WhatsAppLink href={whatsappUrl}>Escribir ahora</WhatsAppLink>,
    });
  }
  if (email) {
    channels.push({
      title: 'Correo',
      text: 'Para consultas con más detalle.',
      action: (
        <a
          href={`mailto:${email}`}
          className="break-all text-label-md text-primary underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
          {email}
        </a>
      ),
    });
  }
  channels.push({
    title: 'Cobertura',
    text: 'Instalamos en todo el departamento.',
    action: (
      <p className="text-headline-sm text-on-surface">{siteConfig.coverage}</p>
    ),
  });

  return (
    <div>
      <section className="mx-auto max-w-3xl px-margin pt-16 pb-12 text-center md:px-margin-desktop md:pt-24 md:pb-16">
        <h1 className="text-display-hero-mobile text-on-surface md:text-display-hero">
          ¿En qué le ayudamos?
        </h1>
        <p className="mt-4 text-body-lg text-on-surface-variant">
          Le responden los dueños. No tenemos formulario de contacto: para pedir
          precio use la{' '}
          <a
            href="/cotizar/"
            className="text-primary underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          >
            cotización
          </a>
          .
        </p>
      </section>

      <section className="bg-surface-container-low py-16 md:py-24">
        {!hasChannels && (
          <div className="mx-auto mb-12 max-w-2xl px-margin md:px-margin-desktop">
            <ComingSoonBanner
              title="Estamos habilitando nuestros canales de contacto"
              description="Mientras tanto, solicite su cotización en pocos pasos."
            />
            <div className="mt-4 text-center">
              <Button href="/cotizar/">Ir a cotizar</Button>
            </div>
          </div>
        )}
        <ul
          className={`mx-auto grid max-w-5xl gap-14 px-margin text-center md:px-margin-desktop ${
            channels.length === 3
              ? 'md:grid-cols-3'
              : channels.length === 2
                ? 'md:mx-auto md:max-w-3xl md:grid-cols-2'
                : 'max-w-md'
          }`}
        >
          {channels.map((c, i) => (
            <li key={c.title} className="flex flex-col items-center">
              <Reveal delay={i * 0.08} className="flex flex-col items-center">
                <span
                  aria-hidden="true"
                  className="text-headline-lg text-outline-variant"
                >
                  {i + 1}
                </span>
                <h2 className="mt-2 text-headline-md text-on-surface">
                  {c.title}
                </h2>
                <p className="mt-2 mb-5 max-w-xs text-body-md text-on-surface-variant">
                  {c.text}
                </p>
                {c.action}
              </Reveal>
            </li>
          ))}
        </ul>
      </section>

      <section className="mx-auto max-w-6xl px-margin py-16 md:px-margin-desktop md:py-24">
        <div className="overflow-hidden rounded-2xl [&_img]:aspect-[21/9] [&_img]:w-full [&_img]:object-cover">
          <Picture
            name="placeholder/nosotros-equipo"
            decorative
            sizes="(min-width: 1152px) 1088px, 100vw"
          />
        </div>
      </section>
    </div>
  );
}
