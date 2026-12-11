# Catalogo de precios reales

Precios tomados de cotizaciones reales de Guardia Virtual. Los PDFs originales estan en `/cotizaciones` (raiz del repo de trabajo).

- `items.json`: un producto o servicio por entrada (`id` unico en minusculas con guiones, categoria, nombre, unidad, marca y referencia).
- `quotes/*.json`: una cotizacion por archivo, con sus lineas (`item`, `qty`, `unitCop`). El historial de precios de cada item se deriva de aqui; no se duplican precios.

## Agregar una cotizacion nueva

1. Copiar el PDF a `/cotizaciones`.
2. Agregar los items nuevos a `items.json` (reutilizar el `id` si el producto ya existe).
3. Crear `quotes/AAAA-MM-DD-cliente.json` con `totalCop` igual al total impreso.
4. Registrar el archivo en `src/catalog.ts` (lista `rawQuotes`).
5. `pnpm test`: verifica esquema, items desconocidos y que las lineas sumen el total (salvo que haya `totalNote`).

## Notas

- Los codigos de referencia no son unicos (por ejemplo `CPGV`, `UTPC6GV`); por eso cada item tiene su propio `id`.
- Unidades distintas del mismo concepto son items distintos (neopreno por rollo vs por metro; accesorios por unidad vs global).
- La instalacion varia por alcance: ver `note` en cada linea (camaras incluidas).
- Portal de Santa Fe: el PDF imprime 10.498.000 pero omite la instalacion; las lineas suman 15.998.000.
- Estos son precios de venta al cliente, no costo de proveedor.
