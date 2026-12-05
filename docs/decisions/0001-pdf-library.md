# 0001. Librería de PDF para la cotización

Estado: aceptada (2026-12-05)

## Decisión

Usar **Dompdf 3.1.6** (`dompdf/dompdf`, publicada el 2026-07-20) para generar el PDF de la cotización en `apps/api`.

## Contexto y método

Prueba descartable (borrada tras la medición) con PHP 8.3 (imagen `guardia-api-php:8.3`), `memory_limit=128M`, hoja carta. Se generó la misma cotización a partir de `CameraEstimator` con el caso de 16 cámaras de `packages/pricing/fixtures/cameras-cases.json` (total 8.910.000 COP): encabezado con logo (`logo-ojo-rojo-sin-eslogan.jpg`), paleta de `docs/design/DESIGN-light.md`, tabla de resumen, total destacado y tabla de detalle de 16 cámaras. Mediana de 7 generaciones en un mismo proceso.

Supuestos: la maqueta `cotizacion_en_pdf_hoja_carta_guardia_virtual` no existe en el repo, así que la fidelidad se juzgó contra la marca y la paleta. `docs/hosting-capabilities.md` no fija `memory_limit` ni `max_execution_time` (solo pide >= 60 s de tiempo de ejecución para el correo); se asumió 128M. Extensiones del hosting: mbstring, gd, xml, zip, curl (se deben confirmar en PHP Selector). La imagen local no trae gd; ambas librerías manejaron el JPEG sin gd.

## Versiones fijadas

| Paquete | Versión | Publicada |
|---|---|---|
| dompdf/dompdf | 3.1.6 | 2026-07-20 |
| dompdf/php-font-lib | 1.0.2 | (dependencia) |
| dompdf/php-svg-lib | 1.0.2 | (dependencia) |
| masterminds/html5 | 2.12.0 | (dependencia) |
| sabberworm/php-css-parser | 9.5.0 | (dependencia) |
| tecnickcom/tcpdf (comparada) | 6.11.4 | 2026-08-28 |

La serie 7.x de TCPDF (7.0.29, publicada hoy) es una reescritura sobre `tc-lib-pdf`, muy reciente y con API distinta; se descartó y se probó la 6.x estable. Todas las versiones tienen más de 7 días.

## Resultados

| | Dompdf 3.1.6 | TCPDF 6.11.4 |
|---|---|---|
| Tiempo, 16 cámaras (mediana) | 64 ms | 35 ms |
| Tiempo, 60 filas (mediana) | 113 ms | 69 ms |
| Memoria pico, 16 cámaras | 30 MB (21,8 MB usados) | 18 MB (13,3 MB usados) |
| Memoria pico, 60 filas | 44 MB | 20 MB |
| Tamaño del PDF (16 / 60 filas) | 165 / 169 KB | 245 / 251 KB |
| Páginas con 16 cámaras / 60 filas | 1 / 3 | 1 / 3 |
| Paquetes instalados | 5 | 1 |
| Tamaño de `vendor/` | 11 MB (327 archivos) | 27 MB (228 archivos) |
| Licencia | LGPL-2.1 (php-svg-lib LGPL-3.0; resto MIT) | LGPL-3.0-or-later |
| `composer audit` | sin avisos | sin avisos |

Ambas caben holgadamente en 128 MB y muy por debajo de 30 s.

Fidelidad: ambas muestran bien tildes, eñes y símbolos (`ñ`, `ó`, `¿`, `N.º`), el logo y los colores de marca; ambas repiten el encabezado de la tabla al saltar de página y no parten filas (Dompdf con `thead`/`page-break-inside: avoid`; TCPDF con `nobr`). Dompdf logra un resultado más cercano al CSS de diseño (filas con cebra, espaciado); en TCPDF el HTML admite poco CSS y las observaciones largas se parten en dos líneas.

## Razón

El rendimiento de ambas es irrelevante para una cotización por petición; la diferencia está en el mantenimiento. Dompdf permite escribir la plantilla en HTML/CSS, coherente con `apps/api/templates` y con la paleta de diseño, y su fidelidad visual fue igual o mejor. Costo aceptado: más memoria (30 a 44 MB) y 5 paquetes en lugar de 1.

## Consecuencias

- T2 debe añadir `dompdf/dompdf` a `apps/api/composer.json` con versión exacta (`3.1.6`, sin `^`) y actualizar `composer.lock`, además de fijar la plataforma PHP 8.3.
- Requiere las extensiones `mbstring`, `xml` (dom) y, para PNG, `gd`; confirmarlas en PHP Selector.
- Usar fuente incluida (DejaVu Sans) para tildes; incrustar el logo como data URI y deshabilitar el acceso remoto de Dompdf (`isRemoteEnabled` en falso).
- Escapar todo dato de usuario antes de insertarlo en el HTML.
- Si Dompdf se actualiza, revisar `composer audit` y respetar la antigüedad mínima de un día (preferible siete).
