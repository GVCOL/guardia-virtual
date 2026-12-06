import { Button } from '../ui/Button';
import { Picture } from '../ui/Picture';

function EyeRings() {
  return (
    <div
      className="hero-parallax relative mx-auto flex aspect-square w-full max-w-md items-center justify-center"
      aria-hidden="true"
    >
      {/* biome-ignore lint/a11y/noSvgWithoutTitle: decorative, parent is aria-hidden */}
      <svg viewBox="0 0 400 400" className="absolute inset-0 h-full w-full">
        <circle
          cx="200"
          cy="200"
          r="190"
          className="hero-ring fill-none stroke-outline-variant"
          strokeWidth="1"
        />
        <circle
          cx="200"
          cy="200"
          r="140"
          className="hero-ring hero-ring-2 fill-none stroke-primary-container"
          strokeWidth="1"
        />
        <circle
          cx="200"
          cy="200"
          r="95"
          className="fill-primary-fixed/50 stroke-outline-variant"
          strokeWidth="1"
        />
        <line
          x1="20"
          x2="380"
          y1="200"
          y2="200"
          className="hero-scan stroke-primary-container"
          strokeWidth="1.5"
        />
      </svg>
      <div className="relative rounded-xl bg-surface-container-lowest p-4 shadow-lg ring-1 ring-outline-variant">
        <div className="w-44 md:w-52 [&_img]:h-auto [&_img]:w-full">
          <Picture name="brand/logo-hero" decorative priority sizes="208px" />
        </div>
      </div>
    </div>
  );
}

export function Hero() {
  return (
    <section className="relative overflow-hidden bg-surface-container-low">
      <div className="mx-auto grid max-w-6xl items-center gap-10 px-margin py-14 md:grid-cols-2 md:gap-12 md:px-margin-desktop md:py-24">
        <div>
          <p className="enter-up mb-4 text-label-sm uppercase text-primary">
            Seguridad electrónica en Antioquia
          </p>
          <h1 className="enter-slide text-display-hero-mobile text-on-surface md:text-display-hero">
            Instalado por sus dueños, sin intermediarios.
          </h1>
          <p
            className="enter-up mt-5 max-w-xl text-body-lg text-on-surface-variant"
            style={{ '--enter-delay': '0.15s' } as React.CSSProperties}
          >
            Cámaras de seguridad e internet satelital con instalación incluida.
            Usted habla directo con quienes lo instalan.
          </p>
          <div
            className="enter-up mt-8 flex flex-col gap-3 sm:flex-row"
            style={{ '--enter-delay': '0.3s' } as React.CSSProperties}
          >
            <Button href="/cotizar/?tipo=camaras">Cotizar ahora</Button>
            <Button href="/productos/" variant="secondary">
              Ver productos
            </Button>
          </div>
        </div>
        <EyeRings />
      </div>
      <div
        aria-hidden="true"
        className="scroll-cue pointer-events-none absolute bottom-5 left-1/2 hidden -translate-x-1/2 text-outline md:block"
      >
        {/* biome-ignore lint/a11y/noSvgWithoutTitle: decorative, parent is aria-hidden */}
        <svg
          width="28"
          height="28"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.8"
          strokeLinecap="round"
          strokeLinejoin="round"
        >
          <path d="M6 9l6 6 6-6" />
        </svg>
      </div>
    </section>
  );
}
