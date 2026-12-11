# Preguntas para el abogado
Estado: revisadas. Los propietarios informan (2026-12-11) que el abogado está de acuerdo con los borradores y las posiciones que adoptan. Falta archivar aquí su concepto escrito con las respuestas.

Nota: estas preguntas acompañaron los borradores. Las posiciones adoptadas están en la política, el aviso y el manual.

1. Registro Nacional de Bases de Datos: ¿estamos obligados a inscribir la base de cotizaciones? Contexto: pequeña empresa, base con nombre, correo, teléfono y municipio.
2. Retención: ¿es adecuado conservar las cotizaciones 12 meses y eliminarlas automáticamente?
3. Transferencia internacional: los datos quedan en un servidor en Alemania (Hetzner, Falkenstein) del proveedor Latinoamérica Hosting. ¿Es país adecuado, o requiere declaración o contrato? ¿Qué debe decir la autorización?
4. Casilla de autorización: ¿es correcta la redacción de una frase más enlace?
5. WhatsApp: ¿el contacto por WhatsApp requiere una autorización separada?
6. Manual interno: ¿los propietarios necesitan un manual interno de manejo de datos?
7. Roles: dado el proveedor de hosting, ¿cuál es el rol de cada parte (responsable o encargado)? ¿Hace falta un contrato?
8. Analítica sin cookies: ver la sección "Contador de visitas" al final.
9. Solicitudes de titulares (consultas y reclamos): ¿qué verificación de identidad exigir? Se reciben por correo y se atienden con una herramienta de línea de comandos.
10. Fase 3 (venta en línea): ¿qué exige el Estatuto del Consumidor (derecho de retracto, información al consumidor)?
11. Fase 3: ¿qué obligaciones de facturación electrónica aplican?
12. Plazos de consultas (10 días hábiles, prórroga de 5) y reclamos (15 días hábiles, prórroga de 8): ¿son correctos?

## Reseñas de clientes

1. Reseña sin nombre: la reseña se publica sin nombre, con el tipo de espacio y un municipio opcional. ¿Sigue siendo dato personal? ¿Basta la autorización de la casilla o hace falta más?
2. Quien envía la reseña no deja correo ni teléfono; el nombre se guarda solo para verificarla. ¿Es suficiente para atender una solicitud de retiro? ¿Cómo verificar que quien pide retirarla es el autor?
3. Conservación: las no aprobadas se borran a los 12 meses y las rechazadas al día siguiente; las aprobadas no caducan hasta que el autor pida retirarla. ¿Es aceptable?
4. Veracidad y publicidad: el sistema no puede comprobar que el autor fue cliente. ¿Qué debe decir el sitio y qué riesgo hay con el Estatuto del Consumidor (publicidad engañosa) si se muestran reseñas no verificadas?
5. Criterio de moderación: se propone rechazar solo reseñas ofensivas, con datos de terceros o de contacto, ajenas al servicio o sospechosas de ser falsas, y publicar también las reseñas negativas que cumplan. ¿Es correcto? ¿Se puede editar una reseña (por ejemplo, quitar un teléfono) o solo aprobar o rechazar?
6. Calificación en los datos estructurados del sitio (aggregateRating): se calcula solo con reseñas aprobadas y publicadas. ¿Hay alguna obligación o riesgo adicional?

## Flujos de datos reales de la implementación (cotizador)

Lista de lo que el sistema hace de verdad, para que el abogado ajuste la política y la autorización. Son hechos técnicos, no afirmaciones legales.

1. Cloudflare Turnstile: el script solo se carga cuando el visitante abre el paso de contacto. Cloudflare recibe la IP del visitante y datos del navegador para el desafío. ¿Cloudflare es encargado del tratamiento? ¿Qué debe decir la autorización o la política sobre este tercero y su ubicación?
2. Alojamiento: los datos de las cotizaciones se guardan en Alemania (Hetzner, Falkenstein), a través del proveedor de hosting. Ver la pregunta 3 sobre transferencia internacional; debe quedar definido el texto exacto.
3. Correo (SMTP): la cotización se envía al cliente y se avisa a los propietarios desde el buzón del dominio. El contenido incluye nombre, correo, teléfono, municipio y el estimado. ¿Hace falta mencionar al proveedor del correo?
4. WhatsApp: los enlaces `wa.me` abren WhatsApp en el dispositivo del visitante; el sitio no envía datos a WhatsApp por sí mismo. Ver la pregunta 5 sobre autorización separada.
5. Copias de seguridad cifradas fuera del servidor (Tarea 8, proveedor por definir: Cloudflare R2 o Backblaze B2): incluirían los datos de las cotizaciones. ¿Qué debe decir la política sobre este destino y su transferencia?
6. IP: nunca se guarda en claro, solo como hash HMAC con una clave secreta del servidor.
7. Conservación: las cotizaciones se eliminan automáticamente a los 12 meses (ver la pregunta 2).
8. Registro de consentimiento: versión de la política + huella sha256 del texto + hash de la IP + fecha y hora. La versión publicada tiene la forma `AAAA-MM-DD-<8 hex>` y cambia si cambia un solo carácter del texto.
9. Aviso corto junto al formulario (responsable, finalidad, datos mínimos, derechos, 12 meses y enlace a la política): ¿es suficiente o debe ajustarse?
10. Tabla `rate_limits`: guarda el hash de la IP y marcas de tiempo para limitar intentos.
11. Campo trampa anti-spam: un campo oculto del formulario que, si se llena, descarta la solicitud.
12. Almacenamiento local del navegador: solo guarda las opciones no personales del cotizador (nunca nombre, correo ni teléfono).
13. Registros del servidor: solo guardan códigos de error, sin datos personales.

Puntos que el abogado debe definir obligatoriamente: texto de transferencia internacional (Alemania y el destino de las copias), rol de Cloudflare Turnstile (encargado o tercero), rol de los proveedores de hosting, correo y copias, y la redacción final de la casilla de autorización.

## Derechos del titular: plazos y procedimiento

- Plazos legales para responder consultas y reclamos (consulta, rectificación, supresión): plazos legales: confirmar con el abogado. El procedimiento interno (`docs/legal/procedimiento-derechos-titular.md`) no fija días.
- ¿La verificación propuesta (respuesta desde el correo registrado más un dato que solo conoce el titular, como el municipio o la fecha aproximada) es suficiente y proporcionada?
- Las copias de seguridad cifradas conservan datos ya borrados hasta que rotan (7 copias por `bin/backup-dump.php`; 30 diarias y 12 mensuales con `ops/backup/backup.sh`). ¿Es aceptable y qué se debe decir al titular?
- `privacy_log` guarda solo el hash del correo, la acción, la fecha y el conteo. ¿Es suficiente como prueba de que se atendió la solicitud y por cuánto tiempo se conserva?
- Conservación de `privacy_log` (hash del correo, acción, conteo y fecha) como evidencia de atención: se propone 5 años. ¿Qué plazo corresponde y es aceptable guardar el hash sin consentimiento adicional?

## Contador de visitas (panel de estadísticas)

El sitio puede contar visitas con un contador propio, sin cookies. Se activa construyendo el sitio con `NEXT_PUBLIC_HITS_ENABLED=true` (variable del repositorio). Qué hace, en concreto:

- Por cada página abierta guarda: el día, la ruta sin parámetros, el dominio de referencia (por ejemplo google.com) y un código de visitante de 16 caracteres.
- El código es un HMAC de (IP, navegador) con una sal aleatoria que dura un día (hora de Colombia) y se borra después, por la primera visita del día siguiente o por la tarea de limpieza. Sin la sal nadie, ni nosotros, puede recalcular un código desde una IP; no se puede cruzar entre días ni revertir. La IP nunca se guarda. (La sal vive en la base de datos y puede quedar en copias de seguridad hasta que roten.)
- No hay ningún identificador compartido con las cotizaciones: no se puede saber qué visita produjo cuál cotización.
- No cuenta a quien envía las señales "No rastrear" o Global Privacy Control, ni a robots.
- Se eliminan a los 120 días. Los datos están en el mismo servidor de Alemania.
- Solo los propietarios los ven, agregados, en el panel de administración.

Preguntas:

1. ¿Este código de visitante es dato personal? Durante el día en curso el servidor podría recalcularlo para una IP y navegador conocidos, porque la sal aún existe; después de borrarla, no. La SIC tiene un concepto sobre cuándo una IP es dato personal; ¿aplica a la IP que el servidor recibe de forma momentánea para calcular el código, aunque no se guarde?
2. Si es dato personal: ¿basta con informarlo en la política o se necesita autorización previa antes de la primera visita? ¿Debe haber un aviso visible (por ejemplo, un banner o un enlace fijo) para quien nunca llega al formulario?
3. Si no es dato personal: ¿qué debe quedar documentado para sustentarlo?
4. ¿Hay que modificar el aviso de privacidad o la autorización del formulario, o solo la sección 14 de la política?
5. ¿Cambia algo el registro nacional de bases de datos (pregunta 1) por estos datos?
6. Retención: ¿son aceptables 120 días?
7. ¿Hay problema en que el responsable use "No rastrear" y Global Privacy Control como excepción voluntaria, sin que la ley lo exija?
