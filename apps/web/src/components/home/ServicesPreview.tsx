import Link from 'next/link';
import { Reveal } from '../ui/Reveal';
import { Section } from '../ui/Section';
import { ArrowIcon, CameraIcon, SatelliteIcon } from './Icons';

// Static copy on purpose: sample service content is draft.
const services = [
  {
    icon: <CameraIcon />,
    title: 'Cámaras de seguridad',
    text: 'Venta e instalación de cámaras para casas, negocios y fincas.',
    tag: 'Disponible',
  },
  {
    icon: <SatelliteIcon />,
    title: 'Internet satelital',
    text: 'Instalación de internet satelital donde otros operadores no llegan.',
    tag: 'Cotización próximamente',
  },
];

export function ServicesPreview() {
  return (
    <Section id="servicios" title="Nuestros servicios">
      <div className="grid gap-6 md:grid-cols-2">
        {services.map((s, i) => (
          <Reveal key={s.title} delay={i * 0.1}>
            <article className="h-full rounded-lg border border-outline-variant bg-surface-container-lowest p-6 md:p-8">
              <div className="mb-5 flex items-center justify-between">
                <span className="inline-flex size-12 items-center justify-center rounded-full bg-primary-fixed text-primary">
                  {s.icon}
                </span>
                <span className="rounded-full bg-surface-container px-3 py-1 text-label-sm text-on-surface-variant">
                  {s.tag}
                </span>
              </div>
              <h3 className="text-headline-md text-on-surface">{s.title}</h3>
              <p className="mt-2 text-body-md text-on-surface-variant">
                {s.text}
              </p>
            </article>
          </Reveal>
        ))}
      </div>
      <Link
        href="/servicios/"
        className="mt-8 inline-flex items-center gap-2 rounded-sm text-label-md text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
      >
        Ver servicios <ArrowIcon />
      </Link>
    </Section>
  );
}
