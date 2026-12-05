type ComingSoonBannerProps = { title: string; description?: string };

export function ComingSoonBanner({
  title,
  description,
}: ComingSoonBannerProps) {
  return (
    <div
      role="status"
      className="rounded-lg border border-outline-variant bg-surface-container-low p-6 text-center"
    >
      <p className="text-headline-sm text-on-surface">{title}</p>
      {description && (
        <p className="mt-2 text-body-md text-on-surface-variant">
          {description}
        </p>
      )}
    </div>
  );
}
