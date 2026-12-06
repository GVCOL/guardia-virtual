import type { ZoneId } from '@guardia/pricing';
import { CardChoice } from './CardChoice';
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
        <legend className="sr-only">Zonas a vigilar</legend>
        <div className="grid grid-cols-2 gap-4 lg:grid-cols-3">
          {ZONE_ORDER.map((z) => (
            <CardChoice
              key={z}
              type="checkbox"
              name="zonas"
              value={z}
              checked={zones.includes(z)}
              onChange={() => onToggle(z)}
              label={ZONE_LABELS[z]}
              icon={z}
              hint={`${rules.suggestedCamerasByZone[z]} ${rules.suggestedCamerasByZone[z] === 1 ? 'cámara sugerida' : 'cámaras sugeridas'}`}
            />
          ))}
        </div>
      </fieldset>
      {zones.length > 0 && (
        <fieldset className="flex min-w-0 flex-wrap items-center justify-between gap-4 rounded-2xl border border-outline-variant bg-surface-container-lowest p-5">
          <div>
            <legend className="text-headline-sm text-on-surface">
              Cámaras
            </legend>
            <p className="text-body-sm text-on-surface-variant">
              {touched
                ? `Ajustaste la cantidad (sugeridas: ${suggested}).`
                : 'Cantidad sugerida para las zonas elegidas. Puedes ajustarla.'}
            </p>
          </div>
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
