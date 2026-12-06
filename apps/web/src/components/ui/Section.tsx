import type { ReactNode } from 'react';

type SectionProps = {
  children: ReactNode;
  id?: string;
  title?: string;
  className?: string;
};

export function Section({ children, id, title, className = '' }: SectionProps) {
  return (
    <section id={id} className={`py-16 md:py-24 ${className}`}>
      <div className="mx-auto max-w-6xl px-margin md:px-margin-desktop">
        {title && (
          <h2 className="title-in mb-8 text-headline-lg-mobile text-on-surface md:text-headline-lg">
            {title}
          </h2>
        )}
        {children}
      </div>
    </section>
  );
}
