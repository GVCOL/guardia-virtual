export type PropertyType = 'casa' | 'local' | 'bodega' | 'edificio';
export type Level = 'basico' | 'estandar' | 'premium';
export type ZoneId =
  | 'entrada'
  | 'patio'
  | 'parqueadero'
  | 'caja'
  | 'bodega'
  | 'pasillo';

export interface CameraQuoteInput {
  property: PropertyType;
  zones: ZoneId[];
  cameras: number;
  level: Level;
}

export interface Estimate {
  totalCop: number;
  breakdown: { label: string; amountCop: number }[];
  rulesVersion: string;
}

export type QuoteInputErrorCode =
  | 'cameras_out_of_range'
  | 'zones_empty'
  | 'unknown_level'
  | 'unknown_property'
  | 'unknown_zone'
  | 'prices_invalid';
