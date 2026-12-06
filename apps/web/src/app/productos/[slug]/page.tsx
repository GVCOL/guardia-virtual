import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import {
  ProductCard,
  ProductPrice,
} from '../../../components/products/ProductCard';
import { Button } from '../../../components/ui/Button';
import { Picture } from '../../../components/ui/Picture';
import { Section } from '../../../components/ui/Section';
import { getProduct, getProducts } from '../../../content/load';
import { categoryLabel } from '../../../lib/categories';
import { pageMetadata } from '../../../lib/seo';
import { buildWhatsAppUrl } from '../../../lib/site';

export const dynamicParams = false;

type Params = { slug: string };

// `output: 'export'` rejects an empty generateStaticParams() (Next 16.5), so
// with no published products one placeholder route is generated. Its page
// calls notFound() and is noindex; it is never linked. Sitemaps (Task 8) must
// use getProducts(), not this list.
const NO_PRODUCTS_SLUG = 'sin-productos';

export function generateStaticParams(): Params[] {
  const products = getProducts();
  return products.length > 0
    ? products.map((p) => ({ slug: p.slug }))
    : [{ slug: NO_PRODUCTS_SLUG }];
}

export async function generateMetadata({
  params,
}: {
  params: Promise<Params>;
}): Promise<Metadata> {
  const product = getProduct((await params).slug);
  if (!product) return { robots: { index: false } };
  return pageMetadata({
    title: product.name,
    description: product.summary,
    path: `/productos/${product.slug}/`,
  });
}

export default async function ProductPage({
  params,
}: {
  params: Promise<Params>;
}) {
  const product = getProduct((await params).slug);
  if (!product) notFound();
  const whatsapp = buildWhatsAppUrl(
    `Hola, quiero información sobre: ${product.name}`,
  );
  const related = getProducts()
    .filter((p) => p.slug !== product.slug)
    .sort(
      (a, b) =>
        Number(b.category === product.category) -
        Number(a.category === product.category),
    )
    .slice(0, 3);
  const link =
    'text-primary underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
  return (
    <div>
      <Section>
        <nav aria-label="Ruta de navegación" className="mb-8">
          <ol className="flex flex-wrap items-center gap-2 text-label-md text-on-surface-variant">
            <li>
              <Link href="/productos/" className={link}>
                Productos
              </Link>
            </li>
            <li aria-hidden="true">/</li>
            <li>
              <Link
                href={`/productos/?categoria=${product.category}`}
                className={link}
              >
                {categoryLabel(product.category)}
              </Link>
            </li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" className="text-on-surface">
              {product.name}
            </li>
          </ol>
        </nav>
        <div className="grid gap-10 lg:grid-cols-2">
          <div className="grid gap-4 [&_img]:h-full [&_img]:w-full [&_img]:object-cover">
            {product.images.map((name, i) => (
              <div
                key={name}
                className="aspect-[4/3] overflow-hidden rounded-lg border border-outline-variant bg-surface-container"
              >
                <Picture
                  name={name}
                  alt={`${product.name}, imagen ${i + 1} de ${product.images.length}`}
                  sizes="(min-width: 1024px) 560px, 100vw"
                  priority={i === 0}
                />
              </div>
            ))}
          </div>
          <div>
            <p className="text-label-md text-primary">
              {categoryLabel(product.category)}
            </p>
            <h1 className="mt-2 text-headline-lg-mobile text-on-surface md:text-headline-lg">
              {product.name}
            </h1>
            <p className="mt-4 text-body-lg text-on-surface-variant">
              {product.summary}
            </p>
            <ProductPrice
              priceFromCop={product.priceFromCop}
              className="mt-6"
            />
            <p className="mt-1 text-body-md text-on-surface-variant">
              La instalación está incluida en toda cotización.
            </p>
            <div className="mt-6 flex flex-col gap-3 sm:flex-row">
              <Button
                href={`/cotizar/?tipo=${product.category === 'internet' ? 'internet' : 'camaras'}`}
              >
                Cotizar
              </Button>
              {whatsapp && (
                <a
                  href={whatsapp}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center justify-center rounded-full border border-outline px-6 py-3 text-label-md text-on-surface hover:bg-surface-container focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                  Preguntar por WhatsApp
                </a>
              )}
            </div>
            {product.specs.length > 0 && (
              <section className="mt-10" aria-labelledby="specs-title">
                <h2
                  id="specs-title"
                  className="text-headline-sm text-on-surface"
                >
                  Especificaciones
                </h2>
                <dl className="mt-4 divide-y divide-outline-variant rounded-lg border border-outline-variant bg-surface-container-lowest">
                  {product.specs.map((s) => (
                    <div
                      key={s.label}
                      className="grid grid-cols-2 gap-4 px-4 py-3"
                    >
                      <dt className="text-body-md text-on-surface-variant">
                        {s.label}
                      </dt>
                      <dd className="text-body-md text-on-surface">
                        {s.value}
                      </dd>
                    </div>
                  ))}
                </dl>
              </section>
            )}
          </div>
        </div>
      </Section>
      {related.length > 0 && (
        <Section title="Otros productos" className="pt-0 md:pt-0">
          <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {related.map((p) => (
              <li key={p.slug}>
                <ProductCard product={p} />
              </li>
            ))}
          </ul>
        </Section>
      )}
    </div>
  );
}
