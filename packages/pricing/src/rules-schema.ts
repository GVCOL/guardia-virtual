import { z } from 'zod';

const copAmount = z.number().int().nonnegative();
const levelRule = z
  .object({
    installPerCameraCop: copAmount,
  })
  .strict();
// At most 2 decimals, so the percentage used by the algorithm is an exact integer.
const multiplier = z
  .number()
  .positive()
  .refine(
    (n) => Math.abs(n * 100 - Math.round(n * 100)) < 1e-9,
    'max 2 decimals',
  );
const suggested = z.number().int().nonnegative();

export const pricingRulesSchema = z
  .object({
    meta: z
      .object({ version: z.string().min(1), placeholder: z.boolean() })
      .strict(),
    limits: z
      .object({
        minCameras: z.number().int().positive(),
        maxCameras: z.number().int().positive(),
      })
      .strict()
      .refine((l) => l.minCameras <= l.maxCameras),
    pricing: z
      .object({
        minMarginPct: z.number().int().min(0).max(100),
        priceValidDays: z.number().int().min(1).max(30),
        quoteValidDays: z.number().int().min(1).max(30),
      })
      .strict(),
    levels: z
      .object({ basico: levelRule, estandar: levelRule, premium: levelRule })
      .strict(),
    propertyMultiplier: z
      .object({
        casa: multiplier,
        local: multiplier,
        bodega: multiplier,
        edificio: multiplier,
      })
      .strict(),
    suggestedCamerasByZone: z
      .object({
        entrada: suggested,
        patio: suggested,
        parqueadero: suggested,
        caja: suggested,
        bodega: suggested,
        pasillo: suggested,
      })
      .strict(),
  })
  .strict();

export type PricingRules = z.infer<typeof pricingRulesSchema>;
