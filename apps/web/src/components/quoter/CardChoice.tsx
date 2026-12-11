import type { ReactNode } from 'react';
import { Icon } from './icons';

type Props = {
  type: 'radio' | 'checkbox';
  name: string;
  value: string;
  checked: boolean;
  onChange: () => void;
  label: string;
  hint?: ReactNode;
  badge?: string;
  icon?: string;
  /** `row` puts the icon beside the text (wide cards); `stack` is the default. */
  layout?: 'stack' | 'row';
  /** Extra content rendered under the hint (not part of the accessible name). */
  footer?: ReactNode;
};

/** A large selectable card over a native input: keyboard and screen reader friendly. */
export function CardChoice({
  type,
  name,
  value,
  checked,
  onChange,
  label,
  hint,
  badge,
  icon,
  layout = 'stack',
  footer,
}: Props) {
  const row = layout === 'row';
  return (
    <label
      className={`group relative flex min-h-11 cursor-pointer rounded-2xl border border-outline-variant bg-surface-container-lowest transition-colors hover:border-outline has-[:checked]:border-2 has-[:checked]:border-primary-container has-[:checked]:bg-primary-fixed/30 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary ${row ? 'items-center gap-5 p-6' : 'flex-col p-5'}`}
    >
      <input
        type={type}
        name={name}
        value={value}
        checked={checked}
        onChange={onChange}
        className="absolute inset-0 size-full cursor-pointer opacity-0"
      />
      {icon && (
        <span
          className={`inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-surface-container text-on-surface-variant group-has-[:checked]:bg-primary-fixed group-has-[:checked]:text-primary ${row ? '' : 'mb-4'}`}
        >
          <Icon name={icon} />
        </span>
      )}
      <span className={row ? 'flex min-w-0 flex-1 flex-col' : 'contents'}>
        <span className="pr-8 text-headline-sm text-on-surface">{label}</span>
        {hint && (
          <span className="mt-1 pr-8 text-body-sm text-on-surface-variant">
            {hint}
          </span>
        )}
        {footer}
      </span>
      <span
        aria-hidden="true"
        className={`absolute right-4 top-4 inline-flex size-6 items-center justify-center border-2 border-outline text-on-primary transition-colors group-has-[:checked]:border-primary-container group-has-[:checked]:bg-primary-container ${type === 'radio' ? 'rounded-full' : 'rounded-md'}`}
      >
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          className="size-3.5 opacity-0 transition-opacity group-has-[:checked]:opacity-100"
          fill="none"
          stroke="currentColor"
          strokeWidth="3.5"
          strokeLinecap="round"
          strokeLinejoin="round"
        >
          <path d="m5 12.5 4.5 4.5L19 7.5" />
        </svg>
      </span>
      {badge && (
        <span className="absolute -top-3 left-5 rounded-full bg-primary-container px-3 py-0.5 text-label-sm uppercase text-on-primary">
          {badge}
        </span>
      )}
    </label>
  );
}
