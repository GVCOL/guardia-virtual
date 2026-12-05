import Link from 'next/link';
import { Reveal } from '../ui/Reveal';
export function CtaBand() {
  return (
    <section className="bg-primary-container text-on-primary">
      <div className="mx-auto max-w-6xl px-margin py-16 md:px-margin-desktop md:py-20">
        <Reveal className="flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
          <div>
            <h2 className="text-headline-lg-mobile md:text-headline-lg">
              Cotice su instalación hoy
            </h2>
            <p className="mt-2 max-w-xl text-body-lg text-on-primary-container">
              Pocos pasos, instalación incluida y trato directo con los dueños.
            </p>
          </div>
          <Link
            href="/cotizar/"
            className="inline-flex shrink-0 items-center justify-center rounded-full bg-surface-container-lowest px-8 py-3 text-label-md text-primary hover:bg-primary-fixed focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-on-primary"
          >
            Cotizar
          </Link>
        </Reveal>
      </div>
    </section>
  );
}
