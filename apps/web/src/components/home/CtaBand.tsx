import { buildWhatsAppUrl } from '../../lib/site';
import { Button } from '../ui/Button';
import { Reveal } from '../ui/Reveal';

type Props = { title?: string; text?: string };

export function CtaBand({
  title = 'Cotice en menos de 2 minutos.',
  text = 'Instalación incluida y trato directo con los dueños.',
}: Props) {
  const whatsapp = buildWhatsAppUrl('Hola, quiero información');
  return (
    <section className="bg-surface-container-low">
      <Reveal className="mx-auto max-w-3xl px-margin py-16 text-center md:px-margin-desktop md:py-24">
        <h2 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          {title}
        </h2>
        <p className="mt-3 text-body-lg text-on-surface-variant">{text}</p>
        <div className="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
          <Button href="/cotizar/?tipo=camaras" className="px-8">
            Cotizar ahora
          </Button>
          {whatsapp && (
            <a
              href={whatsapp}
              target="_blank"
              rel="noopener noreferrer"
              className="text-label-md text-on-surface hover:text-primary"
            >
              Escríbanos por WhatsApp &rsaquo;
            </a>
          )}
        </div>
      </Reveal>
    </section>
  );
}
