import type { Metadata } from 'next';
import { WhatsAppLink } from '../../components/contact/WhatsAppLink';
import { QuoterLoader } from '../../components/quoter/QuoterLoader';
import { Button } from '../../components/ui/Button';
import { Section } from '../../components/ui/Section';
import { QUOTER_ENABLED } from '../../lib/quoter-flag';
import { pageMetadata } from '../../lib/seo';
import { buildWhatsAppUrl, siteConfig } from '../../lib/site';

// With the quoter on, the real page is indexable. Otherwise the provisional
// page stays noindex.
export const metadata: Metadata = {
  ...pageMetadata({
    title: 'Cotizar',
    description:
      'Cotice su instalación de seguridad electrónica con Guardia Virtual. Instalación siempre incluida, cobertura en Antioquia.',
    path: '/cotizar/',
  }),
  ...(!QUOTER_ENABLED && { robots: { index: false, follow: true } }),
};

export default function QuotePage() {
  if (!QUOTER_ENABLED) return <ProvisionalQuote />;
  return (
    <Section>
      <QuoterLoader />
    </Section>
  );
}

function ProvisionalQuote() {
  const whatsappUrl = buildWhatsAppUrl('Hola, quiero cotizar');

  return (
    <div>
      <Section>
        <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          Cotizar
        </h1>
        <div className="mt-6 max-w-2xl rounded-lg border border-outline-variant bg-surface-container-low p-6 md:p-8">
          <p className="text-headline-sm text-on-surface">
            Estamos preparando el cotizador
          </p>
          <p className="mt-3 text-body-lg text-on-surface-variant">
            La instalación siempre está incluida en nuestras cotizaciones y
            atendemos únicamente en {siteConfig.coverage}.
          </p>
          <div className="mt-6">
            {whatsappUrl ? (
              <WhatsAppLink href={whatsappUrl}>
                Cotizar por WhatsApp
              </WhatsAppLink>
            ) : (
              <p className="text-body-md text-on-surface-variant">
                Pronto podrá cotizar aquí en pocos pasos.
              </p>
            )}
          </div>
        </div>
        <div className="mt-6">
          <Button href="/contacto/" variant="secondary">
            Ver contacto
          </Button>
        </div>
      </Section>
    </div>
  );
}
