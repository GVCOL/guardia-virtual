import type { Level } from '@guardia/pricing';
import { formatCop } from '../../lib/format';
import { CardChoice } from './CardChoice';
import { LEVEL_HINTS, LEVEL_LABELS, LEVEL_ORDER } from './labels';

type Props = {
  level: Level;
  onChange: (l: Level) => void;
  /** Estimated total per level for the current zones and cameras. */
  totals: Partial<Record<Level, number>>;
};

export function LevelStep({ level, onChange, totals }: Props) {
  return (
    <fieldset className="min-w-0">
      <legend className="sr-only">Nivel del equipo</legend>
      <div className="grid gap-5 pt-3 md:grid-cols-3">
        {LEVEL_ORDER.map((l) => (
          <CardChoice
            key={l}
            type="radio"
            name="nivel"
            value={l}
            checked={level === l}
            onChange={() => onChange(l)}
            label={LEVEL_LABELS[l]}
            hint={LEVEL_HINTS[l]}
            badge={l === 'estandar' ? 'Recomendado' : undefined}
            footer={
              totals[l] !== undefined ? (
                <span
                  aria-hidden="true"
                  className="mt-5 border-t border-outline-variant pt-3 text-body-sm text-on-surface-variant"
                >
                  Estimado
                  <span className="block text-label-md text-on-surface">
                    {formatCop(totals[l] as number)}
                  </span>
                </span>
              ) : null
            }
          />
        ))}
      </div>
    </fieldset>
  );
}
