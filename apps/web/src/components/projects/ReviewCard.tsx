import type { Review } from '../../content/schema';
import { Stars } from '../ui/Stars';

const CATEGORY_LABEL: Record<Review['category'], string> = {
  hogar: 'Cliente de hogar',
  negocios: 'Cliente de negocio',
  constructoras: 'Cliente de edificio o conjunto',
};

export function ReviewCard({ review }: { review: Review }) {
  return (
    <figure className="flex h-full flex-col gap-4">
      <Stars rating={review.rating} />
      <blockquote className="flex-1 text-body-md text-on-surface">
        &ldquo;{review.text}&rdquo;
      </blockquote>
      <figcaption>
        <p className="text-label-md text-on-surface">
          {CATEGORY_LABEL[review.category]}
        </p>
        {review.detail && (
          <p className="text-body-md text-on-surface-variant">
            {review.detail}
          </p>
        )}
      </figcaption>
    </figure>
  );
}
