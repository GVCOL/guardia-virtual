# 0001. Librería de PDF para la cotización

Estado: aceptada (2026-12-05)

## Decisión

Usar **Dompdf 3.1.6** (`dompdf/dompdf`, publicada el 2026-07-20) para generar el PDF de la cotización en `apps/api`.

## Contexto y método

Prueba descartable (borrada tras la medición) con PHP 8.3 (imagen `guardia-api-php:8.3`), `memory_limit=128M`, hoja carta. Se generó la misma cotización a partir de `CameraEstimator` con el caso de 16 cámaras de `packages/pricing/fixtures/cameras-cases.json` (total 8.910.000 COP): encabezado con logo (`logo-ojo-rojo-sin-eslogan.jpg`), paleta de `docs/design/DESIGN-light.md`, tabla de resumen, total destacado y tabla de detalle de 16 cámaras. Mediana de 7 generaciones en un mismo proceso. Las cifras de memoria son el pico acumulado del proceso tras esas 7 generaciones (`memory_get_peak_usage`), no de una sola generación; el pico de una sola petición es igual o menor.

Supuestos: la maqueta `cotizacion_en_pdf_hoja_carta_guardia_virtual` no existe en el repo, así que la fidelidad se juzgó contra la marca y la paleta. `docs/hosting-capabilities.md` no fija `memory_limit` ni `max_execution_time` (solo pide >= 60 s de tiempo de ejecución para el correo); se asumió 128M. Extensiones del hosting: mbstring, gd, xml, zip, curl (se deben confirmar en PHP Selector). La imagen local no trae gd; ambas librerías manejaron el logo JPEG sin gd. Dompdf necesita gd para imágenes PNG (y su manejo de transparencias); el SVG lo resuelve php-svg-lib sin gd. Como el logo es JPEG, gd no es obligatorio hoy, pero conviene activarlo.

## Versiones fijadas

| Paquete | Versión | Publicada |
|---|---|---|
| dompdf/dompdf | 3.1.6 | 2026-07-20 |
| dompdf/php-font-lib | 1.0.2 | 2026-01-20 |
| dompdf/php-svg-lib | 1.0.2 | 2026-01-02 |
| masterminds/html5 | 2.12.0 | 2026-10-25 |
| sabberworm/php-css-parser | 9.5.0 | 2026-09-20 |
| tecnickcom/tcpdf (comparada) | 6.11.4 | 2026-08-28 |

La serie 7.x de TCPDF (7.0.29, publicada hoy) es una reescritura sobre `tc-lib-pdf`, muy reciente y con API distinta; se descartó y se probó la 6.x estable. Fechas de las dependencias consultadas en Packagist. Todas las versiones tienen más de 7 días (la más reciente, masterminds/html5, tiene unas cinco semanas).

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

Ambas caben holgadamente en 128 MB y muy por debajo de 30 s. Si el límite del hosting fuera menor, diseñar con el pico medido de Dompdf, 44 MB (caso de 60 filas): si `memory_limit` es inferior a 64M, pedir 128M al proveedor o reducir el PDF (menos filas o imágenes) antes del lanzamiento.

Fidelidad: ambas muestran bien tildes, eñes y símbolos (`ñ`, `ó`, `¿`, `N.º`), el logo y los colores de marca; ambas repiten el encabezado de la tabla al saltar de página y no parten filas (Dompdf con `thead`/`page-break-inside: avoid`; TCPDF con `nobr`). Dompdf logra un resultado más cercano al CSS de diseño (filas con cebra, espaciado); en TCPDF el HTML admite poco CSS y las observaciones largas se parten en dos líneas.

## Razón

El rendimiento de ambas es irrelevante para una cotización por petición; la diferencia está en el mantenimiento. Dompdf permite escribir la plantilla en HTML/CSS, coherente con `apps/api/templates` y con la paleta de diseño, y su fidelidad visual fue igual o mejor. Costo aceptado: más memoria (30 a 44 MB) y 5 paquetes en lugar de 1.

## Consecuencias

- T2 debe añadir `dompdf/dompdf` a `apps/api/composer.json` con versión exacta (`3.1.6`, sin `^`) y actualizar `composer.lock`, además de fijar la plataforma PHP 8.3.
- Acción explícita para T2 y para la lista de lanzamiento: verificar en PHP Selector los valores reales de `memory_limit` y `max_execution_time` (>= 60 s por el correo) junto con las extensiones, y registrarlos en `docs/hosting-capabilities.md`.
- Requiere las extensiones `mbstring`, `xml` (dom) y, para PNG, `gd` (no para JPEG); confirmarlas en PHP Selector.
- Usar fuente incluida (DejaVu Sans) para tildes; incrustar el logo como data URI y deshabilitar el acceso remoto de Dompdf (`isRemoteEnabled` en falso).
- Escapar todo dato de usuario antes de insertarlo en el HTML.
- Si Dompdf se actualiza, revisar `composer audit` y respetar la antigüedad mínima de un día (preferible siete).
