'use client';

import { useSearchParams } from 'next/navigation';
import { type ReactNode, useCallback, useEffect, useState } from 'react';
import { type Category, parseCategory } from '../../lib/categories';
import { CategoryFilter } from './CategoryFilter';

export type GridItem = { slug: string; category: Category; card: ReactNode };

type ProductGridProps = { items: GridItem[] };

/**
 * Client-side category filter. The server HTML (see StaticProductGrid) shows
 * every product; here non-matching items are hidden with `hidden`.
 * The selected category lives in `?categoria=` and is updated through the
 * History API, which Next's useSearchParams follows without a reload.
 */
export function ProductGrid({ items }: ProductGridProps) {
  const fromUrl = parseCategory(useSearchParams().get('categoria'));
  const [active, setActive] = useState<Category | null>(fromUrl);
  useEffect(() => setActive(fromUrl), [fromUrl]);

  const select = useCallback((category: Category | null) => {
    setActive(category);
    const url = category ? `/productos/?categoria=${category}` : '/productos/';
    window.history.pushState(null, '', url);
  }, []);

  const visible = items.filter((i) => !active || i.category === active);
  return (
    <>
      <CategoryFilter active={active} onSelect={select} />
      <GridList items={items} active={active} />
      {visible.length === 0 && (
        <p
          role="status"
          className="rounded-lg border border-outline-variant bg-surface-container-low p-6 text-center text-body-md text-on-surface-variant"
        >
          Aún no hay productos en esta categoría. Pronto publicaremos más.
        </p>
      )}
    </>
  );
}

function GridList({
  items,
  active,
}: {
  items: GridItem[];
  active: Category | null;
}) {
  return (
    <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      {items.map((i) => (
        <li
          key={i.slug}
          data-product-card
          data-category={i.category}
          hidden={active !== null && i.category !== active}
        >
          {i.card}
        </li>
      ))}
    </ul>
  );
}

/** Unfiltered markup used as the Suspense fallback (the exported HTML). */
export function StaticProductGrid({ items }: ProductGridProps) {
  return (
    <>
      <CategoryFilter active={null} />
      <GridList items={items} active={null} />
    </>
  );
}
