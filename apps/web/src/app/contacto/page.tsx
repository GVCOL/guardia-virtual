import type { Metadata } from 'next';
import type { ReactNode } from 'react';
import { WhatsAppLink } from '../../components/contact/WhatsAppLink';
import { ChatIcon, MailIcon, PinIcon } from '../../components/home/Icons';
import { Button } from '../../components/ui/Button';
import { ComingSoonBanner } from '../../components/ui/ComingSoonBanner';
import { Picture } from '../../components/ui/Picture';
import { Reveal } from '../../components/ui/Reveal';
import { pageMetadata } from '../../lib/seo';
import {
  buildWhatsAppUrl,
  siteConfig,
  WHATSAPP_GREETING,
} from '../../lib/site';

export const metadata: Metadata = pageMetadata({
  title: 'Contacto',
  description:
    'Cómo contactar a Guardia Virtual: canales directos con los dueños y cobertura en Antioquia. Las cotizaciones se piden en la página de cotización.',
  path: '/contacto/',
});

type Channel = {
  title: string;
  text: string;
  icon: () => ReactNode;
  action: ReactNode;
};

export default function ContactPage() {
  const whatsappUrl = buildWhatsAppUrl(WHATSAPP_GREETING);
  const email = siteConfig.email;
  const hasChannels = Boolean(whatsappUrl || email);

  const channels: Channel[] = [];
  if (whatsappUrl) {
    channels.push({
      title: 'WhatsApp',
      icon: ChatIcon,
      text: 'La forma más rápida. Le respondemos directamente.',
      action: <WhatsAppLink href={whatsappUrl}>Escribir ahora</WhatsAppLink>,
    });
  }
  if (email) {
    channels.push({
      title: 'Correo',
      icon: MailIcon,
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
    icon: PinIcon,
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
          className={`mx-auto grid max-w-5xl gap-6 px-margin text-center md:gap-8 md:px-margin-desktop ${
            channels.length === 3
              ? 'md:grid-cols-3'
              : channels.length === 2
                ? 'md:mx-auto md:max-w-3xl md:grid-cols-2'
                : 'max-w-md'
          }`}
        >
          {channels.map((c, i) => (
            <li key={c.title}>
              <Reveal
                delay={i * 0.08}
                className="flex h-full flex-col items-center rounded-2xl border border-outline-variant bg-surface-container-lowest p-8"
              >
                <span className="inline-flex size-14 items-center justify-center rounded-2xl bg-primary-fixed text-primary">
                  <c.icon />
                </span>
                <h2 className="mt-5 text-headline-md text-on-surface">
                  {c.title}
                </h2>
                <p className="mb-6 mt-2 max-w-xs text-body-md text-on-surface-variant">
                  {c.text}
                </p>
                <div className="mt-auto">{c.action}</div>
              </Reveal>
            </li>
          ))}
        </ul>
      </section>

      <section className="mx-auto max-w-6xl px-margin py-16 md:px-margin-desktop md:py-24">
        <div className="mx-auto grid max-w-2xl grid-cols-2 gap-4">
          {['empresa/duenos-gabinete-4', 'empresa/tecnicos-gabinete'].map(
            (name) => (
              <div
                key={name}
                className="overflow-hidden rounded-2xl [&_img]:aspect-[3/4] [&_img]:w-full [&_img]:object-cover"
              >
                <Picture
                  name={name}
                  decorative
                  sizes="(min-width: 672px) 320px, 50vw"
                />
              </div>
            ),
          )}
        </div>
      </section>
    </div>
  );
}
