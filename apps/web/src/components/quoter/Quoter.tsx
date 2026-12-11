'use client';

import {
  estimateCameras,
  type Level,
  type PriceMap,
  suggestCameras,
} from '@guardia/pricing';
import { useEffect, useMemo, useReducer, useRef, useState } from 'react';
import { trackEvent } from '../../lib/analytics';
import type { QuoteResponse } from '../../lib/api';
import { ContactStep } from './ContactStep';
import { FallbackActions } from './FallbackActions';
import { LevelStep } from './LevelStep';
import { PriceChip, PriceSummary } from './LivePrice';
import { LEVEL_LABELS, PROPERTY_LABELS } from './labels';
import { InternetSoon, ProductFilter } from './ProductFilter';
import { PropertyStep } from './PropertyStep';
import { StepNav } from './StepNav';
import { Stepper } from './Stepper';
import { SuccessView } from './SuccessView';
import {
  getRules,
  initialState,
  parseFromQuery,
  type QuoterState,
  quoterReducer,
  serializeToQuery,
} from './state';
import { loadStoredQuery, saveStoredQuery } from './storage';
import { usePrices } from './usePrices';
import { ZonesStep } from './ZonesStep';

type Done = Extract<QuoteResponse, { status: 'ok' }>;

/** Marker string used to verify the quoter is absent from the default bundle. */
export const QUOTER_MARKER = 'gv-quoter-flow-v1';

type Step = 0 | 1 | 2 | 3 | 4;

const TITLES: Record<Step, [string, string]> = {
  0: [
    '¿Qué desea cotizar?',
    'La instalación siempre está incluida. Atendemos únicamente en Antioquia.',
  ],
  1: [
    '¿Qué desea proteger?',
    'Elija el tipo de inmueble para calcular su sistema de seguridad.',
  ],
  2: [
    '¿Qué zonas desea vigilar?',
    'Elija una o más zonas. Calculamos las cámaras sugeridas por zona.',
  ],
  3: [
    '¿Qué nivel de equipo necesita?',
    'Elija la calidad de imagen y cobertura que mejor se ajusta a sus necesidades.',
  ],
  4: [
    'Su cotización estimada',
    'Déjenos sus datos y le enviamos la cotización en PDF.',
  ],
};

/** First step the saved choices have not completed yet. */
function firstOpenStep(s: {
  kind: string | null;
  property?: string;
  zones: unknown[];
}): Step {
  if (s.kind !== 'cameras') return 0;
  if (!s.property) return 1;
  if (s.zones.length === 0) return 2;
  return 3;
}

function estimateForLevel(
  state: QuoterState,
  level: Level,
  prices: PriceMap | null,
) {
  if (
    !prices ||
    state.kind !== 'cameras' ||
    !state.property ||
    state.zones.length === 0
  )
    return null;
  try {
    return estimateCameras(
      {
        property: state.property,
        zones: state.zones,
        cameras: state.cameras,
        level,
      },
      getRules(),
      prices,
    );
  } catch {
    return null;
  }
}

export function Quoter() {
  const [state, dispatch] = useReducer(quoterReducer, initialState);
  const [hydrated, setHydrated] = useState(false);
  const [step, setStep] = useState<Step>(0);
  const [done, setDone] = useState<Done | null>(null);
  const [prices, setPrices] = usePrices();
  const unit = prices.state === 'ready' ? prices.prices : null;
  const titleRef = useRef<HTMLHeadingElement>(null);
  const moved = useRef(false);

  // The URL is the source of truth; localStorage only fills in an empty URL.
  useEffect(() => {
    const fromUrl = window.location.search;
    const hasUrl = new URLSearchParams(fromUrl).size > 0;
    const query = hasUrl ? fromUrl : loadStoredQuery();
    const restored = parseFromQuery(query);
    dispatch({ type: 'hydrate', state: restored });
    setStep(firstOpenStep(restored));
    setHydrated(true);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    const query = serializeToQuery(state);
    const url = `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`;
    window.history.replaceState(window.history.state, '', url);
    saveStoredQuery(query);
  }, [state, hydrated]);

  // Move focus to the new step title, but never on first load.
  // biome-ignore lint/correctness/useExhaustiveDependencies: step and done are the triggers
  useEffect(() => {
    if (!moved.current || done) return;
    titleRef.current?.focus();
  }, [step, done]);

  const go = (next: Step) => {
    moved.current = true;
    setStep(next);
    if (next >= 2) trackEvent(`cotizador_paso_${next}` as 'cotizador_paso_2');
    window.scrollTo({ top: 0 });
  };

  const suggested = suggestCameras(state.zones, getRules());
  const estimate = useMemo(
    () => estimateForLevel(state, state.level, unit),
    [state, unit],
  );
  const totals = useMemo(() => {
    const t: Partial<Record<Level, number>> = {};
    for (const l of Object.keys(getRules().levels) as Level[]) {
      const e = estimateForLevel(state, l, unit);
      if (e) t[l] = e.totalCop;
    }
    return t;
  }, [state, unit]);
  const pricesDown =
    prices.state === 'unavailable' && state.kind === 'cameras' && step >= 2;
  const pricesLoading =
    prices.state === 'loading' && state.kind === 'cameras' && step >= 2;

  const [title, subtitle] = done
    ? ['Cotización enviada', '']
    : TITLES[step === 1 && state.kind === 'internet' ? 0 : step];
  const cameraStep = state.kind === 'cameras' && step >= 1;

  return (
    <div data-quoter={QUOTER_MARKER} className="mx-auto max-w-5xl">
      {!done && cameraStep && (
        <div className="mx-auto max-w-3xl">
          <Stepper current={step as 1 | 2 | 3 | 4} />
        </div>
      )}
      <div className="mt-8 text-center">
        <h1
          ref={titleRef}
          tabIndex={-1}
          className="text-headline-lg-mobile text-on-surface outline-none md:text-headline-lg"
        >
          {title}
        </h1>
        {subtitle && (
          <p className="mx-auto mt-3 max-w-2xl text-body-lg text-on-surface-variant">
            {subtitle}
          </p>
        )}
      </div>

      {done && state.property ? (
        <div className="mx-auto mt-8 max-w-3xl">
          <SuccessView
            estimate={done.estimate}
            notified={done.notified}
            property={state.property}
            zones={state.zones}
            cameras={state.cameras}
            level={state.level}
          />
        </div>
      ) : pricesLoading ? (
        <p
          role="status"
          className="mx-auto mt-10 max-w-2xl text-center text-body-md text-on-surface-variant"
        >
          Cargando precios…
        </p>
      ) : pricesDown ? (
        <div
          role="status"
          className="mx-auto mt-10 max-w-2xl rounded-lg border border-outline-variant bg-surface-container-low p-6 text-center"
        >
          <p className="text-headline-sm text-on-surface">
            Los precios se están actualizando
          </p>
          <p className="mt-2 text-body-md text-on-surface-variant">
            Ahora mismo no podemos calcular su cotización en línea. Escríbanos
            por WhatsApp y le cotizamos enseguida.
          </p>
          <div className="mt-4">
            <FallbackActions message="Hola, quiero cotizar cámaras de seguridad." />
          </div>
          <StepNav nextLabel="" onBack={() => go(1)} />
        </div>
      ) : (
        <div key={step} className="step-in mt-10">
          {step === 0 && (
            <>
              {/* Cameras is shown selected from the start, but the saved state stays
                  empty until the user continues: ?tipo=camaras skips this step. */}
              <ProductFilter
                kind={state.kind ?? 'cameras'}
                onChange={(kind) => dispatch({ type: 'setKind', kind })}
              />
              <StepNav
                nextLabel={
                  state.kind === 'internet'
                    ? 'Continuar'
                    : 'Continuar a inmueble'
                }
                onNext={() => {
                  if (!state.kind)
                    dispatch({ type: 'setKind', kind: 'cameras' });
                  go(1);
                }}
              />
            </>
          )}
          {step === 1 && state.kind === 'internet' && (
            <>
              <div className="mx-auto max-w-2xl">
                <InternetSoon />
              </div>
              <StepNav nextLabel="" onBack={() => go(0)} />
            </>
          )}
          {step === 1 && state.kind === 'cameras' && (
            <>
              <PropertyStep
                property={state.property}
                onChange={(property) =>
                  dispatch({ type: 'setProperty', property })
                }
              />
              <StepNav
                nextLabel="Continuar a zonas"
                missing={
                  state.property ? undefined : 'Elija un tipo de inmueble.'
                }
                onBack={() => go(0)}
                onNext={() => go(2)}
              />
            </>
          )}
          {step === 2 && (
            <>
              <ZonesStep
                zones={state.zones}
                cameras={state.cameras}
                suggested={suggested}
                touched={Boolean(state.camerasTouched)}
                onToggle={(zone) => dispatch({ type: 'toggleZone', zone })}
                onCameras={(cameras) =>
                  dispatch({ type: 'setCameras', cameras })
                }
              />
              <StepNav
                nextLabel="Continuar"
                missing={
                  state.zones.length > 0
                    ? undefined
                    : 'Elija al menos una zona.'
                }
                aside={estimate && <PriceChip estimate={estimate} />}
                onBack={() => go(1)}
                onNext={() => go(3)}
              />
            </>
          )}
          {step === 3 && (
            <>
              <LevelStep
                level={state.level}
                totals={totals}
                onChange={(level) => dispatch({ type: 'setLevel', level })}
              />
              <StepNav
                nextLabel="Continuar al resumen"
                aside={estimate && <PriceChip estimate={estimate} />}
                onBack={() => go(2)}
                onNext={() => go(4)}
              />
            </>
          )}
          {step === 4 && estimate && state.property && (
            <div className="mx-auto max-w-3xl space-y-6">
              <PriceSummary
                estimate={estimate}
                title={`Nivel ${LEVEL_LABELS[state.level]}`}
                subtitle={`${PROPERTY_LABELS[state.property]} - ${state.cameras} ${state.cameras === 1 ? 'cámara' : 'cámaras'}`}
              />
              <ContactStep
                state={state}
                onMunicipio={(municipio) =>
                  dispatch({ type: 'setMunicipio', municipio })
                }
                snapshotId={prices.state === 'ready' ? prices.snapshotId : 0}
                onPricesChanged={(next) =>
                  setPrices({
                    state: 'ready',
                    snapshotId: next.snapshotId,
                    prices: next.prices,
                  })
                }
                onSuccess={(result) => {
                  trackEvent('cotizacion_enviada');
                  setDone(result);
                }}
              />
              <StepNav nextLabel="" onBack={() => go(3)} />
            </div>
          )}
        </div>
      )}
    </div>
  );
}
