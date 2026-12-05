import { loadRules, suggestCameras } from '@guardia/pricing';
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
  initialState,
  parseFromQuery,
  type QuoterState,
  quoterReducer,
  serializeToQuery,
} from '../src/components/quoter/state';
import {
  loadStoredQuery,
  saveStoredQuery,
} from '../src/components/quoter/storage';

const rules = loadRules();

describe('quoterReducer', () => {
  it('starts with no kind, recommended level and one camera', () => {
    expect(initialState).toMatchObject({
      kind: null,
      zones: [],
      cameras: 1,
      level: 'estandar',
    });
  });

  it('adjusts cameras to suggestCameras when zones change', () => {
    let s = quoterReducer(initialState, {
      type: 'setProperty',
      property: 'casa',
    });
    s = quoterReducer(s, { type: 'toggleZone', zone: 'patio' });
    expect(s.cameras).toBe(suggestCameras(['patio'], rules));
    s = quoterReducer(s, { type: 'toggleZone', zone: 'entrada' });
    expect(s.zones).toEqual(['patio', 'entrada']);
    expect(s.cameras).toBe(suggestCameras(['patio', 'entrada'], rules));
    s = quoterReducer(s, { type: 'toggleZone', zone: 'patio' });
    expect(s.zones).toEqual(['entrada']);
    expect(s.cameras).toBe(suggestCameras(['entrada'], rules));
  });

  it('stops overwriting cameras once edited by hand, even to the suggested value', () => {
    let s = quoterReducer(initialState, {
      type: 'toggleZone',
      zone: 'entrada',
    });
    s = quoterReducer(s, { type: 'setCameras', cameras: 1 });
    s = quoterReducer(s, { type: 'toggleZone', zone: 'patio' });
    expect(s.cameras).toBe(1);
    s = quoterReducer(s, { type: 'setCameras', cameras: 7 });
    s = quoterReducer(s, { type: 'toggleZone', zone: 'bodega' });
    expect(s.cameras).toBe(7);
  });

  it('clamps manual cameras to the rule limits', () => {
    let s = quoterReducer(initialState, { type: 'setCameras', cameras: 99 });
    expect(s.cameras).toBe(rules.limits.maxCameras);
    s = quoterReducer(s, { type: 'setCameras', cameras: 0 });
    expect(s.cameras).toBe(rules.limits.minCameras);
  });

  it('sets kind, level and municipio', () => {
    let s = quoterReducer(initialState, { type: 'setKind', kind: 'internet' });
    expect(s.kind).toBe('internet');
    s = quoterReducer(s, { type: 'setLevel', level: 'premium' });
    expect(s.level).toBe('premium');
    s = quoterReducer(s, { type: 'setMunicipio', municipio: 'Bello' });
    expect(s.municipio).toBe('Bello');
  });
});

describe('query round trip', () => {
  const full: QuoterState = {
    kind: 'cameras',
    property: 'local',
    zones: ['patio', 'entrada'],
    cameras: 5,
    level: 'premium',
    municipio: 'Medellín',
    camerasTouched: true,
  };

  it('parseFromQuery(serializeToQuery(s)) returns s', () => {
    expect(parseFromQuery(serializeToQuery(full))).toEqual(full);
    const auto: QuoterState = {
      kind: 'cameras',
      property: 'casa',
      zones: ['patio', 'entrada'],
      cameras: suggestCameras(['patio', 'entrada'], rules),
      level: 'estandar',
    };
    expect(parseFromQuery(serializeToQuery(auto))).toEqual(auto);
    expect(parseFromQuery(serializeToQuery(initialState))).toEqual(
      initialState,
    );
  });

  it('uses the documented query keys', () => {
    const q = new URLSearchParams(serializeToQuery(full));
    expect(q.get('tipo')).toBe('camaras');
    expect(q.get('inmueble')).toBe('local');
    expect(q.get('zonas')).toBe('patio,entrada');
    expect(q.get('camaras')).toBe('5');
    expect(q.get('nivel')).toBe('premium');
    expect(q.get('municipio')).toBe('Medellín');
  });

  it('accepts a leading question mark and empty input', () => {
    expect(parseFromQuery('?tipo=camaras&nivel=premium')).toMatchObject({
      kind: 'cameras',
      level: 'premium',
    });
    expect(parseFromQuery('')).toEqual(initialState);
  });

  it('falls back to defaults for invalid values of every param', () => {
    expect(parseFromQuery('nivel=lujo').level).toBe('estandar');
    expect(parseFromQuery('tipo=drones').kind).toBeNull();
    expect(parseFromQuery('inmueble=castillo').property).toBeUndefined();
    expect(parseFromQuery('zonas=patio,nave,patio').zones).toEqual(['patio']);
    expect(parseFromQuery('municipio=Gotham').municipio).toBeUndefined();
    for (const bad of ['abc', '0', '99', '-2', '2.5', '']) {
      const s = parseFromQuery(`zonas=patio&camaras=${bad}`);
      expect(s.cameras).toBe(suggestCameras(['patio'], rules));
      expect(s.camerasTouched).toBeUndefined();
    }
  });

  it('keeps the other town option', () => {
    expect(parseFromQuery('municipio=Otro%20departamento').municipio).toBe(
      'Otro departamento',
    );
  });

  it('never serializes personal data', () => {
    const polluted = {
      ...full,
      name: 'Ana Pérez',
      email: 'ana@example.com',
      phone: '3001234567',
      consent: true,
    } as QuoterState;
    const q = serializeToQuery(polluted);
    for (const secret of [
      'Ana',
      'ana@',
      '3001234567',
      'consent',
      'email',
      'name',
      'phone',
    ]) {
      expect(q).not.toContain(secret);
    }
    expect(parseFromQuery('name=Ana&email=a@b.co&phone=1&consent=1')).toEqual(
      initialState,
    );
  });
});

describe('storage', () => {
  afterEach(() => vi.unstubAllGlobals());

  const stubStorage = (impl: Partial<Storage>) =>
    vi.stubGlobal('window', { localStorage: impl });

  it('round trips the query through localStorage', () => {
    const data = new Map<string, string>();
    stubStorage({
      getItem: (k) => data.get(k) ?? null,
      setItem: (k, v) => void data.set(k, v),
    });
    saveStoredQuery('tipo=camaras&nivel=basico');
    expect(loadStoredQuery()).toBe('tipo=camaras&nivel=basico');
  });

  it('tolerates throwing getItem and setItem', () => {
    stubStorage({
      getItem: () => {
        throw new Error('SecurityError');
      },
      setItem: () => {
        throw new Error('QuotaExceededError');
      },
    });
    expect(loadStoredQuery()).toBe('');
    expect(() => saveStoredQuery('tipo=camaras')).not.toThrow();
  });

  it('tolerates a missing window and corrupt JSON', () => {
    expect(loadStoredQuery()).toBe('');
    expect(() => saveStoredQuery('x')).not.toThrow();
    stubStorage({ getItem: () => '{not json' });
    expect(loadStoredQuery()).toBe('');
    stubStorage({ getItem: () => JSON.stringify({ v: 1, q: 42 }) });
    expect(loadStoredQuery()).toBe('');
    stubStorage({ getItem: () => 'null' });
    expect(loadStoredQuery()).toBe('');
  });

  it('refuses to persist personal data', () => {
    const data = new Map<string, string>();
    stubStorage({ setItem: (k, v) => void data.set(k, v) });
    saveStoredQuery('tipo=camaras&email=a@b.co&name=Ana&phone=3&consent=1');
    const saved = [...data.values()].join();
    expect(saved).not.toMatch(/email|name|phone|consent|a@b\.co/);
  });
});
