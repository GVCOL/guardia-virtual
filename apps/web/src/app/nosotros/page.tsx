import type { Metadata } from 'next';
import { CtaBand } from '../../components/home/CtaBand';
import { ShieldIcon, UsersIcon, WrenchIcon } from '../../components/home/Icons';
import { Picture } from '../../components/ui/Picture';
import { Reveal } from '../../components/ui/Reveal';
import { pageMetadata } from '../../lib/seo';

export const metadata: Metadata = pageMetadata({
  title: 'Nosotros',
  description:
    'Guardia Virtual: seguridad electrónica y tecnología desde 2020. Venta, instalación y soporte hechos por sus dueños en Antioquia.',
  path: '/nosotros/',
});

const values = [
  {
    icon: UsersIcon,
    title: 'Cerca de usted',
    text: 'Le atienden las mismas personas que instalan.',
  },
  {
    icon: WrenchIcon,
    title: 'Hecho bien desde el principio',
    text: 'Cableado limpio y configuración cuidadosa.',
  },
  {
    icon: ShieldIcon,
    title: 'Le respondemos',
    text: 'Garantía de un año y soporte directo.',
  },
];

// The nine subregions of Antioquia: together they are the 125 municipios we cover.
const subregions = [
  'Valle de Aburrá',
  'Oriente',
  'Suroeste',
  'Occidente',
  'Norte',
  'Nordeste',
  'Bajo Cauca',
  'Magdalena Medio',
  'Urabá',
];

export default function AboutPage() {
  return (
    <div>
      <section className="mx-auto max-w-6xl px-margin pt-16 text-center md:px-margin-desktop md:pt-24">
        <h1 className="text-display-hero-mobile text-on-surface md:text-display-hero">
          Una empresa antioqueña.
        </h1>
        <p className="mx-auto mt-4 max-w-xl text-body-lg text-on-surface-variant">
          Cuidamos casas, negocios y conjuntos como si fueran nuestros.
        </p>
        <div className="mx-auto mt-12 grid max-w-4xl grid-cols-3 gap-2 md:gap-4">
          {[
            [
              'empresa/duenos-gabinete-1',
              'Los dueños de Guardia Virtual revisando un gabinete de equipos',
            ],
            [
              'empresa/duenos-gabinete-2',
              'Los dueños de Guardia Virtual durante una instalación',
            ],
            [
              'empresa/duenos-gabinete-3',
              'Los dueños de Guardia Virtual cerrando un gabinete terminado',
            ],
          ].map(([name, alt], i) => (
            <div
              key={name}
              className="overflow-hidden rounded-2xl [&_img]:aspect-[3/4] [&_img]:w-full [&_img]:object-cover"
            >
              <Picture
                name={name}
                alt={alt}
                priority={i === 0}
                sizes="(min-width: 896px) 290px, 33vw"
              />
            </div>
          ))}
        </div>
      </section>

      <section className="mx-auto max-w-6xl px-margin py-16 md:px-margin-desktop md:py-24">
        <div className="grid gap-6 border-t border-outline-variant pt-12 md:grid-cols-3 md:gap-16">
          <h2 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
            Nuestra historia
          </h2>
          <div className="space-y-4 text-body-lg text-on-surface-variant md:col-span-2">
            <p>
              Guardia Virtual nació en 2020 en Antioquia con una idea simple:
              que cuidar un espacio no debería ser complicado ni dejarlo a
              medias.
            </p>
            <p>
              Somos los dueños y nos encargamos de todo: la cotización, la
              visita, la instalación y el soporte. Por eso quien lo atiende hoy
              es quien responde por el trabajo mañana.
            </p>
            <p>
              Hemos instalado cámaras y videocitofonía en edificios,
              condominios, clubes y casas, y llevamos internet satelital donde
              otras redes no llegan.
            </p>
          </div>
        </div>
      </section>

      <section className="bg-surface-container-low py-14 md:py-20">
        <ul className="mx-auto grid max-w-6xl gap-6 px-margin md:grid-cols-3 md:gap-8 md:px-margin-desktop">
          {values.map((v, i) => (
            <li key={v.title}>
              <Reveal
                delay={i * 0.08}
                className="h-full rounded-2xl border border-outline-variant bg-surface-container-lowest p-6"
              >
                <span className="inline-flex size-12 items-center justify-center rounded-xl bg-primary-fixed text-primary">
                  <v.icon />
                </span>
                <h2 className="mt-4 text-headline-sm text-on-surface">
                  {v.title}
                </h2>
                <p className="mt-1 text-body-md text-on-surface-variant">
                  {v.text}
                </p>
              </Reveal>
            </li>
          ))}
        </ul>
      </section>

      <section className="mx-auto max-w-6xl px-margin py-16 md:px-margin-desktop md:py-24">
        <div className="grid gap-6 md:grid-cols-3 md:gap-16">
          <h2 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
            Dónde estamos
          </h2>
          <div className="md:col-span-2">
            <p className="text-body-lg text-on-surface-variant">
              Desde Medellín atendemos todo Antioquia.
            </p>
            <ul
              aria-label="Subregiones de Antioquia"
              className="mt-6 flex flex-wrap gap-3"
            >
              {subregions.map((r) => (
                <li
                  key={r}
                  className="rounded-full border border-outline-variant bg-surface-container-lowest px-4 py-2 text-label-md text-on-surface"
                >
                  {r}
                </li>
              ))}
            </ul>
          </div>
        </div>
      </section>

      <CtaBand
        title="Hablemos de su proyecto."
        text="Cuéntenos qué quiere proteger."
      />
    </div>
  );
}
