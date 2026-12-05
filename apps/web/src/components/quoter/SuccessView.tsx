'use client';

import type { Estimate, Level, PropertyType, ZoneId } from '@guardia/pricing';
import { useEffect, useRef } from 'react';
import { formatCop } from '../../lib/format';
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
      <h2
        id="success-title"
        ref={heading}
        tabIndex={-1}
        className="text-headline-md text-on-surface outline-none"
      >
        {notified ? 'Te enviamos tu cotización' : 'Recibimos tu solicitud'}
      </h2>
      <p className="mt-2 text-body-lg text-on-surface-variant">
        {notified
          ? 'Revisa tu correo: también avisamos a nuestro equipo para contactarte.'
          : 'Guardamos tu cotización y nuestro equipo te contactará pronto. No pudimos enviarte el correo ahora, así que aquí tienes el resumen.'}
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
      {!notified && (
        <div className="mt-6">
          <FallbackActions
            message={summaryMessage({ property, zones, cameras, level })}
            label="Hablar por WhatsApp"
          />
        </div>
      )}
    </section>
  );
}
