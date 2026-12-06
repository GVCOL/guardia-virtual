import type { PropertyType } from '@guardia/pricing';
import { CardChoice } from './CardChoice';
import { PROPERTY_HINTS, PROPERTY_LABELS, PROPERTY_ORDER } from './labels';

type Props = {
  property?: PropertyType;
  onChange: (p: PropertyType) => void;
};

export function PropertyStep({ property, onChange }: Props) {
  return (
    <fieldset className="min-w-0">
      <legend className="sr-only">Tipo de inmueble</legend>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {PROPERTY_ORDER.map((p) => (
          <CardChoice
            key={p}
            type="radio"
            name="inmueble"
            value={p}
            checked={property === p}
            onChange={() => onChange(p)}
            label={PROPERTY_LABELS[p]}
            hint={PROPERTY_HINTS[p]}
            icon={p}
          />
        ))}
      </div>
    </fieldset>
  );
}
