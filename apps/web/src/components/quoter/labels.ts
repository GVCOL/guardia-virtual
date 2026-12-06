import type { Level, PropertyType, ZoneId } from '@guardia/pricing';

export const PROPERTY_LABELS: Record<PropertyType, string> = {
  casa: 'Casa',
  local: 'Local comercial',
  bodega: 'Bodega',
  edificio: 'Edificio',
};

export const ZONE_LABELS: Record<ZoneId, string> = {
  entrada: 'Entrada',
  patio: 'Patio',
  parqueadero: 'Parqueadero',
  caja: 'Caja',
  bodega: 'Bodega',
  pasillo: 'Pasillo',
};

export const LEVEL_LABELS: Record<Level, string> = {
  basico: 'Básico',
  estandar: 'Estándar',
  premium: 'Premium',
};

export const LEVEL_HINTS: Record<Level, string> = {
  basico: 'Lo esencial para vigilar lo importante.',
  estandar: 'El equilibrio entre calidad de imagen y costo.',
  premium: 'La mejor imagen y mayor cobertura.',
};

export const PROPERTY_HINTS: Record<PropertyType, string> = {
  casa: 'Casas y fincas familiares',
  local: 'Comercios y atención al público',
  bodega: 'Bodegas y centros de almacenamiento',
  edificio: 'Edificios y conjuntos residenciales',
};

export const PROPERTY_ORDER = Object.keys(PROPERTY_LABELS) as PropertyType[];
export const ZONE_ORDER = Object.keys(ZONE_LABELS) as ZoneId[];
export const LEVEL_ORDER = Object.keys(LEVEL_LABELS) as Level[];

/** Plain-text summary for WhatsApp messages (no personal data). */
export function summaryMessage(s: {
  property?: PropertyType;
  zones: ZoneId[];
  cameras: number;
  level: Level;
}): string {
  const parts = ['Hola, quiero cotizar cámaras de seguridad.'];
  if (s.property) parts.push(`Inmueble: ${PROPERTY_LABELS[s.property]}.`);
  if (s.zones.length)
    parts.push(`Zonas: ${s.zones.map((z) => ZONE_LABELS[z]).join(', ')}.`);
  parts.push(`Cámaras: ${s.cameras}. Nivel: ${LEVEL_LABELS[s.level]}.`);
  return parts.join(' ');
}
