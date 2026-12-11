# Diseño y marca

Notas de diseño de Guardia Virtual.

## Tokens de diseño

Los tokens (colores, tipografía, espaciado, radios) salen de [`DESIGN-light.md`](./DESIGN-light.md). Solo se usa el modo claro; no hay modo oscuro. La arquitectura general está en [`2026-12-04-arquitectura-design.md`](./2026-12-04-arquitectura-design.md).

## Maquetas de referencia

Las maquetas están fuera del repositorio: es la exportación de Stitch `stitch_guardia_virtual_security_landing_page.zip`, en la carpeta local del dueño del proyecto. No se versiona por su tamaño (unos 32 MB).

## Recursos de marca

Ubicados en `apps/web/public/brand/` (se sirven en `/brand/...`):

| Archivo | Uso |
| --- | --- |
| `logo-ojo-rojo-con-eslogan.jpg` | Logo vertical con eslogan, ojo rojo |
| `logo-ojo-rojo-sin-eslogan.jpg` | Logo horizontal sin eslogan, ojo rojo |
| `logo-guidelines.png` | Guía de uso del logo: variantes, paleta y tipografía |

Cada archivo pesa menos de 1 MB.

## Reglas visuales

- Sin emojis en ninguna parte (interfaz, contenido, código).
- Íconos de línea.
- Fotos reales de instalaciones, no imágenes genéricas ni generadas.
- Animaciones sutiles, respetando `prefers-reduced-motion`.
- Tipografía Inter.
- Rojo de marca tomado de los tokens de `DESIGN-light.md`: el rojo del logo (`#C8102E`) equivale al token `primary-container`; úselo para fondos y elementos de marca. El token `primary` (`#9e001f`) es el rojo de la interfaz: acciones principales (botones), enlaces y texto en rojo, por su mayor contraste.
- Cotizador: asistente de 4 pasos. Con `?tipo=camaras`, 3 clics hasta ver el precio; sin parámetros, 5.
