import { Choice } from './Choice';
import { FallbackActions } from './FallbackActions';
import type { QuoterKind } from './state';

type Props = { kind: QuoterKind | null; onChange: (kind: QuoterKind) => void };

export function ProductFilter({ kind, onChange }: Props) {
  return (
    <fieldset className="min-w-0">
      <legend className="mb-3 text-headline-sm text-on-surface">
        ¿Qué quieres cotizar?
      </legend>
      <div className="grid gap-3 sm:grid-cols-2">
        <Choice
          type="radio"
          name="tipo"
          value="camaras"
          checked={kind === 'cameras'}
          onChange={() => onChange('cameras')}
          label="Cámaras de seguridad"
          hint="Instalación incluida."
        />
        <Choice
          type="radio"
          name="tipo"
          value="internet"
          checked={kind === 'internet'}
          onChange={() => onChange('internet')}
          label="Internet satelital"
          hint="Próximamente."
        />
      </div>
    </fieldset>
  );
}

export function InternetSoon() {
  return (
    <div
      role="status"
      className="rounded-lg border border-outline-variant bg-surface-container-low p-6"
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
