import { getProducts } from '../../content/load';
import { ProductCard } from '../products/ProductCard';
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
                <ProductCard product={p} />
              </li>
            ))}
          </ul>
        )}
      </Reveal>
    </Section>
  );
}
