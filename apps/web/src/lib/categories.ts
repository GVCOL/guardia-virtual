import type { Product } from '../content/schema';

export type Category = Product['category'];

export const CATEGORIES: { value: Category; label: string }[] = [
  { value: 'camara', label: 'Cámaras' },
  { value: 'grabador', label: 'Grabadores' },
  { value: 'accesorio', label: 'Accesorios' },
  { value: 'internet', label: 'Internet satelital' },
];

const SINGULAR: Record<Category, string> = {
  camara: 'Cámara',
  grabador: 'Grabador',
  accesorio: 'Accesorio',
  internet: 'Internet satelital',
};

export const categoryLabel = (c: Category) =>
  CATEGORIES.find((x) => x.value === c)?.label ?? c;
export const categorySingular = (c: Category) => SINGULAR[c];

/** Returns the category for a `?categoria=` value, or null for "all". */
export function parseCategory(value: string | null): Category | null {
  return CATEGORIES.find((c) => c.value === value)?.value ?? null;
}
