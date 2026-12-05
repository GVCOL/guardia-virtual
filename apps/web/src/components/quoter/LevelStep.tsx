import type { Level } from '@guardia/pricing';
import { Choice } from './Choice';
import { LEVEL_HINTS, LEVEL_LABELS, LEVEL_ORDER } from './labels';

type Props = { level: Level; onChange: (l: Level) => void };

export function LevelStep({ level, onChange }: Props) {
  return (
    <fieldset className="min-w-0">
      <legend className="mb-3 text-headline-sm text-on-surface">
        Nivel del equipo
      </legend>
      <div className="grid gap-3 sm:grid-cols-3">
        {LEVEL_ORDER.map((l) => (
          <Choice
            key={l}
            type="radio"
            name="nivel"
            value={l}
            checked={level === l}
            onChange={() => onChange(l)}
            label={LEVEL_LABELS[l]}
            hint={LEVEL_HINTS[l]}
          />
        ))}
      </div>
    </fieldset>
  );
}
