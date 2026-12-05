'use client';

import type { Estimate } from '@guardia/pricing';
import { animate, useReducedMotion } from 'motion/react';
import { useEffect, useRef, useState } from 'react';
import { formatCop } from '../../lib/format';

function AnimatedPrice({ total }: { total: number }) {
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

type Props = { estimate: Estimate; onSend: () => void; sending: boolean };

export function LivePrice({ estimate, onSend, sending }: Props) {
  const total = estimate.totalCop;
  // Politely announce the settled price, not every frame of the animation.
  const [announced, setAnnounced] = useState('');
  useEffect(() => {
    const t = setTimeout(
      () => setAnnounced(`Precio estimado: ${formatCop(total)}`),
      500,
    );
    return () => clearTimeout(t);
  }, [total]);

  return (
    <div className="rounded-lg border border-outline-variant bg-surface-container-low p-6">
      <p className="text-label-md text-on-surface-variant">Precio estimado</p>
      <p className="mt-1 text-headline-lg-mobile text-primary md:text-headline-lg">
        <AnimatedPrice total={total} />
      </p>
      <p aria-live="polite" role="status" className="sr-only">
        {announced}
      </p>
      <p className="mt-2 text-body-md text-on-surface">
        La instalación está incluida.
      </p>
      <ul className="mt-4 space-y-1 border-t border-outline-variant pt-4 text-body-sm text-on-surface-variant">
        {estimate.breakdown.map((b) => (
          <li key={b.label} className="flex justify-between gap-4">
            <span>{b.label}</span>
            <span>{formatCop(b.amountCop)}</span>
          </li>
        ))}
      </ul>
      <p className="mt-4 text-body-sm text-on-surface-variant">
        Este valor es un estimado. El precio final se confirma tras una visita
        técnica.
      </p>
      <button
        type="button"
        onClick={onSend}
        disabled={sending}
        className="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-full bg-primary-container px-6 py-3 text-label-md text-on-primary hover:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
      >
        Enviarme esta cotización
      </button>
    </div>
  );
}
