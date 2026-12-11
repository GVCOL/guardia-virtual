import Link from 'next/link';
import { averageRating } from '../../content/load';
import type { Review } from '../../content/schema';
import { Reveal } from '../ui/Reveal';
import { Stars } from '../ui/Stars';

const CATEGORY_LABEL: Record<Review['category'], string> = {
  hogar: 'Cliente de hogar',
  negocios: 'Cliente de negocio',
  constructoras: 'Cliente de edificio o conjunto',
};

/** The newest published review as one large quote, with the overall rating. */
export function Testimonials({ reviews }: { reviews: Review[] }) {
  const avg = averageRating(reviews);
  const r = reviews[0];
  if (!avg || !r) return null;
  return (
    <section className="py-16 md:py-24">
      <Reveal className="mx-auto max-w-3xl px-margin text-center md:px-margin-desktop">
        <Stars rating={r.rating} size={20} />
        <blockquote className="mt-6 text-headline-md text-on-surface">
          &ldquo;{r.text}&rdquo;
        </blockquote>
        <p className="mt-5 text-label-md text-on-surface">
          {CATEGORY_LABEL[r.category]}
          {r.detail ? ` · ${r.detail}` : ''}
        </p>
        <p className="mt-6 text-body-md text-on-surface-variant">
          {avg.value.toString().replace('.', ',')} de 5 en {avg.count}{' '}
          {avg.count === 1 ? 'reseña' : 'reseñas'} &middot;{' '}
          <Link
            href="/proyectos/#resenas"
            className="text-primary hover:underline"
          >
            Ver todas
          </Link>
        </p>
      </Reveal>
    </section>
  );
}
