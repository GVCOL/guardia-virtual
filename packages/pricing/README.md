# @guardia/pricing

Reglas y cálculo del cotizador de cámaras. Las reglas de `rules/cameras.json` (versión 2026-12-11) llevan valores aprobados por los dueños: la instalación por nivel (básico 390.000, estándar 550.000, premium 790.000 COP por cámara) sale de la línea de mano de obra de dos cotizaciones reales (388.889 y 785.714 COP por cámara). Los recargos por tipo de inmueble, el margen y la vigencia no cambiaron. Si `meta.placeholder` vuelve a ser `true`, `check:pricing-ready` falla y el cotizador no se publica.

## Algoritmo (contrato compartido con PHP)

Todo en pesos enteros. `pct = round(propertyMultiplier * 100)` (el esquema exige máximo 2 decimales).

1. `subtotal = cameras * (cameraUnitCop + installPerCameraCop)` del nivel.
2. `totalCop = ceil((subtotal * pct + recorderBaseCop * 100) / 100000) * 1000`, es decir `subtotal * multiplicador + recorderBaseCop` redondeado hacia arriba al múltiplo de 1.000.
3. Desglose: equipos `floor(cameras * cameraUnitCop * pct / 100)`, grabador `recorderBaseCop`, instalación (incluida) `totalCop - equipos - grabador`. La suma es siempre `totalCop`.
4. Validación (orden): inmueble, nivel, zonas vacías, zona desconocida, cámaras (entero entre `minCameras` y `maxCameras`). Códigos: `unknown_property`, `unknown_level`, `zones_empty`, `unknown_zone`, `cameras_out_of_range`.
5. `suggestCameras`: suma de `suggestedCamerasByZone` acotada a los límites.

`fixtures/cameras-cases.json` es el contrato: la versión PHP debe producir los mismos totales.
