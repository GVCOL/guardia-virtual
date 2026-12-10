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

- Cron de un solo uso en cPanel > Cron jobs (programar para el próximo minuto y borrarlo después), SIEMPRE con el correo en un archivo de entrada y con la salida redirigida. NUNCA poner el correo como argumento en un cron del hosting: quedaría en el crontab y en el correo de notificación de cPanel (que incluye la línea de comando y cualquier salida sin redirigir; un `export` enviaría el JSON completo con datos personales).
- Archivo de entrada: crear por FTPS `/home/CUENTA/ruta-privada/solicitud.txt` (fuera del web root, `chmod 600`) con UNA sola línea, el correo (más de una línea no vacía se rechaza). Es un riesgo si se queda: borrarlo apenas termine la ejecución y revisar que no queden archivos de solicitud viejos.
- Desde una máquina local con acceso a la base: `GUARDIA_CONFIG=/ruta/config.php php apps/api/bin/subject-request.php export --stdin < solicitud.txt`. El correo como argumento en un terminal queda en el historial del shell y en la lista de procesos; preferir `--stdin`.

Secuencia OBLIGATORIA para un borrado: export, revisar el conteo, delete simulado y delete con `--yes`. El `export` NO es opcional: es la copia que se entrega al titular y la comprobación de que el correo tiene los datos esperados.

1. `export` (con salida a un archivo 600; el `stderr` solo trae conteo e id, sin correo):
   `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/subject-request.php export --stdin < /home/CUENTA/ruta-privada/solicitud.txt > /home/CUENTA/ruta-privada/salida.json 2>/home/CUENTA/ruta-privada/salida.log`
   Descargar `salida.json` por FTPS, enviarlo al titular y borrar `salida.json` y el cron. `salida.log` se conserva hasta el paso 5 porque el paso 2 lee el conteo de ahí.
2. Revisar el conteo (`quotes=N` en `salida.log`) y que coincida con lo que se espera.
3. `delete` sin `--yes` es un SIMULACRO: imprime `dry-run quotes=N consents=M`, sale con código 3 y no escribe nada (tampoco `privacy_log`). Útil para ver cuántas filas se borrarían.
   `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/subject-request.php delete --stdin < /home/CUENTA/ruta-privada/solicitud.txt > /home/CUENTA/ruta-privada/salida.txt 2>&1`
4. Borrado real, solo después de los pasos 1 a 3:
   `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/subject-request.php delete --stdin --yes < /home/CUENTA/ruta-privada/solicitud.txt > /dev/null`
   El `stderr` se deja sin redirigir: solo trae errores, que nunca incluyen el correo. Para ver el conteo y el id del `privacy_log`, redirigir la salida a un archivo en lugar de `/dev/null`.
5. Borrar `solicitud.txt`, los archivos de salida (incluido `salida.log`) y el cron.
6. Borrar los CSV exportados antes desde la vista de administración (exportación CSV) en cualquier equipo o carpeta donde se hayan guardado: pueden seguir conteniendo los datos ya borrados del titular.

Detalles:

- `export` imprime las cotizaciones como JSON (único caso con datos personales en la salida) y registra la fila de `privacy_log` solo si el JSON se generó bien.
- `delete --yes` borra todas las cotizaciones de ese correo y los consentimientos que queden sin cotización, en una sola transacción con la fila de `privacy_log`. Imprime solo `deleted rows=N privacy_log_id=ID`. Si no había datos, `rows=0` (también queda registrado).
- Requiere `privacy_hash_secret` en la config. Los errores nunca incluyen el correo.

## 4. Responder al titular

- Consulta: enviar el JSON del `export` por correo al mismo correo verificado (idealmente en un archivo adjunto) y borrar el archivo del servidor.
- Borrado: confirmar que se eliminaron sus cotizaciones y consentimientos. Aclarar lo de las copias de seguridad (abajo).
- Si el correo no tenía datos, decirlo (`rows=0`).

### Copias de seguridad

Los datos borrados pueden seguir en las copias de seguridad cifradas hasta que estas rotan (`bin/backup-dump.php` conserva `backup.keep` copias, 7 por defecto; `backup.sh` conserva 30 diarias y 12 mensuales; ver `ops/backup/README.md`). Esas copias están cifradas, no se consultan ni se usan para nada más y, si hubiera que restaurar una, debe volver a ejecutarse el borrado de las solicitudes posteriores a esa copia (revisar `privacy_log`). Decir al titular que sus datos desaparecen de las copias cuando estas rotan, con el plazo máximo según la configuración vigente. El texto exacto: confirmar con el abogado.

## 5. Registrar el caso

- Cada `export` y `delete` deja una fila en `privacy_log` (fecha, acción, conteo y el HMAC del correo; nunca el correo). Anotar en el registro interno de los dueños: fecha de recepción, tipo, verificación hecha, id del `privacy_log` y fecha de respuesta.
- Conservación de `privacy_log`: se guarda como evidencia de que se atendió la solicitud (solo el HMAC del correo, la acción, el conteo y la fecha; sin datos personales en claro). Propuesta: conservarlo 5 años desde la solicitud; el plazo final lo confirma el abogado.
- Para saber si un correo tuvo una solicitud, calcular su HMAC con `privacy_hash_secret`. Si se cambia ese secreto, las filas viejas dejan de poder cotejarse.

## Rectificación (corrección de datos)

El sistema no tiene vía de escritura sobre cotizaciones, por diseño. Forma operativa, la más simple y honesta:

1. Verificar la identidad (paso 2).
2. Ejecutar `delete` con el correo y pedir al titular que envíe una nueva cotización con los datos correctos. El borrado queda en `privacy_log`.
3. Si el titular no desea rehacer la cotización, un dueño puede corregir el campo en phpMyAdmin (tabla `quotes`, por `public_id`) bajo la misma verificación. Esa edición manual NO queda en `privacy_log`: anotarla en el registro interno del caso.
4. Si el dato incorrecto es el correo, borrar y rehacer la cotización; no editar el correo a mano.

## Reseñas de clientes

Las reseñas no llevan correo, por lo que `subject-request.php` no las encuentra. Para una solicitud de retiro o corrección de una reseña:

1. Pedir al autor su nombre, la fecha aproximada y el texto o una frase de la reseña. Compararlos con la pestaña Reseñas del panel (el nombre se ve ahí, no en el sitio). Si hay dudas, no retirar y pedir más datos; anotar el caso. [VALIDAR CON ABOGADO: verificación de identidad.]
2. Si la reseña está aprobada y publicada: borrar `apps/web/content/reviews/resena-<id>.json`, volver a publicar el sitio y borrar la fila en la tabla `reviews` (phpMyAdmin, por `public_id`) junto con su `consent` si queda sin uso. Esa edición manual NO queda en `privacy_log`: anotarla en el registro interno del caso.
3. Si todavía está pendiente: rechazarla desde el panel (se borra en la siguiente ejecución de la limpieza).
4. Responder al autor confirmando el retiro y recordar lo de las copias de seguridad (sección anterior).
