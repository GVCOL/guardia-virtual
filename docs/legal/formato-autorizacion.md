# Formato de autorización
Estado: BORRADOR, no publicar hasta revisión legal

Nota: no es asesoría legal; requiere revisión de un abogado.

## Texto de la casilla (no premarcada)

Autorizo a Jhon Mario Quintero Muñoz (Guardia Virtual) a tratar mis datos personales para enviarme la cotización y contactarme sobre ella, según la [Política de tratamiento de datos](enlace a la política en el sitio web).

[VALIDAR CON ABOGADO: redacción exacta y si debe mencionar la transferencia a Alemania.]

## Texto de la casilla para reseñas (no premarcada)

Autorizo publicar mi reseña en este sitio sin mi nombre, y el tratamiento de mis datos según la [política de datos](enlace a la política en el sitio web).

El formulario indica junto a cada campo que el nombre no se publica y que el municipio, si se escribe, sí se publica. [VALIDAR CON ABOGADO: redacción exacta; si la autorización de reseñas debe ser separada de la de cotizaciones (hoy lo es: cada formulario registra su propia autorización).]

## Registro de la autorización

El sistema guarda con cada cotización:

- Fecha y hora de la autorización.
- Versión de la política.
- SHA-256 del texto de la política vigente.
- IP en hash (HMAC); la IP real nunca se guarda.

## Actualización de la política

Cada cambio de la política genera una nueva versión y un nuevo SHA-256. Las autorizaciones anteriores conservan su versión. Desde la publicación, toda cotización nueva registra la versión nueva. Si el cambio altera las finalidades, se pedirá nueva autorización. [VALIDAR CON ABOGADO: cuándo se exige nueva autorización.]

## Mensajes de mercadeo

La autorización para mensajes de mercadeo es separada y NO se solicita en la fase 1.
