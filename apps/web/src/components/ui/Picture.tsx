import { getImageManifest, imageWidths } from '../../lib/images';

type PictureProps = {
  name: string;
  /** Required and non-empty: decorative images are not supported. */
  alt: string;
  sizes: string;
  priority?: boolean;
};

export function Picture({ name, alt, sizes, priority = false }: PictureProps) {
  if (alt.trim() === '') {
    throw new Error(`Picture: image "${name}" needs a non-empty alt text.`);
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
