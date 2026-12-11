import { CardChoice } from './CardChoice';
import { FallbackActions } from './FallbackActions';
import type { QuoterKind } from './state';

type Props = { kind: QuoterKind | null; onChange: (kind: QuoterKind) => void };

export function ProductFilter({ kind, onChange }: Props) {
  return (
    <fieldset className="min-w-0">
      <legend className="sr-only">Qué quieres cotizar</legend>
      <div className="grid gap-4 pt-3 sm:grid-cols-2">
        <CardChoice
          type="radio"
          name="tipo"
          value="camaras"
          checked={kind === 'cameras'}
          onChange={() => onChange('cameras')}
          label="Cámaras de seguridad"
          hint="Instalación incluida."
          icon="camaras"
          layout="row"
        />
        <CardChoice
          type="radio"
          name="tipo"
          value="internet"
          checked={kind === 'internet'}
          onChange={() => onChange('internet')}
          label="Internet satelital"
          hint="Te ayudamos por WhatsApp."
          badge="Próximamente"
          icon="internet"
          layout="row"
        />
      </div>
    </fieldset>
  );
}

export function InternetSoon() {
  return (
    <div
      role="status"
      className="rounded-2xl border border-outline-variant bg-surface-container-low p-6"
    >
      <p className="text-headline-sm text-on-surface">Próximamente</p>
      <p className="mt-2 text-body-md text-on-surface-variant">
        Todavía no cotizamos internet satelital en línea. Escríbenos y te
        ayudamos directamente.
      </p>
      <div className="mt-4">
        <FallbackActions message="Hola, quiero información sobre internet satelital" />
      </div>
    </div>
  );
}
