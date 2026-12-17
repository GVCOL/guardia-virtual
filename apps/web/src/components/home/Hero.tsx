import { Button } from '../ui/Button';
import { Picture } from '../ui/Picture';

export function Hero() {
  return (
    <section className="relative overflow-hidden">
      <div className="mx-auto max-w-6xl px-margin pt-16 pb-14 text-center md:px-margin-desktop md:pt-24 md:pb-20">
        <h1 className="enter-slide mx-auto max-w-3xl text-display-hero-mobile text-on-surface md:text-display-hero">
          Vea lo que importa, desde donde esté.
        </h1>
        <p
          className="enter-up mx-auto mt-5 max-w-xl text-body-lg text-on-surface-variant"
          style={{ '--enter-delay': '0.15s' } as React.CSSProperties}
        >
          Cámaras de seguridad y videocitofonía en Antioquia, instaladas por sus
          dueños.
        </p>
        <div
          className="enter-up mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row"
          style={{ '--enter-delay': '0.3s' } as React.CSSProperties}
        >
          <Button href="/cotizar/?tipo=camaras">Cotizar ahora</Button>
          <a
            href="/proyectos/"
            className="text-label-md text-on-surface hover:text-primary"
          >
            Ver proyectos &rsaquo;
          </a>
        </div>
        <div
          className="enter-up mt-12 overflow-hidden rounded-2xl [&_img]:aspect-[16/9] [&_img]:w-full [&_img]:object-cover"
          style={{ '--enter-delay': '0.45s' } as React.CSSProperties}
        >
          <Picture
            name="empresa/camaras-fachada"
            alt="Cámaras de seguridad Guardia Virtual instaladas en una obra"
            priority
            sizes="(min-width: 1152px) 1088px, 100vw"
          />
        </div>
      </div>
    </section>
  );
}
