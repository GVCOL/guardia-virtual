import type { Metadata } from 'next';
import { Suspense } from 'react';
import { ProductCard } from '../../components/products/ProductCard';
import {
  ProductGrid,
  StaticProductGrid,
} from '../../components/products/ProductGrid';
import { ComingSoonBanner } from '../../components/ui/ComingSoonBanner';
import { Section } from '../../components/ui/Section';
import { getProducts } from '../../content/load';
import { pageMetadata } from '../../lib/seo';

export const metadata: Metadata = pageMetadata({
  title: 'Productos de seguridad electrónica',
  description:
    'Cámaras, grabadores y accesorios de videovigilancia para su hogar o negocio en Antioquia.',
  path: '/productos/',
});

export default function ProductsPage() {
  const products = getProducts();
  const items = products.map((p, i) => ({
    slug: p.slug,
    category: p.category,
    card: <ProductCard product={p} priority={i < 3} />,
  }));
  return (
    <div>
      <Section className="pb-0 md:pb-0">
        <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          Productos
        </h1>
        <p className="mt-3 max-w-2xl text-body-lg text-on-surface-variant">
          Equipos de videovigilancia para hogares y negocios en Antioquia. La
          instalación siempre está incluida.
        </p>
      </Section>
      <Section className="pt-8 md:pt-8">
        {items.length === 0 ? (
          <ComingSoonBanner
            title="Productos próximamente"
            description="Estamos preparando el catálogo. Mientras tanto, cotice su instalación con nosotros."
          />
        ) : (
          <Suspense fallback={<StaticProductGrid items={items} />}>
            <ProductGrid items={items} />
          </Suspense>
        )}
      </Section>
    </div>
  );
}
