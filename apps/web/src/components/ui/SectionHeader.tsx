import Link from 'next/link';

type Props = {
  eyebrow?: string;
  title: string;
  link?: { href: string; label: string };
};

/** Section opener, always at the top of the section: small label, title, optional link on the right. */
export function SectionHeader({ eyebrow, title, link }: Props) {
  return (
    <div className="mb-10 flex flex-wrap items-end justify-between gap-4">
      <div className="max-w-2xl">
        {eyebrow && (
          <>
            <span
              aria-hidden="true"
              className="mb-3 block h-1 w-10 rounded-full bg-primary-container"
            />
            <p className="mb-2 text-label-sm uppercase tracking-wide text-primary">
              {eyebrow}
            </p>
          </>
        )}
        <h2 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          {title}
        </h2>
      </div>
      {link && (
        <Link
          href={link.href}
          className="text-label-md text-on-surface hover:text-primary"
        >
          {link.label} &rsaquo;
        </Link>
      )}
    </div>
  );
}
