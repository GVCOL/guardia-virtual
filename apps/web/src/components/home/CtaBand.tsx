import { buildWhatsAppUrl, WHATSAPP_GREETING } from '../../lib/site';
import { Button } from '../ui/Button';
import { Reveal } from '../ui/Reveal';

type Props = { title?: string; text?: string };

export function CtaBand({
  title = 'Cotice en menos de 2 minutos.',
  text = 'Instalación incluida y trato directo con los dueños.',
}: Props) {
  const whatsapp = buildWhatsAppUrl(WHATSAPP_GREETING);
  return (
    <section className="bg-primary-deep">
      <Reveal className="mx-auto max-w-3xl px-margin py-14 text-center md:px-margin-desktop md:py-24">
        <h2 className="text-headline-lg-mobile text-on-primary md:text-headline-lg">
          {title}
        </h2>
        <p className="mt-3 text-body-lg text-on-primary-container">{text}</p>
        <div className="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
          <Button
            href="/cotizar/?tipo=camaras"
            variant="light"
            className="px-8 focus-visible:outline-on-primary!"
          >
            Cotizar ahora
          </Button>
          {whatsapp && (
            <a
              href={whatsapp}
              target="_blank"
              rel="noopener noreferrer"
              className="rounded-sm text-label-md text-on-primary underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-on-primary"
            >
              Escríbanos por WhatsApp &rsaquo;
            </a>
          )}
        </div>
      </Reveal>
    </section>
  );
}
