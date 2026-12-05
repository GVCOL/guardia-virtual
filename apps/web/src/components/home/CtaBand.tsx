import { Button } from '../ui/Button';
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
          <Button
            href="/cotizar/?tipo=camaras"
            variant="light"
            className="shrink-0 px-8"
          >
            Cotizar
          </Button>
        </Reveal>
      </div>
    </section>
  );
}
