import Link from 'next/link';
import type { ReactNode } from 'react';

type ButtonProps = {
  href: string;
  children: ReactNode;
  variant?: 'primary' | 'secondary' | 'light';
  className?: string;
};

const variants = {
  primary: 'bg-primary-container text-on-primary hover:bg-primary',
  secondary: 'border border-outline text-on-surface hover:bg-surface-container',
  light:
    'bg-surface-container-lowest text-primary hover:bg-primary-fixed focus-visible:outline-on-primary',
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
