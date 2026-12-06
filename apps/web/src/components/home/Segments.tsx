import Link from 'next/link';
import { Reveal } from '../ui/Reveal';
import { Section } from '../ui/Section';
import { BuildingIcon, HomeIcon, StoreIcon } from './Icons';

// Each card opens the quoter at the zones step with the property already chosen.
const segments = [
  {
    icon: <HomeIcon />,
    title: 'Hogar',
    text: 'Casas y fincas: entrada, patio y parqueadero bajo vigilancia.',
    href: '/cotizar/?tipo=camaras&inmueble=casa',
  },
  {
    icon: <StoreIcon />,
    title: 'Negocios',
    text: 'Locales y bodegas: caja, pasillos y bodega bajo control.',
    href: '/cotizar/?tipo=camaras&inmueble=local',
  },
  {
    icon: <BuildingIcon />,
    title: 'Edificios y conjuntos',
    text: 'Accesos, parqueaderos y pasillos de edificios y conjuntos residenciales.',
    href: '/cotizar/?tipo=camaras&inmueble=edificio',
  },
];

export function Segments() {
  return (
    <Section
      id="soluciones"
      title="Una solución para cada espacio"
      className="pb-8 md:pb-12"
    >
      <ul className="grid gap-4 md:grid-cols-3">
        {segments.map((s, i) => (
          <li key={s.title}>
            <Reveal delay={i * 0.08} variant="zoom" className="h-full">
              <Link
                href={s.href}
                className="group flex h-full flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-6 transition duration-300 hover:-translate-y-1 hover:border-outline hover:shadow-md motion-reduce:transform-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
              >
                <span className="mb-4 inline-flex size-11 items-center justify-center rounded-full bg-primary-fixed text-primary">
                  {s.icon}
                </span>
                <h3 className="text-headline-sm text-on-surface">{s.title}</h3>
                <p className="mt-2 flex-1 text-body-md text-on-surface-variant">
                  {s.text}
                </p>
                <span className="mt-6 inline-flex items-center gap-2 text-label-md text-primary">
                  Cotizar <span aria-hidden="true">&rarr;</span>
                  <span className="sr-only"> para {s.title.toLowerCase()}</span>
                </span>
              </Link>
            </Reveal>
          </li>
        ))}
      </ul>
    </Section>
  );
}
