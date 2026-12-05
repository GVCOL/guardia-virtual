import Link from 'next/link';
import type { ReactNode } from 'react';

type ButtonProps = {
  href: string;
  children: ReactNode;
  variant?: 'primary' | 'secondary';
  className?: string;
};

const variants = {
  primary: 'bg-primary-container text-on-primary hover:bg-primary',
  secondary: 'border border-outline text-on-surface hover:bg-surface-container',
};

export function Button({
  href,
  children,
  variant = 'primary',
  className = '',
}: ButtonProps) {
  return (
    <Link
      href={href}
      className={`inline-flex items-center justify-center rounded-full px-6 py-3 text-label-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary ${variants[variant]} ${className}`}
    >
      {children}
    </Link>
  );
}
