import { Button } from '../ui/Button';

function EyeRings() {
  return (
    <div
      className="relative mx-auto flex aspect-square w-full max-w-md items-center justify-center"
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
        {/* biome-ignore lint/performance/noImgElement: static export, plain img */}
        <img
          src="/brand/logo-ojo-rojo-con-eslogan.jpg"
          alt=""
          width={1600}
          height={1366}
          className="h-auto w-44 md:w-52"
          fetchPriority="high"
        />
      </div>
    </div>
  );
}

export function Hero() {
  return (
    <section className="relative overflow-hidden bg-surface-container-low">
      <div className="mx-auto grid max-w-6xl items-center gap-10 px-margin py-14 md:grid-cols-2 md:gap-12 md:px-margin-desktop md:py-24">
        <div>
          <p className="mb-4 text-label-sm uppercase text-primary">
            Seguridad electrónica en Antioquia
          </p>
          <h1 className="text-display-hero-mobile text-on-surface md:text-display-hero">
            Instalado por sus dueños, sin intermediarios.
          </h1>
          <p className="mt-5 max-w-xl text-body-lg text-on-surface-variant">
            Cámaras de seguridad e internet satelital con instalación incluida.
            Usted habla directo con quienes lo instalan.
          </p>
          <div className="mt-8 flex flex-col gap-3 sm:flex-row">
            <Button href="/cotizar/?tipo=camaras">Cotizar ahora</Button>
            <Button href="/productos/" variant="secondary">
              Ver productos
            </Button>
          </div>
        </div>
        <EyeRings />
      </div>
    </section>
  );
}
