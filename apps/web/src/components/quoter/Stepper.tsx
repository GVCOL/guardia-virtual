const STEPS = ['Inmueble', 'Zonas', 'Nivel', 'Resumen'] as const;

/** Progress for the four camera steps. `current` is 1-based. */
export function Stepper({ current }: { current: 1 | 2 | 3 | 4 }) {
  return (
    <nav aria-label="Progreso de la cotización">
      <ol className="flex items-start">
        {STEPS.map((label, i) => {
          const n = i + 1;
          const done = n < current;
          const active = n === current;
          return (
            <li
              key={label}
              aria-current={active ? 'step' : undefined}
              className="relative flex flex-1 flex-col items-center gap-2 text-center"
            >
              {/* The line reaches the centre of both circles; the circles sit above it. */}
              {i > 0 && (
                <span
                  aria-hidden="true"
                  className={`absolute right-1/2 top-4 h-0.5 w-full -translate-y-1/2 ${n <= current ? 'bg-on-surface' : 'bg-outline-variant'}`}
                />
              )}
              <span
                className={`relative z-10 inline-flex size-8 items-center justify-center rounded-full text-label-md ${
                  active
                    ? 'bg-primary-container text-on-primary ring-4 ring-primary-fixed'
                    : done
                      ? 'bg-on-surface text-surface'
                      : 'bg-surface-container-high text-on-surface-variant'
                }`}
              >
                {done ? (
                  <svg
                    aria-hidden="true"
                    viewBox="0 0 24 24"
                    className="size-4"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="3"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                  >
                    <path d="m5 12.5 4.5 4.5L19 7.5" />
                  </svg>
                ) : (
                  n
                )}
              </span>
              <span
                className={`text-label-sm ${active ? 'text-primary' : done ? 'text-on-surface' : 'text-on-surface-variant'}`}
              >
                {label}
                <span className="sr-only">
                  {done ? ' (completado)' : active ? ' (paso actual)' : ''}
                </span>
              </span>
            </li>
          );
        })}
      </ol>
    </nav>
  );
}
