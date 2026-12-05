import municipiosJson from '../data/antioquia-municipios.json';
import rulesJson from '../rules/cameras.json';
import { type PricingRules, pricingRulesSchema } from './rules-schema';
import type {
  CameraQuoteInput,
  Estimate,
  QuoteInputErrorCode,
  ZoneId,
} from './types';

export class QuoteInputError extends Error {
  readonly code: QuoteInputErrorCode;
  constructor(code: QuoteInputErrorCode, message?: string) {
    super(message ?? code);
    this.name = 'QuoteInputError';
    this.code = code;
  }
}

export const antioquiaMunicipios: string[] = municipiosJson;

export function loadRules(): PricingRules {
  return pricingRulesSchema.parse(rulesJson);
}

const has = (o: object, k: unknown): boolean =>
  typeof k === 'string' && Object.hasOwn(o, k);

export function estimateCameras(
  input: CameraQuoteInput,
  rules: PricingRules,
): Estimate {
  const { property, zones, cameras, level } = input as unknown as Record<
    string,
    unknown
  >;
  if (!has(rules.propertyMultiplier, property))
    throw new QuoteInputError('unknown_property');
  if (!has(rules.levels, level)) throw new QuoteInputError('unknown_level');
  if (!Array.isArray(zones) || zones.length === 0)
    throw new QuoteInputError('zones_empty');
  if (!zones.every((z) => has(rules.suggestedCamerasByZone, z)))
    throw new QuoteInputError('unknown_zone');
  const { minCameras, maxCameras } = rules.limits;
  if (
    !Number.isInteger(cameras) ||
    (cameras as number) < minCameras ||
    (cameras as number) > maxCameras
  )
    throw new QuoteInputError('cameras_out_of_range');

  const n = cameras as number;
  const lv = rules.levels[level as keyof PricingRules['levels']];
  const pct = Math.round(
    rules.propertyMultiplier[
      property as keyof PricingRules['propertyMultiplier']
    ] * 100,
  );
  const subtotal = n * (lv.cameraUnitCop + lv.installPerCameraCop);
  // Integer math: (subtotal * pct / 100 + recorder) rounded up to a multiple of 1000.
  const totalCop =
    Math.ceil((subtotal * pct + lv.recorderBaseCop * 100) / 100_000) * 1000;
  const equipment = Math.floor((n * lv.cameraUnitCop * pct) / 100);
  const recorder = lv.recorderBaseCop;
  return {
    totalCop,
    breakdown: [
      { label: 'Cámaras y equipos', amountCop: equipment },
      {
        label: 'Instalación (incluida)',
        amountCop: totalCop - equipment - recorder,
      },
      { label: 'Grabador', amountCop: recorder },
    ],
    rulesVersion: rules.meta.version,
  };
}

export function suggestCameras(zones: ZoneId[], rules: PricingRules): number {
  const sum = zones.reduce(
    (s, z) => s + (rules.suggestedCamerasByZone[z] ?? 0),
    0,
  );
  return Math.min(
    rules.limits.maxCameras,
    Math.max(rules.limits.minCameras, sum),
  );
}
