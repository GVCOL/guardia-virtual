import { z } from 'zod';

const slug = z
  .string()
  .regex(
    /^[a-z0-9]+(?:-[a-z0-9]+)*$/,
    'slug must be lowercase letters, digits and hyphens',
  );
const text = z.string().min(1);

export const productSchema = z.strictObject({
  slug,
  name: text,
  category: z.enum(['camara', 'grabador', 'accesorio', 'internet']),
  summary: text,
  specs: z.array(z.strictObject({ label: text, value: text })),
  images: z.array(text),
  priceFromCop: z.number().int().positive().optional(),
  draft: z.boolean(),
});

export const serviceSchema = z.strictObject({
  slug,
  name: text,
  summary: text,
  steps: z.array(text),
  image: text.optional(),
  draft: z.boolean(),
});

export const projectSchema = z.strictObject({
  slug,
  title: text,
  municipio: text,
  summary: text,
  images: z.array(text),
  year: z.number().int(),
  draft: z.boolean(),
});

export type Product = z.infer<typeof productSchema>;
export type Service = z.infer<typeof serviceSchema>;
export type Project = z.infer<typeof projectSchema>;
