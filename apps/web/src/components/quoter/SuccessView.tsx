'use client';

import type { Estimate, Level, PropertyType, ZoneId } from '@guardia/pricing';
import { useEffect, useRef } from 'react';
import { formatCop } from '../../lib/format';
import { Button } from '../ui/Button';
import { FallbackActions } from './FallbackActions';
import {
  LEVEL_LABELS,
  PROPERTY_LABELS,
  summaryMessage,
  ZONE_LABELS,
} from './labels';

type Props = {
  estimate: Estimate;
  notified: boolean;
  property: PropertyType;
  zones: ZoneId[];
  cameras: number;
  level: Level;
};

export function SuccessView({
  estimate,
  notified,
  property,
  zones,
  cameras,
  level,
}: Props) {
  const heading = useRef<HTMLHeadingElement>(null);
  useEffect(() => heading.current?.focus(), []);

  return (
    <section
      aria-labelledby="success-title"
      className="rounded-lg border border-outline-variant bg-surface-container-low p-6 md:p-8"
    >
      <span
        aria-hidden="true"
        className="mb-4 inline-flex size-12 items-center justify-center rounded-full bg-primary-fixed text-primary"
      >
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          className="size-6"
          fill="none"
          stroke="currentColor"
          strokeWidth="2.5"
          strokeLinecap="round"
          strokeLinejoin="round"
        >
          <path d="m5 12.5 4.5 4.5L19 7.5" />
        </svg>
      </span>
      <h2
        id="success-title"
        ref={heading}
        tabIndex={-1}
        className="text-headline-md text-on-surface outline-none"
      >
        {notified ? 'Le enviamos su cotización' : 'Recibimos su solicitud'}
      </h2>
      <p className="mt-2 text-body-lg text-on-surface-variant">
        {notified
          ? 'Revise su correo: también avisamos a nuestro equipo para contactarle.'
          : 'Guardamos su cotización y nuestro equipo le contactará pronto. No pudimos enviarle el correo ahora, así que aquí tiene el resumen.'}
      </p>
      <dl className="mt-6 grid gap-3 text-body-md sm:grid-cols-2">
        <div>
          <dt className="text-label-md text-on-surface-variant">Inmueble</dt>
          <dd className="text-on-surface">{PROPERTY_LABELS[property]}</dd>
        </div>
        <div>
          <dt className="text-label-md text-on-surface-variant">Zonas</dt>
          <dd className="text-on-surface">
            {zones.map((z) => ZONE_LABELS[z]).join(', ')}
          </dd>
        </div>
        <div>
          <dt className="text-label-md text-on-surface-variant">Cámaras</dt>
          <dd className="text-on-surface">{cameras}</dd>
        </div>
        <div>
          <dt className="text-label-md text-on-surface-variant">Nivel</dt>
          <dd className="text-on-surface">{LEVEL_LABELS[level]}</dd>
        </div>
      </dl>
      <ul className="mt-6 space-y-1 border-t border-outline-variant pt-4 text-body-md text-on-surface-variant">
        {estimate.breakdown.map((b) => (
          <li key={b.label} className="flex justify-between gap-4">
            <span>{b.label}</span>
            <span>{formatCop(b.amountCop)}</span>
          </li>
        ))}
      </ul>
      <p className="mt-4 flex justify-between gap-4 border-t border-outline-variant pt-4 text-headline-sm text-on-surface">
        <span>Total estimado</span>
        <span data-testid="final-total">{formatCop(estimate.totalCop)}</span>
      </p>
      <p className="mt-2 text-body-md text-on-surface">
        La instalación está incluida.
      </p>
      <p className="mt-1 text-body-sm text-on-surface-variant">
        Este valor es un estimado. El precio final se confirma tras una visita
        técnica.
      </p>
      <div className="mt-6 flex flex-wrap items-center gap-3">
        {!notified && (
          <FallbackActions
            message={summaryMessage({ property, zones, cameras, level })}
            label="Hablar por WhatsApp"
          />
        )}
        <Button href="/" variant="secondary">
          Volver al inicio
        </Button>
        <Button href="/proyectos/" variant="secondary">
          Ver proyectos
        </Button>
      </div>
    </section>
  );
}
