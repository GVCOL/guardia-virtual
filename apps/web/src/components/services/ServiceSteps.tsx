import { Reveal } from '../ui/Reveal';

type ServiceStepsProps = { steps: string[]; label: string };

export function ServiceSteps({ steps, label }: ServiceStepsProps) {
  return (
    <ol aria-label={label} className="relative grid gap-4 md:grid-cols-3">
      {steps.length > 1 && (
        <li
          aria-hidden="true"
          className="steps-line pointer-events-none absolute top-11 hidden h-0.5 bg-outline-variant md:block"
          style={{
            left: 'calc((100% - 2rem) / 6)',
            width: `calc(${steps.length - 1} * ((100% - 2rem) / 3 + 1rem))`,
          }}
        >
          <span className="steps-line-fill block h-full bg-primary-container" />
        </li>
      )}
      {steps.map((step, i) => (
        <li key={step} data-step className="relative z-10 h-full">
          <Reveal delay={i * 0.1} className="h-full">
            <div className="flex h-full gap-4 rounded-lg border border-outline-variant bg-surface-container-lowest p-6">
              <span
                aria-hidden="true"
                className="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-container text-label-md text-on-primary"
              >
                {i + 1}
              </span>
              <p className="text-body-md text-on-surface">{step}</p>
            </div>
          </Reveal>
        </li>
      ))}
    </ol>
  );
}
