# Procedimiento: derechos del titular de los datos

Para los dueños. Cubre consulta (acceso), supresión (borrado) y rectificación de los datos de las cotizaciones. Plazos legales: confirmar con el abogado (ver `preguntas-para-abogado.md`); este documento no fija días. Como regla práctica, atender cada solicitud lo antes posible y anotar la fecha de recepción.

## 1. Recibir la solicitud

1. Llega al correo de privacidad (`privacy_contact_email` de la config). Anotar fecha de recepción, tipo (consulta, borrado o corrección) y el correo del solicitante.
2. No pedir más datos de los necesarios. No reenviar la solicitud por canales inseguros.

## 2. Verificar la identidad

Antes de entregar o borrar nada, comprobar que quien escribe es el titular:

1. La solicitud debe llegar DESDE el mismo correo que figura en la cotización (se compara sin distinguir mayúsculas).
2. Pedir además un dato que solo el titular conoce y que NO se le revele antes: el municipio indicado en la cotización o la fecha aproximada en que la hizo. Compararlo con la cotización (se ve con `export`, paso 3, o en el panel de administración).
3. Si no coincide o hay dudas, no ejecutar nada y responder pidiendo la verificación. Anotar el caso como no atendido.

## 3. Ejecutar el comando

El hosting no tiene SSH. Opciones prácticas (la misma mecánica de `bin/migrate.php`, ver `ops/deploy/README.md`):

- Cron de un solo uso en cPanel > Cron jobs (programar para el próximo minuto y borrarlo después):
  - Recomendado, sin dejar el correo en la línea del cron: crear por FTPS un archivo `~/solicitud.txt` (permisos 600) con UNA línea con el correo, y programar `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/subject-request.php export --stdin < /home/CUENTA/solicitud.txt > /home/CUENTA/export.json 2> /home/CUENTA/solicitud.log`. Luego borrar `solicitud.txt`, el cron y, tras enviarlo, `export.json`.
  - Menos recomendado: pasar el correo como argumento (`... subject-request.php delete correo@ejemplo.com`). Queda en el historial del shell y en la lista de procesos.
- Desde una máquina local con acceso a la base: `GUARDIA_CONFIG=/ruta/config.php php apps/api/bin/subject-request.php export --stdin`.

Comandos:

- `export`: imprime las cotizaciones del correo como JSON (único caso con datos personales en la salida) y en `stderr` el conteo y el id del `privacy_log`.
- `delete`: borra todas las cotizaciones de ese correo y los consentimientos que queden sin cotización, en una sola transacción. Imprime solo `deleted rows=N privacy_log_id=ID`. Si no había datos, `rows=0` (también queda registrado).
- Antes de un `delete`, hacer un `export` si el titular quiere conservar una copia.
- Requiere `privacy_hash_secret` en la config. Los errores nunca incluyen el correo.

## 4. Responder al titular

- Consulta: enviar el JSON del `export` por correo al mismo correo verificado (idealmente en un archivo adjunto) y borrar el archivo del servidor.
- Borrado: confirmar que se eliminaron sus cotizaciones y consentimientos. Aclarar lo de las copias de seguridad (abajo).
- Si el correo no tenía datos, decirlo (`rows=0`).

### Copias de seguridad

Los datos borrados pueden seguir en las copias de seguridad cifradas hasta que estas rotan (`bin/backup-dump.php` conserva `backup.keep` copias, 7 por defecto; `backup.sh` conserva 30 diarias y 12 mensuales; ver `ops/backup/README.md`). Esas copias están cifradas, no se consultan ni se usan para nada más y, si hubiera que restaurar una, debe volver a ejecutarse el borrado de las solicitudes posteriores a esa copia (revisar `privacy_log`). Decir al titular que sus datos desaparecen de las copias cuando estas rotan, con el plazo máximo según la configuración vigente. El texto exacto: confirmar con el abogado.

## 5. Registrar el caso

- Cada `export` y `delete` deja una fila en `privacy_log` (fecha, acción, conteo y el HMAC del correo; nunca el correo). Anotar en el registro interno de los dueños: fecha de recepción, tipo, verificación hecha, id del `privacy_log` y fecha de respuesta.
- Para saber si un correo tuvo una solicitud, calcular su HMAC con `privacy_hash_secret`. Si se cambia ese secreto, las filas viejas dejan de poder cotejarse.

## Rectificación (corrección de datos)

El sistema no tiene vía de escritura sobre cotizaciones, por diseño. Forma operativa, la más simple y honesta:

1. Verificar la identidad (paso 2).
2. Ejecutar `delete` con el correo y pedir al titular que envíe una nueva cotización con los datos correctos. El borrado queda en `privacy_log`.
3. Si el titular no desea rehacer la cotización, un dueño puede corregir el campo en phpMyAdmin (tabla `quotes`, por `public_id`) bajo la misma verificación. Esa edición manual NO queda en `privacy_log`: anotarla en el registro interno del caso.
4. Si el dato incorrecto es el correo, borrar y rehacer la cotización; no editar el correo a mano.
