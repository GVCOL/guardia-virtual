# Respaldos cifrados y retención

Solo datos de prueba en este repositorio: no se configuró ningún remoto ni ninguna clave real. Las claves y credenciales las crea y guarda el dueño fuera del repositorio.

## Qué hay

| Pieza | Para qué |
|---|---|
| `apps/api/bin/purge.php` | Retención: borra cotizaciones vencidas, consentimientos huérfanos y ventanas viejas de `rate_limits`. |
| `apps/api/bin/backup-dump.php` | Volcado lógico de la base de la app, cifrado con libsodium (clave pública), escrito en una carpeta fuera del web root. No necesita `mysqldump`, `age` ni `rclone`. |
| `ops/backup/decrypt-dump.php` | Se ejecuta en la máquina del dueño: genera el par de claves (`keygen`) y descifra (`decrypt`). |
| `ops/backup/backup.sh` | Alternativa para cuando la base SÍ es alcanzable: `mysqldump` + `age` + `rclone`, con rotación 30 diarios y 12 mensuales. |
| `ops/backup/test/backup.test.sh` | Prueba de `backup.sh` con binarios falsos y un remoto simulado (carpeta). |
| `ops/backup/restore.md` | Cómo restaurar y registro del simulacro. |

## Dónde puede correr (y cuál recomendamos)

La base está en un hosting compartido SIN SSH, y el acceso remoto a MariaDB desde fuera suele estar cerrado. Por eso `backup.sh` (que necesita llegar a la base y tener `age`/`rclone`) normalmente no puede correr en el hosting.

**(a) Cron de cPanel con `backup-dump.php` (PHP + libsodium) y descarga externa. RECOMENDADA.**
- El volcado y el cifrado ocurren dentro del hosting, con `ea-php83`; la base nunca se expone a Internet. En el hosting solo vive la clave PÚBLICA: si lo vulneran, no se pueden leer los respaldos.
- El archivo cifrado queda en una carpeta fuera del web root y una máquina externa lo descarga por FTPS/SFTP con `rclone` (o cualquier cliente). Eso lo saca del hosting, que es lo que el diseño exige.
- Contras: el volcado hecho en PHP puede topar con `max_execution_time`/memoria si la base crece mucho (hoy son kilobytes; el volcado transmite filas y no carga tablas enteras en memoria); depende de que alguien (o un cron) descargue; el hosting guarda solo los últimos 7 días.

**(b) Máquina propia (casa u oficina) con cron que descarga por rclone/FTPS.** Es la mitad externa de (a), no una alternativa: sin ella, el respaldo cifrado sigue estando en el mismo hosting. Contras: la máquina debe estar encendida; guardar allí la credencial FTPS (solo permite leer la carpeta de respaldos) y nunca la clave privada. Si además se quiere copia en R2/B2, la máquina puede subir con `rclone` lo ya descargado.

**(c) Workflow programado de GitHub Actions. NO recomendado.** Exige exponer MariaDB a Internet (o abrir una IP dinámica de GitHub en el firewall del hosting), guardar la contraseña de la base y las credenciales del almacenamiento como secretos de GitHub, y el volcado en claro pasaría por un runner ajeno. Aumenta la superficie de ataque a cambio de comodidad.

`backup.sh` queda para el día en que la base sea alcanzable (VPS propio, túnel, o la máquina (b) con acceso remoto autorizado a la base).

## Respaldo con PHP (`backup-dump.php`)

1. En la máquina del dueño: `php ops/backup/decrypt-dump.php keygen`. Imprime `PUBLIC_KEY=` y `SECRET_KEY=`. Guardar `SECRET_KEY` en un gestor de claves y una copia offline; NUNCA en el hosting ni en el repositorio. Perder la clave privada = perder todos los respaldos.
2. En la config del hosting (`~/guardia-config/config.php`, ver `apps/api/config.example.php`): `backup => ['dir' => '/home/CUENTA/guardia-backups', 'public_key' => '<PUBLIC_KEY>', 'keep' => 7]` y `status_dir => '/home/CUENTA/guardia-status'`. Las carpetas van fuera del web root; el script las crea con permisos 700 y los archivos con 600.
3. Cron (cPanel > Cron jobs, hora local del servidor; los horarios son ejemplos fuera de hora pico):

```
15 3 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/purge.php >/dev/null
30 3 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/backup-dump.php >/dev/null
```

   Decisión explícita: se descarta SOLO stdout (`>/dev/null`) y se conserva stderr. Los scripts imprimen en stdout una o dos líneas de estado al terminar bien; si no se descartaran, cPanel enviaría un correo todos los días. Los errores salen únicamente por stderr (código de error sin datos personales) y cPanel los envía por correo al contacto de la cuenta. Nunca usar `2>&1` ni `>/dev/null 2>&1`: silenciaría los fallos, que es lo que el correo debe avisar. Verificar que el correo de contacto de cPanel sea uno que el dueño lee. Probar primero con una tarea de una sola ejecución (como en `ops/deploy/README.md`) y comprobar la hora local del servidor.
4. Orden: la purga corre antes del respaldo, de modo que el respaldo no conserve datos ya vencidos.

### Cómo se detectan los fallos

- Un fallo termina con código distinto de cero y un mensaje solo con código (`backup_error: failed`, `purge_error: failed`); cPanel lo manda por correo.
- Latido (también `backup.sh`, ver `BACKUP_STATUS_FILE`): cada ejecución exitosa escribe `status_dir/purge.status` o `status_dir/backup.status` con `ok <fecha UTC> <conteos>`. No se actualiza si falla. Ítem de la lista de lanzamiento y revisión semanal: abrir esos archivos por FTPS (o ver la fecha de modificación) y comprobar que tienen menos de 26 horas. No hay infraestructura nueva.

### Formato del archivo (`guardia-AAAAmmddTHHMMSSZ.sql.gvbk`, versión `GVBK1`)

```
5 bytes   "GVBK1"
2 bytes   N (big-endian): largo de la clave sellada
N bytes   sodium_crypto_box_seal(clave secretstream de 32 bytes, clave PUBLICA del dueño)
24 bytes  cabecera de secretstream (XChaCha20-Poly1305)
repetido: 4 bytes L (big-endian) + L bytes de bloque secretstream (hasta 64 KiB de texto + 17 bytes)
```

El último bloque lleva la etiqueta FINAL: un archivo truncado se rechaza, y un bloque alterado falla la autenticación. El SQL en claro nunca se escribe en disco: se cifra por bloques mientras se genera y se escribe a `.nombre.part`, que se renombra al terminar (si algo falla se borra). El volcado usa una instantánea consistente (`START TRANSACTION WITH CONSISTENT SNAPSHOT`), incluye `DROP TABLE IF EXISTS` + `CREATE TABLE` + `INSERT` de cada tabla y no trae `CREATE DATABASE` ni `USE`, así se restaura en cualquier base vacía.

### Descarga externa (ejemplo, máquina (b))

Con un remoto `gv-ftps` ya configurado por el dueño en `rclone config` (no se versiona nada de eso):

```
rclone copy --immutable --max-age 3d gv-ftps:guardia-backups /ruta/respaldos-guardia
```

Para conservar 30 diarios y 12 mensuales en esa máquina, aplicar la misma regla de `backup.sh`: ordenar por el timestamp del NOMBRE y borrar solo los que cumplan `guardia-AAAAmmddTHHMMSSZ.sql.gvbk`. Copiar al día 1 de cada mes a una carpeta `mensual/`.

## `backup.sh` (mysqldump + age + rclone)

Variables obligatorias (si falta alguna, el script aborta nombrando SOLO los nombres de variable, nunca valores):

| Variable | Contenido |
|---|---|
| `BACKUP_DB_HOST`, `BACKUP_DB_NAME`, `BACKUP_DB_USER` | Conexión a la base (usuario con `SELECT`, `LOCK TABLES`, `SHOW VIEW`). Solo se respalda esa base. |
| `MYSQL_PWD` o `MYSQL_DEFAULTS_FILE` | Clave de la base: variable de entorno o archivo de opciones con permisos 0600. Nunca como argumento. |
| `BACKUP_AGE_RECIPIENT` | Clave PÚBLICA `age1...` del dueño. La privada nunca debe estar en esa máquina. |
| `BACKUP_RCLONE_REMOTE` | Destino, p. ej. `r2:guardia-backups` (Cloudflare R2 o Backblaze B2). La configuración de rclone la crea el dueño; el script no la imprime. |
| `BACKUP_DIR` | Carpeta local de paso (se fuerza a 0700). |

Opcionales: `BACKUP_DB_PORT`, `MYSQLDUMP_BIN`, `AGE_BIN`, `RCLONE_BIN`, `BACKUP_KEEP_DAILY` (30), `BACKUP_KEEP_MONTHLY` (12).

Qué hace: `mysqldump --single-transaction --no-tablespaces --routines=false BASE | age -r CLAVE -o archivo.part` (el SQL en claro solo existe en la tubería), verifica que no esté vacío y que empiece con la cabecera de age, lo renombra a `guardia-AAAAmmddTHHMMSSZ.sql.age`, lo sube con `rclone copyto --immutable` a `daily/` (nunca sobrescribe), el día 1 también a `monthly/`, y rota: ordena por el timestamp del NOMBRE (no por fecha de modificación) y borra solo los que cumplen el patrón exacto, dejando 30 diarios y 12 mensuales. Al terminar borra el archivo local. Tras subir verifica que el objeto remoto exista con el mismo tamaño, y si `rclone lsf` falla durante la rotación aborta con código distinto de cero sin borrar nada. Solo después de subir Y rotar escribe el latido `backup.status` (`ok <fecha UTC> <archivo>`, 0600) en `BACKUP_STATUS_FILE` (por defecto `$BACKUP_DIR/backup.status`). `--dry-run` no tiene efectos: no ejecuta `mysqldump`, no crea carpetas ni archivos, no sube ni borra; solo imprime el plan y lista el remoto en modo lectura.

Recomendación de seguridad adicional: crear en el almacenamiento una credencial que solo pueda escribir (sin borrar) y hacer la rotación con otra credencial, o activar el bloqueo de objetos/versionado del proveedor, para que un atacante en la máquina de respaldo no pueda destruir el historial.

## Verificación

- PHP (con la base desechable): `eval "$(apps/api/bin/test-db env)"; apps/api/bin/dev phpunit` (`PurgerTest`, `EncryptedBackupTest`).
- Bash: `ops/backup/test/backup.test.sh`. `shellcheck` 0.10.0 sin hallazgos (`podman run --rm -v "$PWD":/mnt:Z -w /mnt docker.io/koalaman/shellcheck:v0.10.0 -x backup.sh test/backup.test.sh`).
