import { Reveal } from '../ui/Reveal';
import { Section } from '../ui/Section';
import { PinIcon, TagIcon, UsersIcon, WrenchIcon } from './Icons';

const points = [
  {
    icon: <UsersIcon />,
    title: 'Sin terceros',
    text: 'Trato directo con los dueños, de la cotización a la instalación.',
  },
  {
    icon: <WrenchIcon />,
    title: 'Instalación propia',
    text: 'Instalamos nosotros mismos. La instalación va incluida.',
  },
  {
    icon: <TagIcon />,
    title: 'Precios más bajos',
    text: 'Sin intermediarios, precios más bajos.',
  },
  {
    icon: <PinIcon />,
    title: 'Cobertura en Antioquia',
    text: 'Atendemos en Antioquia.',
  },
];

export function TrustPoints() {
  return (
    <Section title="Por qué elegirnos" className="pb-8 md:pb-12">
      <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {points.map((p, i) => (
          <li key={p.title}>
            <Reveal delay={i * 0.08} className="h-full">
              <div className="h-full rounded-lg border border-outline-variant bg-surface-container-lowest p-6 transition duration-300 hover:-translate-y-1 hover:shadow-md motion-reduce:transform-none">
                <span className="mb-4 inline-flex size-11 items-center justify-center rounded-full bg-primary-fixed text-primary">
                  {p.icon}
                </span>
                <h3 className="text-headline-sm text-on-surface">{p.title}</h3>
                <p className="mt-2 text-body-md text-on-surface-variant">
                  {p.text}
                </p>
              </div>
            </Reveal>
          </li>
        ))}
      </ul>
    </Section>
  );
}
