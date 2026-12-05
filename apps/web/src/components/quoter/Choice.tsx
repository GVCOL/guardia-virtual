import type { ReactNode } from 'react';

type ChoiceProps = {
  type: 'radio' | 'checkbox';
  name: string;
  value: string;
  checked: boolean;
  onChange: () => void;
  label: string;
  hint?: ReactNode;
  badge?: string;
};

/** Native radio/checkbox styled as a card: keyboard and screen reader friendly. */
export function Choice({
  type,
  name,
  value,
  checked,
  onChange,
  label,
  hint,
  badge,
}: ChoiceProps) {
  return (
    <label className="relative flex min-h-11 cursor-pointer items-start gap-3 rounded-lg border border-outline bg-surface-container-lowest p-4 has-[:checked]:border-primary-container has-[:checked]:bg-primary-fixed/40 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary">
      <input
        type={type}
        name={name}
        value={value}
        checked={checked}
        onChange={onChange}
        className="mt-1 size-5 shrink-0 accent-primary"
      />
      <span className="flex flex-col">
        <span className="text-label-md text-on-surface">
          {label}
          {badge && (
            <span className="ml-2 rounded-full bg-primary px-2 py-0.5 text-label-sm text-on-primary">
              {badge}
            </span>
          )}
        </span>
        {hint && (
          <span className="text-body-sm text-on-surface-variant">{hint}</span>
        )}
      </span>
    </label>
  );
}
