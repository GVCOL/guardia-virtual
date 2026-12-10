import Link from 'next/link';
import { Picture } from '../ui/Picture';
import { Reveal } from '../ui/Reveal';
import { SectionHeader } from '../ui/SectionHeader';

// Each item opens the quoter at the zones step with the property already chosen.
const segments = [
  {
    image: 'placeholder/segmento-hogar',
    title: 'Hogar',
    text: 'Vigile su casa o finca desde el celular.',
    href: '/cotizar/?tipo=camaras&inmueble=casa',
  },
  {
    image: 'placeholder/segmento-negocios',
    title: 'Negocios',
    text: 'Cuide la caja, la bodega y la entrada.',
    href: '/cotizar/?tipo=camaras&inmueble=local',
  },
  {
    image: 'placeholder/segmento-conjuntos',
    title: 'Edificios y conjuntos',
    text: 'Cámaras, videocitofonía y control de acceso.',
    href: '/cotizar/?tipo=camaras&inmueble=edificio',
  },
];

export function Segments() {
  return (
    <section
      id="soluciones"
      className="bg-surface-container-low py-16 md:py-24"
    >
      <div className="mx-auto max-w-6xl px-margin md:px-margin-desktop">
        <SectionHeader
          eyebrow="Soluciones"
          title="Diseñadas a la medida de su espacio"
        />
        <ul className="grid gap-10 md:grid-cols-3 md:gap-8">
          {segments.map((s, i) => (
            <li key={s.title}>
              <Reveal delay={i * 0.08} className="h-full">
                <Link
                  href={s.href}
                  className="group block focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
                >
                  <div className="overflow-hidden rounded-xl [&_img]:aspect-[4/3] [&_img]:w-full [&_img]:object-cover [&_img]:transition-transform [&_img]:duration-500 group-hover:[&_img]:scale-105 motion-reduce:group-hover:[&_img]:scale-100">
                    <Picture
                      name={s.image}
                      decorative
                      sizes="(min-width: 768px) 360px, 100vw"
                    />
                  </div>
                  <h3 className="mt-5 text-headline-sm text-on-surface">
                    {s.title}
                  </h3>
                  <p className="mt-1 text-body-md text-on-surface-variant">
                    {s.text}
                  </p>
                  <span className="mt-3 inline-block text-label-md text-primary">
                    Cotizar &rsaquo;
                    <span className="sr-only">
                      {' '}
                      para {s.title.toLowerCase()}
                    </span>
                  </span>
                </Link>
              </Reveal>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
