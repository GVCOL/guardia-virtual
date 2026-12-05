import type { ZoneId } from '@guardia/pricing';
import { Choice } from './Choice';
import { ZONE_LABELS, ZONE_ORDER } from './labels';
import { getRules } from './state';

type Props = {
  zones: ZoneId[];
  cameras: number;
  suggested: number;
  touched: boolean;
  onToggle: (z: ZoneId) => void;
  onCameras: (n: number) => void;
};

export function ZonesStep({
  zones,
  cameras,
  suggested,
  touched,
  onToggle,
  onCameras,
}: Props) {
  const rules = getRules();
  const { minCameras, maxCameras } = rules.limits;
  const btn =
    'inline-flex size-11 items-center justify-center rounded-full border border-outline bg-surface-container-lowest text-headline-sm text-on-surface hover:bg-surface-container focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:opacity-40';
  return (
    <div className="space-y-6">
      <fieldset className="min-w-0">
        <legend className="mb-1 text-headline-sm text-on-surface">
          Zonas a vigilar
        </legend>
        <p className="mb-3 text-body-sm text-on-surface-variant">
          Elige una o más. Calculamos las cámaras sugeridas por zona.
        </p>
        <div className="grid gap-3 sm:grid-cols-2">
          {ZONE_ORDER.map((z) => (
            <Choice
              key={z}
              type="checkbox"
              name="zonas"
              value={z}
              checked={zones.includes(z)}
              onChange={() => onToggle(z)}
              label={ZONE_LABELS[z]}
              hint={`${rules.suggestedCamerasByZone[z]} ${rules.suggestedCamerasByZone[z] === 1 ? 'cámara sugerida' : 'cámaras sugeridas'}`}
            />
          ))}
        </div>
      </fieldset>
      {zones.length > 0 && (
        <fieldset className="min-w-0">
          <legend className="mb-1 text-headline-sm text-on-surface">
            Número de cámaras
          </legend>
          <p className="mb-3 text-body-sm text-on-surface-variant">
            {touched
              ? `Ajustaste la cantidad (sugeridas: ${suggested}).`
              : 'Sugerido según tus zonas. Puedes ajustarlo.'}
          </p>
          <div className="flex items-center gap-4">
            <button
              type="button"
              className={btn}
              aria-label="Menos cámaras"
              disabled={cameras <= minCameras}
              onClick={() => onCameras(cameras - 1)}
            >
              <span aria-hidden="true">-</span>
            </button>
            <output
              data-testid="cameras"
              className="min-w-8 text-center text-headline-sm text-on-surface"
              aria-label="Cámaras seleccionadas"
            >
              {cameras}
            </output>
            <button
              type="button"
              className={btn}
              aria-label="Más cámaras"
              disabled={cameras >= maxCameras}
              onClick={() => onCameras(cameras + 1)}
            >
              <span aria-hidden="true">+</span>
            </button>
          </div>
        </fieldset>
      )}
    </div>
  );
}
