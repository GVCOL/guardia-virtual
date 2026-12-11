import type { ReactNode } from 'react';

type Props = {
  onBack?: () => void;
  onNext?: () => void;
  nextLabel: string;
  /** When set, Continuar is disabled and this tells the user what is missing. */
  missing?: string;
  /** Running price or any short context shown beside the buttons. */
  aside?: ReactNode;
};

/** Atrás / Continuar bar, sticky at the bottom so it is always reachable on phones. */
export function StepNav({ onBack, onNext, nextLabel, missing, aside }: Props) {
  return (
    <div className="sticky bottom-0 z-10 -mx-margin mt-10 border-t border-outline-variant bg-surface/95 px-margin py-4 backdrop-blur md:static md:mx-0 md:bg-transparent md:px-0 md:backdrop-blur-none">
      {missing && (
        <p
          id="step-missing"
          role="status"
          className="mb-3 text-center text-body-sm text-on-surface-variant md:text-right"
        >
          {missing}
        </p>
      )}
      <div className="flex flex-wrap items-center justify-between gap-4">
        {onBack ? (
          <button
            type="button"
            onClick={onBack}
            className="inline-flex min-h-11 items-center gap-2 rounded-full px-3 text-label-md text-on-surface hover:bg-surface-container focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          >
            <span aria-hidden="true">&larr;</span> Atrás
          </button>
        ) : (
          <span />
        )}
        <div className="flex flex-wrap items-center justify-end gap-4">
          {aside}
          {onNext && (
            <button
              type="button"
              onClick={onNext}
              disabled={Boolean(missing)}
              aria-describedby={missing ? 'step-missing' : undefined}
              className="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary-container px-8 py-3 text-label-md text-on-primary hover:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:bg-surface-container-high disabled:text-on-surface-variant disabled:hover:bg-surface-container-high"
            >
              {nextLabel} <span aria-hidden="true">&rarr;</span>
            </button>
          )}
        </div>
      </div>
    </div>
  );
}
