import type { PropertyType } from '@guardia/pricing';
import { Choice } from './Choice';
import { PROPERTY_LABELS, PROPERTY_ORDER } from './labels';

type Props = {
  property?: PropertyType;
  onChange: (p: PropertyType) => void;
};

export function PropertyStep({ property, onChange }: Props) {
  return (
    <fieldset className="min-w-0">
      <legend className="mb-3 text-headline-sm text-on-surface">
        Tipo de inmueble
      </legend>
      <div className="grid gap-3 sm:grid-cols-2">
        {PROPERTY_ORDER.map((p) => (
          <Choice
            key={p}
            type="radio"
            name="inmueble"
            value={p}
            checked={property === p}
            onChange={() => onChange(p)}
            label={PROPERTY_LABELS[p]}
          />
        ))}
      </div>
    </fieldset>
  );
}
