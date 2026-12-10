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
  category: z.enum(['hogar', 'negocios', 'constructoras']).optional(),
  draft: z.boolean(),
});

// A review is published only with the author's consent (Ley 1581 de 2012) and never with their
// name: the author's name stays in the API database for moderation and is not part of this file.
export const reviewSchema = z.strictObject({
  slug,
  category: z.enum(['hogar', 'negocios', 'constructoras']),
  detail: text.optional(),
  rating: z.number().int().min(1).max(5),
  text: text.max(400),
  date: z.iso.date(),
  project: slug.optional(),
  consent: z.literal(true),
  draft: z.boolean(),
});

export type Product = z.infer<typeof productSchema>;
export type Service = z.infer<typeof serviceSchema>;
export type Project = z.infer<typeof projectSchema>;
export type Review = z.infer<typeof reviewSchema>;
