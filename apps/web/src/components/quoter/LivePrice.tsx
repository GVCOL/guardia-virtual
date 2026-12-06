'use client';

import type { Estimate } from '@guardia/pricing';
import { animate, useReducedMotion } from 'motion/react';
import { useEffect, useRef, useState } from 'react';
import { formatCop } from '../../lib/format';

export function AnimatedPrice({ total }: { total: number }) {
  const reduced = useReducedMotion();
  const [shown, setShown] = useState(total);
  const from = useRef(total);

  useEffect(() => {
    if (reduced || from.current === total) {
      from.current = total;
      setShown(total);
      return;
    }
    const controls = animate(from.current, total, {
      duration: 0.5,
      ease: 'easeOut',
      onUpdate: (v) => setShown(Math.max(1, Math.round(v))),
      onComplete: () => {
        from.current = total;
        setShown(total);
      },
    });
    return () => {
      from.current = total;
      controls.stop();
    };
  }, [total, reduced]);

  return (
    <span aria-hidden="true" data-testid="price">
      {formatCop(shown)}
    </span>
  );
}

type Props = { estimate: Estimate };

/** Announces the settled price politely, not every frame of the animation. */
function useAnnounced(total: number) {
  const [announced, setAnnounced] = useState('');
  useEffect(() => {
    const t = setTimeout(
      () => setAnnounced(`Precio estimado: ${formatCop(total)}`),
      500,
    );
    return () => clearTimeout(t);
  }, [total]);
  return announced;
}

/** Compact running price shown beside Continuar on steps 2 and 3. */
export function PriceChip({ estimate }: Props) {
  const announced = useAnnounced(estimate.totalCop);
  return (
    <div className="text-right">
      <p className="text-label-sm text-on-surface-variant">Estimado</p>
      <p className="text-headline-sm text-primary">
        <AnimatedPrice total={estimate.totalCop} />
      </p>
      <p aria-live="polite" role="status" className="sr-only">
        {announced}
      </p>
      <p className="hidden text-label-sm text-on-surface-variant sm:block">
        Instalación incluida
      </p>
    </div>
  );
}

/** Step 4 summary: the final estimate with its breakdown. */
export function PriceSummary({
  estimate,
  title,
  subtitle,
}: Props & { title: string; subtitle: string }) {
  const announced = useAnnounced(estimate.totalCop);
  return (
    <div className="rounded-3xl border border-outline-variant bg-surface-container-lowest p-6 md:p-8">
      <div className="flex flex-wrap items-end justify-between gap-6">
        <div>
          <p className="inline-flex items-center gap-2 rounded-full bg-primary-fixed/50 px-3 py-1 text-label-sm text-primary">
            <span
              aria-hidden="true"
              className="size-1.5 rounded-full bg-primary"
            />
            Configuración personalizada
          </p>
          <p className="mt-3 text-headline-md text-on-surface">{title}</p>
          <p className="text-body-md text-on-surface-variant">{subtitle}</p>
        </div>
        <div className="text-left md:text-right">
          <p className="text-label-sm text-on-surface-variant">
            Precio estimado
          </p>
          <p className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
            <AnimatedPrice total={estimate.totalCop} />
          </p>
          <p className="text-body-md text-on-surface">
            La instalación está incluida.
          </p>
        </div>
      </div>
      <p aria-live="polite" role="status" className="sr-only">
        {announced}
      </p>
      <ul className="mt-6 space-y-2 border-t border-outline-variant pt-5 text-body-md text-on-surface-variant">
        {estimate.breakdown.map((b) => (
          <li key={b.label} className="flex justify-between gap-4">
            <span>{b.label}</span>
            <span>{formatCop(b.amountCop)}</span>
          </li>
        ))}
      </ul>
      <p className="mt-5 text-body-sm text-on-surface-variant">
        Este valor es un estimado. El precio final se confirma tras una visita
        técnica.
      </p>
    </div>
  );
}
