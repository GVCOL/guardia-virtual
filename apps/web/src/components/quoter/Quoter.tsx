'use client';

import { estimateCameras, suggestCameras } from '@guardia/pricing';
import { useEffect, useMemo, useReducer, useState } from 'react';
import type { QuoteResponse } from '../../lib/api';
import { ContactStep } from './ContactStep';
import { LevelStep } from './LevelStep';
import { LivePrice } from './LivePrice';
import { InternetSoon, ProductFilter } from './ProductFilter';
import { PropertyStep } from './PropertyStep';
import { SuccessView } from './SuccessView';
import {
  getRules,
  initialState,
  parseFromQuery,
  quoterReducer,
  serializeToQuery,
} from './state';
import { loadStoredQuery, saveStoredQuery } from './storage';
import { ZonesStep } from './ZonesStep';

type Done = Extract<QuoteResponse, { status: 'ok' }>;

/** Marker string used to verify the quoter is absent from the default bundle. */
export const QUOTER_MARKER = 'gv-quoter-flow-v1';

export function Quoter() {
  const [state, dispatch] = useReducer(quoterReducer, initialState);
  const [hydrated, setHydrated] = useState(false);
  const [contactOpen, setContactOpen] = useState(false);
  const [done, setDone] = useState<Done | null>(null);

  // The URL is the source of truth; localStorage only fills in an empty URL.
  useEffect(() => {
    const fromUrl = window.location.search;
    const hasUrl = new URLSearchParams(fromUrl).size > 0;
    const query = hasUrl ? fromUrl : loadStoredQuery();
    dispatch({ type: 'hydrate', state: parseFromQuery(query) });
    setHydrated(true);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    const query = serializeToQuery(state);
    const url = `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`;
    window.history.replaceState(window.history.state, '', url);
    saveStoredQuery(query);
  }, [state, hydrated]);

  useEffect(() => {
    if (contactOpen) document.getElementById('contact-title')?.focus();
  }, [contactOpen]);

  const rules = getRules();
  const suggested = suggestCameras(state.zones, rules);
  const estimate = useMemo(() => {
    if (state.kind !== 'cameras' || !state.property || state.zones.length === 0)
      return null;
    try {
      return estimateCameras(
        {
          property: state.property,
          zones: state.zones,
          cameras: state.cameras,
          level: state.level,
        },
        rules,
      );
    } catch {
      return null;
    }
  }, [state, rules]);

  return (
    <div data-quoter={QUOTER_MARKER}>
      <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
        Cotiza tu sistema de cámaras
      </h1>
      <p className="mt-3 max-w-2xl text-body-lg text-on-surface-variant">
        La instalación siempre está incluida. Atendemos únicamente en Antioquia.
      </p>

      {done && state.property ? (
        <div className="mt-8 max-w-3xl">
          <SuccessView
            estimate={done.estimate}
            notified={done.notified}
            property={state.property}
            zones={state.zones}
            cameras={state.cameras}
            level={state.level}
          />
        </div>
      ) : (
        <div className="mt-8 grid gap-8 md:grid-cols-[minmax(0,1fr)_22rem] md:items-start">
          <div className="min-w-0 space-y-8">
            <ProductFilter
              kind={state.kind}
              onChange={(kind) => dispatch({ type: 'setKind', kind })}
            />
            {state.kind === 'internet' && <InternetSoon />}
            {state.kind === 'cameras' && (
              <>
                <PropertyStep
                  property={state.property}
                  onChange={(property) =>
                    dispatch({ type: 'setProperty', property })
                  }
                />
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
                <LevelStep
                  level={state.level}
                  onChange={(level) => dispatch({ type: 'setLevel', level })}
                />
                {contactOpen && estimate && (
                  <ContactStep
                    state={state}
                    onMunicipio={(municipio) =>
                      dispatch({ type: 'setMunicipio', municipio })
                    }
                    onSuccess={setDone}
                  />
                )}
              </>
            )}
          </div>
          {state.kind === 'cameras' && (
            <aside
              aria-label="Resumen de precio"
              className="min-w-0 md:sticky md:top-24"
            >
              {estimate ? (
                <LivePrice
                  estimate={estimate}
                  sending={false}
                  onSend={() => setContactOpen(true)}
                />
              ) : (
                <div className="rounded-lg border border-outline-variant bg-surface-container-low p-6">
                  <p className="text-body-md text-on-surface-variant">
                    Elige el tipo de inmueble y al menos una zona para ver tu
                    precio estimado.
                  </p>
                </div>
              )}
            </aside>
          )}
        </div>
      )}
    </div>
  );
}
