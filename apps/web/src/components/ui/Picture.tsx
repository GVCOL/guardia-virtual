import { getImageManifest, imageWidths } from '../../lib/images';

type PictureProps = {
  name: string;
  sizes: string;
  priority?: boolean;
} & (
  | {
      /** Non-empty alt text, required unless the image is decorative. */
      alt: string;
      decorative?: false;
    }
  | {
      /** Explicit opt-in: renders alt="" for images next to equivalent text. */
      decorative: true;
      alt?: never;
    }
);

export function Picture({
  name,
  alt = '',
  sizes,
  priority = false,
  decorative = false,
}: PictureProps) {
  if (!decorative && alt.trim() === '') {
    throw new Error(`Picture: image "${name}" needs a non-empty alt text.`);
  }
  // Placeholder photos only preview the design: a real deploy refuses them
  // (same rule as content images), unless ALLOW_PLACEHOLDERS=true on purpose.
  if (
    name.startsWith('placeholder/') &&
    process.env.NEXT_PUBLIC_SITE_URL &&
    process.env.ALLOW_PLACEHOLDERS !== 'true'
  ) {
    throw new Error(
      `Picture: placeholder image "${name}" cannot be deployed. Replace it with a real photo.`,
    );
  }
  const entry = getImageManifest()[name];
  if (!entry) {
    throw new Error(
      `Picture: image "${name}" not found in manifest. Add it to images-src/ and run "node scripts/optimize-images.mjs".`,
    );
  }
  const widths = imageWidths(entry.width);
  const srcSet = (ext: string) =>
    widths.map((w) => `/img/${name}-${w}.${ext} ${w}w`).join(', ');
  const largest = widths[widths.length - 1];
  return (
    <picture>
      <source type="image/avif" srcSet={srcSet('avif')} sizes={sizes} />
      <source type="image/webp" srcSet={srcSet('webp')} sizes={sizes} />
      <img
        src={`/img/${name}-${largest}.webp`}
        alt={alt}
        width={entry.width}
        height={entry.height}
        loading={priority ? 'eager' : 'lazy'}
        fetchPriority={priority ? 'high' : undefined}
        decoding="async"
        style={{
          backgroundImage: `url("${entry.blur}")`,
          backgroundSize: 'cover',
        }}
      />
    </picture>
  );
}
