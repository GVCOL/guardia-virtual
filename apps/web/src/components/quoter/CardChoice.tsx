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
  footer,
}: Props) {
  return (
    <label className="group relative flex min-h-11 cursor-pointer flex-col rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 transition-colors hover:border-outline has-[:checked]:border-2 has-[:checked]:border-primary-container has-[:checked]:bg-primary-fixed/30 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary">
      <input
        type={type}
        name={name}
        value={value}
        checked={checked}
        onChange={onChange}
        className="absolute inset-0 size-full cursor-pointer opacity-0"
      />
      {icon && (
        <span className="mb-4 inline-flex size-12 items-center justify-center rounded-xl bg-surface-container text-on-surface-variant group-has-[:checked]:bg-primary-fixed group-has-[:checked]:text-primary">
          <Icon name={icon} />
        </span>
      )}
      <span className="text-headline-sm text-on-surface">{label}</span>
      {hint && (
        <span className="mt-1 text-body-sm text-on-surface-variant">
          {hint}
        </span>
      )}
      {footer}
      {badge && (
        <span className="absolute -top-3 left-5 rounded-full bg-primary-container px-3 py-0.5 text-label-sm uppercase text-on-primary">
          {badge}
        </span>
      )}
    </label>
  );
}
