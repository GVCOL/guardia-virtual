import Link from 'next/link';
import type { Product } from '../../content/schema';
import { categorySingular } from '../../lib/categories';
import { formatCop } from '../../lib/format';
import { Picture } from '../ui/Picture';

export function ProductPrice({
  priceFromCop,
  className = '',
}: {
  priceFromCop?: number;
  className?: string;
}) {
  return (
    <p className={className}>
      {priceFromCop ? (
        <>
          <span className="text-label-md text-on-surface-variant">Desde </span>
          <span className="text-headline-sm text-on-surface">
            {formatCop(priceFromCop)}
          </span>
        </>
      ) : (
        <span className="text-headline-sm text-on-surface">Cotiza</span>
      )}
    </p>
  );
}

export function ProductCard({
  product,
  priority = false,
}: {
  product: Product;
  /** Load eagerly: use for cards that are visible without scrolling. */
  priority?: boolean;
}) {
  return (
    <Link
      href={`/productos/${product.slug}/`}
      className="group flex h-full flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest transition duration-300 hover:-translate-y-1 hover:border-primary hover:shadow-md motion-reduce:transform-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
    >
      <div className="aspect-[4/3] w-full overflow-hidden bg-surface-container [&_img]:h-full [&_img]:w-full [&_img]:object-cover [&_img]:transition-transform [&_img]:duration-500 group-hover:[&_img]:scale-105 motion-reduce:group-hover:[&_img]:scale-100">
        <Picture
          name={product.images[0]}
          decorative
          priority={priority}
          sizes="(min-width: 1024px) 360px, (min-width: 640px) 45vw, 100vw"
        />
      </div>
      <div className="flex flex-1 flex-col gap-2 p-6">
        <p className="text-label-md text-primary">
          {categorySingular(product.category)}
        </p>
        <h3 className="text-headline-sm text-on-surface">{product.name}</h3>
        <p className="text-body-md text-on-surface-variant">
          {product.summary}
        </p>
        <ProductPrice
          priceFromCop={product.priceFromCop}
          className="mt-auto pt-2"
        />
      </div>
    </Link>
  );
}
