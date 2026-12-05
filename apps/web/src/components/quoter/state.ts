import {
  antioquiaMunicipios,
  type Level,
  loadRules,
  type PricingRules,
  type PropertyType,
  suggestCameras,
  type ZoneId,
} from '@guardia/pricing';

export type QuoterKind = 'cameras' | 'internet';

export type QuoterState = {
  kind: QuoterKind | null;
  property?: PropertyType;
  zones: ZoneId[];
  cameras: number;
  level: Level;
  municipio?: string;
  /** Set once the user edits the camera count by hand; stops auto-suggestion. */
  camerasTouched?: true;
};

export type QuoterAction =
  | { type: 'setKind'; kind: QuoterKind | null }
  | { type: 'setProperty'; property: PropertyType }
  | { type: 'toggleZone'; zone: ZoneId }
  | { type: 'setCameras'; cameras: number }
  | { type: 'setLevel'; level: Level }
  | { type: 'setMunicipio'; municipio: string | undefined }
  | { type: 'hydrate'; state: QuoterState };

export const OTHER_DEPARTMENT = 'Otro departamento';
export const DEFAULT_LEVEL: Level = 'estandar';
export const QUERY_KEYS = [
  'tipo',
  'inmueble',
  'zonas',
  'camaras',
  'nivel',
  'municipio',
] as const;

const KIND_QUERY: Record<QuoterKind, string> = {
  cameras: 'camaras',
  internet: 'internet',
};

let cachedRules: PricingRules | undefined;
export function getRules(): PricingRules {
  cachedRules ??= loadRules();
  return cachedRules;
}

export const initialState: QuoterState = {
  kind: null,
  zones: [],
  cameras: getRules().limits.minCameras,
  level: DEFAULT_LEVEL,
};

const clamp = (n: number) => {
  const { minCameras, maxCameras } = getRules().limits;
  return Math.min(maxCameras, Math.max(minCameras, Math.trunc(n)));
};

export function quoterReducer(
  state: QuoterState,
  action: QuoterAction,
): QuoterState {
  switch (action.type) {
    case 'hydrate':
      return action.state;
    case 'setKind':
      return { ...state, kind: action.kind };
    case 'setProperty':
      return { ...state, property: action.property };
    case 'toggleZone': {
      const zones = state.zones.includes(action.zone)
        ? state.zones.filter((z) => z !== action.zone)
        : [...state.zones, action.zone];
      return {
        ...state,
        zones,
        cameras: state.camerasTouched
          ? state.cameras
          : suggestCameras(zones, getRules()),
      };
    }
    case 'setCameras':
      return {
        ...state,
        cameras: clamp(action.cameras),
        camerasTouched: true,
      };
    case 'setLevel':
      return { ...state, level: action.level };
    case 'setMunicipio':
      return { ...state, municipio: action.municipio };
  }
}

/** Only non-personal choices are serialized: never name, email, phone or consent. */
export function serializeToQuery(state: QuoterState): string {
  const q = new URLSearchParams();
  if (state.kind) q.set('tipo', KIND_QUERY[state.kind]);
  if (state.property) q.set('inmueble', state.property);
  if (state.zones.length > 0) q.set('zonas', state.zones.join(','));
  if (state.zones.length > 0 || state.camerasTouched)
    q.set('camaras', String(state.cameras));
  if (state.level !== DEFAULT_LEVEL) q.set('nivel', state.level);
  if (state.municipio) q.set('municipio', state.municipio);
  return q.toString();
}

const has = (o: object, k: string) => Object.hasOwn(o, k);

/** Invalid or unknown values silently fall back to their defaults. */
export function parseFromQuery(search: string): QuoterState {
  const rules = getRules();
  const q = new URLSearchParams(search.replace(/^\?/, ''));
  const state: QuoterState = { ...initialState, zones: [] };

  const tipo = q.get('tipo');
  const kind = (Object.keys(KIND_QUERY) as QuoterKind[]).find(
    (k) => KIND_QUERY[k] === tipo,
  );
  if (kind) state.kind = kind;

  const inmueble = q.get('inmueble');
  if (inmueble && has(rules.propertyMultiplier, inmueble))
    state.property = inmueble as PropertyType;

  const zones: ZoneId[] = [];
  for (const z of (q.get('zonas') ?? '').split(',')) {
    if (has(rules.suggestedCamerasByZone, z) && !zones.includes(z as ZoneId))
      zones.push(z as ZoneId);
  }
  state.zones = zones;
  state.cameras = suggestCameras(zones, rules);

  const raw = q.get('camaras');
  if (raw && /^\d+$/.test(raw)) {
    const n = Number(raw);
    if (
      n >= rules.limits.minCameras &&
      n <= rules.limits.maxCameras &&
      n !== state.cameras
    ) {
      state.cameras = n;
      state.camerasTouched = true;
    }
  }

  const nivel = q.get('nivel');
  if (nivel && has(rules.levels, nivel)) state.level = nivel as Level;

  const municipio = q.get('municipio')?.normalize('NFC');
  if (
    municipio &&
    (municipio === OTHER_DEPARTMENT || antioquiaMunicipios.includes(municipio))
  )
    state.municipio = municipio;

  return state;
}
