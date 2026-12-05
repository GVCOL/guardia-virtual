import Link from 'next/link';
import { getProducts } from '../../content/load';
import { ComingSoonBanner } from '../ui/ComingSoonBanner';
import { Reveal } from '../ui/Reveal';
import { Section } from '../ui/Section';

export function FeaturedProducts() {
  const products = getProducts().slice(0, 3);
  return (
    <Section
      id="productos-destacados"
      title="Productos destacados"
      className="bg-surface-container-low"
    >
      <Reveal>
        {products.length === 0 ? (
          <ComingSoonBanner
            title="Productos próximamente"
            description="Estamos preparando el catálogo. Mientras tanto, cotice su instalación con nosotros."
          />
        ) : (
          <ul className="grid gap-6 md:grid-cols-3">
            {products.map((p) => (
              <li key={p.slug}>
                <Link
                  href={`/productos/${p.slug}/`}
                  className="block h-full rounded-lg border border-outline-variant bg-surface-container-lowest p-6 hover:border-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                  <h3 className="text-headline-sm text-on-surface">{p.name}</h3>
                  <p className="mt-2 text-body-md text-on-surface-variant">
                    {p.summary}
                  </p>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </Reveal>
    </Section>
  );
}
