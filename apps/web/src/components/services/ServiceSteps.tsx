import { Reveal } from '../ui/Reveal';

type ServiceStepsProps = { steps: string[]; label: string };

export function ServiceSteps({ steps, label }: ServiceStepsProps) {
  return (
    <ol aria-label={label} className="grid gap-8 md:grid-cols-3">
      {steps.map((step, i) => (
        <li key={step} data-step className="h-full">
          <Reveal delay={i * 0.1} className="h-full">
            <span
              aria-hidden="true"
              className="block text-headline-lg text-outline-variant"
            >
              {i + 1}
            </span>
            <p className="mt-2 text-body-md text-on-surface">{step}</p>
          </Reveal>
        </li>
      ))}
    </ol>
  );
}
