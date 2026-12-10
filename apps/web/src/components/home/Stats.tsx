import { Reveal } from '../ui/Reveal';

// Facts taken from Guardia Virtual's own quotes: founded in 2020, one-year warranty,
// coverage across Antioquia's 125 municipios.
// Years since the company started in 2020, computed at build time.
const years = new Date().getFullYear() - 2020;

const stats = [
  {
    value: `${years}+`,
    label: 'años de trayectoria instalando y dando soporte',
  },
  { value: '1 año', label: 'de garantía en equipos e instalación' },
  { value: '125', label: 'municipios de Antioquia con cobertura' },
];

export function Stats() {
  return (
    <section
      aria-label="Guardia Virtual en cifras"
      className="border-y border-outline-variant bg-surface-container-lowest"
    >
      <div className="mx-auto max-w-6xl px-margin py-12 md:px-margin-desktop">
        <ul className="grid gap-8 text-center md:grid-cols-3 md:gap-0 md:divide-x md:divide-outline-variant">
          {stats.map((s, i) => (
            <li key={s.value} className="px-6">
              <Reveal delay={i * 0.08}>
                <p className="text-headline-lg-mobile text-primary md:text-headline-lg">
                  {s.value}
                </p>
                <p className="mt-2 text-body-md text-on-surface-variant">
                  {s.label}
                </p>
              </Reveal>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
