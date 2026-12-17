import type { Metadata } from 'next';
import Link from 'next/link';
import { CtaBand } from '../../components/home/CtaBand';
import { ServiceSteps } from '../../components/services/ServiceSteps';
import { Picture } from '../../components/ui/Picture';
import { Reveal } from '../../components/ui/Reveal';
import { Section } from '../../components/ui/Section';
import { getServices } from '../../content/load';
import { pageMetadata } from '../../lib/seo';

export const metadata: Metadata = pageMetadata({
  title: 'Servicios de seguridad e internet satelital',
  description:
    'Venta e instalación de cámaras de seguridad, videocitofonía e internet satelital en Antioquia.',
  path: '/servicios/',
});

const offer = [
  {
    title: 'Cámaras de seguridad',
    text: 'Su sistema completo de videovigilancia, listo para usar.',
    image: 'empresa/camaras-poste',
    alt: 'Dos cámaras de seguridad instaladas por Guardia Virtual en un poste',
    includes: [
      'Cámaras, grabador y disco duro',
      'Cableado ordenado y protegido',
      'Respaldo de energía y configuración',
    ],
    cta: true,
  },
  {
    title: 'Videocitofonía y control de acceso',
    text: 'Para edificios y conjuntos: quién entra, cuándo y cómo.',
    image: 'empresa/puesto-vigilancia',
    alt: 'Gabinete de equipos en un puesto de vigilancia',
    includes: [
      'Pantalla en cada apartamento',
      'Apertura con tarjeta o desde la aplicación',
      'Aplicación instalada a cada propietario',
    ],
    cta: true,
  },
  {
    title: 'Internet satelital',
    text: 'Conexión donde el internet tradicional no llega.',
    image: 'empresa/starlink',
    alt: 'Antena Starlink instalada en un techo',
    includes: ['Instalación en Antioquia', 'Planes y precios próximamente'],
    cta: false,
  },
];

const steps = [
  { title: 'Cotización', text: 'En línea o por WhatsApp, sin compromiso.' },
  { title: 'Visita', text: 'Revisamos el espacio y acordamos fecha.' },
  { title: 'Instalación', text: 'Montaje limpio y configuración completa.' },
  { title: 'Soporte', text: 'Garantía de un año y respuesta directa.' },
];

export default function ServicesPage() {
  const services = getServices();
  return (
    <div>
      <section className="mx-auto max-w-3xl px-margin pt-16 pb-12 text-center md:px-margin-desktop md:pt-24 md:pb-16">
        <h1 className="text-display-hero-mobile text-on-surface md:text-display-hero">
          Instalamos y respondemos.
        </h1>
        <p className="mt-4 text-body-lg text-on-surface-variant">
          Un solo equipo, desde la visita hasta el soporte.
        </p>
      </section>

      {services.length === 0
        ? offer.map((s, i) => (
            <section
              key={s.title}
              className={`py-14 md:py-20 ${i % 2 === 1 ? 'bg-surface-container-low' : ''}`}
            >
              <div className="mx-auto grid max-w-6xl items-center gap-8 px-margin md:grid-cols-2 md:gap-16 md:px-margin-desktop">
                <Reveal
                  variant={i % 2 === 1 ? 'right' : 'left'}
                  className={`overflow-hidden rounded-xl [&_img]:aspect-[4/3] [&_img]:w-full [&_img]:object-cover ${i % 2 === 1 ? 'md:order-2' : ''}`}
                >
                  <Picture
                    name={s.image}
                    alt={s.alt}
                    sizes="(min-width: 768px) 520px, 100vw"
                  />
                </Reveal>
                <div>
                  <h2 className="text-headline-md text-on-surface">
                    {s.title}
                  </h2>
                  <p className="mt-2 text-body-md text-on-surface-variant">
                    {s.text}
                  </p>
                  <p className="mt-6 text-label-md text-on-surface">
                    Qué incluye
                  </p>
                  <ul className="mt-2 space-y-1">
                    {s.includes.map((line) => (
                      <li
                        key={line}
                        className="text-body-md text-on-surface-variant"
                      >
                        &mdash; {line}
                      </li>
                    ))}
                  </ul>
                  {s.cta ? (
                    <Link
                      href="/cotizar/?tipo=camaras"
                      className="mt-6 inline-block text-label-md text-primary hover:underline"
                    >
                      Cotizar este servicio &rsaquo;
                    </Link>
                  ) : (
                    <p className="mt-6 text-label-md text-on-surface-variant">
                      Próximamente
                    </p>
                  )}
                </div>
              </div>
            </section>
          ))
        : services.map((s) => (
            <Section key={s.slug} className="pb-0 md:pb-0">
              <article className="grid gap-8 md:grid-cols-2 md:items-start md:gap-16">
                <div>
                  <h2 className="text-headline-md text-on-surface">{s.name}</h2>
                  <p className="mt-2 text-body-md text-on-surface-variant">
                    {s.summary}
                  </p>
                  {s.steps.length > 0 && (
                    <div className="mt-8">
                      <ServiceSteps
                        steps={s.steps}
                        label={`Pasos de ${s.name}`}
                      />
                    </div>
                  )}
                </div>
                {s.image && (
                  <div className="overflow-hidden rounded-xl [&_img]:h-full [&_img]:w-full [&_img]:object-cover">
                    <Picture
                      name={s.image}
                      alt={s.name}
                      sizes="(min-width: 768px) 480px, 100vw"
                    />
                  </div>
                )}
              </article>
            </Section>
          ))}

      <section className="py-16 md:py-24">
        <div className="mx-auto max-w-6xl px-margin md:px-margin-desktop">
          <h2 className="mb-12 text-center text-headline-lg-mobile text-on-surface md:text-headline-lg">
            Cómo trabajamos
          </h2>
          <ol
            aria-label="Pasos del servicio"
            className="grid gap-10 sm:grid-cols-2 lg:grid-cols-4"
          >
            {steps.map((st, i) => (
              <li key={st.title} data-step className="relative">
                {i < steps.length - 1 && (
                  <span
                    aria-hidden="true"
                    className="absolute -right-8 left-14 top-5 hidden h-0.5 bg-outline-variant lg:block"
                  />
                )}
                <Reveal delay={i * 0.08}>
                  <span
                    aria-hidden="true"
                    className="inline-flex size-10 items-center justify-center rounded-full bg-primary-container text-label-md text-on-primary"
                  >
                    {i + 1}
                  </span>
                  <h3 className="mt-4 text-headline-sm text-on-surface">
                    {st.title}
                  </h3>
                  <p className="mt-1 text-body-md text-on-surface-variant">
                    {st.text}
                  </p>
                </Reveal>
              </li>
            ))}
          </ol>
        </div>
      </section>
      <CtaBand
        title="¿No sabe qué necesita?"
        text="Le ayudamos a elegir los equipos justos para su espacio."
      />
    </div>
  );
}
