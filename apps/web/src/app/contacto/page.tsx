import type { Metadata } from 'next';
import { WhatsAppLink } from '../../components/contact/WhatsAppLink';
import { PinIcon } from '../../components/home/Icons';
import { Button } from '../../components/ui/Button';
import { ComingSoonBanner } from '../../components/ui/ComingSoonBanner';
import { Section } from '../../components/ui/Section';
import { pageMetadata } from '../../lib/seo';
import { buildWhatsAppUrl, siteConfig } from '../../lib/site';

export const metadata: Metadata = pageMetadata({
  title: 'Contacto',
  description:
    'Cómo contactar a Guardia Virtual: canales directos con los dueños y cobertura en Antioquia. Las cotizaciones se piden en la página de cotización.',
  path: '/contacto/',
});

const card =
  'rounded-lg border border-outline-variant bg-surface-container-lowest p-6';

export default function ContactPage() {
  const whatsappUrl = buildWhatsAppUrl('Hola, quiero información');
  const email = siteConfig.email;
  const hasChannels = Boolean(whatsappUrl || email);

  return (
    <main>
      <Section className="pb-0 md:pb-0">
        <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          Contacto
        </h1>
        <p className="mt-3 max-w-2xl text-body-lg text-on-surface-variant">
          Hablamos directamente con los dueños. No tenemos formulario de
          contacto: para pedir una cotización use nuestra página de{' '}
          <a
            href="/cotizar/"
            className="text-primary underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          >
            cotización
          </a>
          .
        </p>
      </Section>
      <Section>
        {!hasChannels && (
          <div className="mb-8 max-w-2xl">
            <ComingSoonBanner
              title="Estamos habilitando nuestros canales de contacto"
              description="Mientras tanto, solicite su cotización en pocos pasos."
            />
            <div className="mt-4 text-center">
              <Button href="/cotizar/">Ir a cotizar</Button>
            </div>
          </div>
        )}
        <ul className="grid gap-6 md:grid-cols-3">
          {whatsappUrl && (
            <li className={card}>
              <h2 className="text-headline-sm text-on-surface">WhatsApp</h2>
              <p className="mt-2 mb-4 text-body-md text-on-surface-variant">
                Escríbanos y le respondemos directamente.
              </p>
              <WhatsAppLink href={whatsappUrl}>
                Escribir por WhatsApp
              </WhatsAppLink>
            </li>
          )}
          {email && (
            <li className={card}>
              <h2 className="text-headline-sm text-on-surface">Correo</h2>
              <p className="mt-2 mb-4 text-body-md text-on-surface-variant">
                También puede escribirnos por correo electrónico.
              </p>
              <a
                href={`mailto:${email}`}
                className="break-all text-body-md text-primary underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
              >
                {email}
              </a>
            </li>
          )}
          <li className={card}>
            <span className="mb-4 inline-flex size-12 items-center justify-center rounded-full bg-primary-fixed text-primary">
              <PinIcon />
            </span>
            <h2 className="text-headline-sm text-on-surface">Cobertura</h2>
            <p className="mt-2 text-body-md text-on-surface-variant">
              {siteConfig.coverage}
            </p>
          </li>
        </ul>
      </Section>
    </main>
  );
}
