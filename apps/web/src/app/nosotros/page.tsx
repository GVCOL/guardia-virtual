import type { Metadata } from 'next';
import { CtaBand } from '../../components/home/CtaBand';
import { PinIcon, UsersIcon, WrenchIcon } from '../../components/home/Icons';
import { Section } from '../../components/ui/Section';
import { pageMetadata } from '../../lib/seo';

export const metadata: Metadata = pageMetadata({
  title: 'Nosotros',
  description:
    'Guardia Virtual: venta, instalación y soporte hechos directamente por sus dueños, con cobertura en Antioquia.',
  path: '/nosotros/',
});

const points = [
  {
    icon: <UsersIcon />,
    title: 'Hecho por los dueños',
    text: 'La venta, la instalación y el soporte los hacemos nosotros mismos, sin intermediarios.',
  },
  {
    icon: <WrenchIcon />,
    title: 'Instalación incluida',
    text: 'Toda cotización incluye la instalación de los equipos.',
  },
  {
    icon: <PinIcon />,
    title: 'Solo Antioquia',
    text: 'Nuestra cobertura es únicamente el departamento de Antioquia.',
  },
];

export default function AboutPage() {
  return (
    <div>
      <Section className="pb-0 md:pb-0">
        <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          Nosotros
        </h1>
        <p className="mt-3 max-w-2xl text-body-lg text-on-surface-variant">
          Guardia Virtual es un negocio de seguridad electrónica atendido
          directamente por sus dueños: todo lo hacemos nosotros mismos, desde la
          venta hasta la instalación y el soporte, en Antioquia.
        </p>
        <p className="mt-4 max-w-2xl text-body-md text-on-surface-variant">
          Trabajamos con cámaras de buena calidad a precios más bajos de lo
          común. Usted conversa directamente con quienes cotizan, compran e
          instalan, y la instalación va incluida en cada cotización.
        </p>
        {/* Launch gate: the production check greps for "{{". Remove this
            element when the owners' real story and photo are loaded. */}
        <p hidden data-pending="nosotros">
          {'{{pendiente}}'} Historia y foto de los dueños.
        </p>
      </Section>
      <Section>
        <ul className="grid gap-6 md:grid-cols-3">
          {points.map((p) => (
            <li
              key={p.title}
              className="rounded-lg border border-outline-variant bg-surface-container-lowest p-6"
            >
              <span className="mb-4 inline-flex size-12 items-center justify-center rounded-full bg-primary-fixed text-primary">
                {p.icon}
              </span>
              <h2 className="text-headline-sm text-on-surface">{p.title}</h2>
              <p className="mt-2 text-body-md text-on-surface-variant">
                {p.text}
              </p>
            </li>
          ))}
        </ul>
      </Section>
      <CtaBand />
    </div>
  );
}
