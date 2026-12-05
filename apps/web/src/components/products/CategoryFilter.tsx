import Link from 'next/link';
import { CATEGORIES, type Category } from '../../lib/categories';

type CategoryFilterProps = {
  active: Category | null;
  /** Called on plain left clicks; the links also work as real anchors. */
  onSelect?: (category: Category | null) => void;
};

const base =
  'inline-flex items-center rounded-full border px-4 py-2 text-label-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
const idle =
  'border-outline-variant bg-surface-container-lowest text-on-surface hover:border-primary';
const current = 'border-primary-container bg-primary-container text-on-primary';

export function CategoryFilter({ active, onSelect }: CategoryFilterProps) {
  const options: { value: Category | null; label: string; href: string }[] = [
    { value: null, label: 'Todos', href: '/productos/' },
    ...CATEGORIES.map((c) => ({
      value: c.value,
      label: c.label,
      href: `/productos/?categoria=${c.value}`,
    })),
  ];
  return (
    <nav aria-label="Filtrar por categoría" className="mb-8">
      <ul className="flex flex-wrap gap-2">
        {options.map((o) => {
          const isActive = o.value === active;
          return (
            <li key={o.label}>
              <Link
                href={o.href}
                scroll={false}
                aria-current={isActive ? 'true' : undefined}
                className={`${base} ${isActive ? current : idle}`}
                onClick={(e) => {
                  if (
                    !onSelect ||
                    e.button !== 0 ||
                    e.metaKey ||
                    e.ctrlKey ||
                    e.shiftKey ||
                    e.altKey
                  )
                    return;
                  e.preventDefault();
                  onSelect(o.value);
                }}
              >
                {o.label}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
