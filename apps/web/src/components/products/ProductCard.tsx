import Link from 'next/link';
import type { Product } from '../../content/schema';
import { categorySingular } from '../../lib/categories';
import { formatCop } from '../../lib/format';
import { Picture } from '../ui/Picture';

export function ProductPrice({
  priceFromCop,
  className = '',
  noPriceLabel = 'Cotizar',
}: {
  priceFromCop?: number;
  className?: string;
  /** What to show without a price. Cards use the action word; the detail page
   *  already has a Cotizar button, so it says what the missing price is. */
  noPriceLabel?: string;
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
        <span className="text-headline-sm text-on-surface">{noPriceLabel}</span>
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
      className="group flex h-full flex-col focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
    >
      <div className="aspect-[4/3] w-full overflow-hidden rounded-lg bg-surface-container [&_img]:h-full [&_img]:w-full [&_img]:object-cover [&_img]:transition-transform [&_img]:duration-500 group-hover:[&_img]:scale-105 motion-reduce:group-hover:[&_img]:scale-100">
        <Picture
          name={product.images[0]}
          decorative
          priority={priority}
          sizes="(min-width: 1024px) 360px, (min-width: 640px) 45vw, 100vw"
        />
      </div>
      <div className="flex flex-1 flex-col gap-2 pt-5">
        <p className="text-label-md text-primary">
          {categorySingular(product.category)}
        </p>
        <h3 className="text-headline-sm text-on-surface">{product.name}</h3>
        <p className="text-body-md text-on-surface-variant">
          {product.summary}
        </p>
        <div className="mt-auto flex items-center justify-between gap-3 border-t border-outline-variant pt-4">
          <ProductPrice priceFromCop={product.priceFromCop} />
          <span
            aria-hidden="true"
            className="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-outline-variant text-primary transition-colors group-hover:border-primary-container group-hover:bg-primary-container group-hover:text-on-primary"
          >
            <svg
              aria-hidden="true"
              viewBox="0 0 24 24"
              className="size-5"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
              strokeLinecap="round"
              strokeLinejoin="round"
            >
              <path d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
          </span>
        </div>
      </div>
    </Link>
  );
}
