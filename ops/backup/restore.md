# Restauración de un respaldo

IMPORTANTE: restaurar SIEMPRE en una base vacía y distinta de la de producción hasta verificar. El volcado trae `DROP TABLE IF EXISTS` por tabla: importarlo sobre una base viva reemplaza esas tablas.

## Antes de restaurar: confianza en el archivo

- El cifrado con clave pública NO autentica a quien creó el archivo: cualquiera con permiso de escritura en la carpeta de respaldos o en el remoto puede dejar un archivo falso cifrado con la clave pública. Restaurar solo archivos que usted mismo descargó del lugar conocido, y revisar el SQL antes de importarlo (en base de escrutinio, ver abajo).
- Verificar SIEMPRE primero que el archivo esté completo e íntegro: `php ops/backup/decrypt-dump.php --verify ARCHIVO.sql.gvbk` lee todo el flujo, no escribe texto plano e imprime `OK: N bytes`. Un archivo truncado, alterado o con bytes sobrantes falla. Además, `decrypt` repite esa verificación completa ANTES de emitir el primer byte, y con archivo de salida escribe a `SALIDA.sql.part` (0600) y lo renombra solo si todo salió bien (se borra si algo falla).
- Usar `set -o pipefail` (bash) en cualquier tubería hacia `mysql`, para que un fallo de descifrado no parezca éxito.
- Procedimiento recomendado: restaurar primero en una base de ESCRUTINIO (vacía, distinta de producción), revisar conteos y datos, y solo después promover (apuntar la app a esa base, o repetir la importación en la definitiva).

## Respaldo hecho con `backup-dump.php` (`.sql.gvbk`)

En la máquina del dueño (PHP 8 con libsodium; la clave privada en un archivo 0600 con `SECRET_KEY` en base64):

```
set -o pipefail
export GVBK_SECRET_KEY_FILE=/ruta/segura/secret.key
php ops/backup/decrypt-dump.php --verify guardia-AAAAmmddTHHMMSSZ.sql.gvbk
php ops/backup/decrypt-dump.php decrypt guardia-AAAAmmddTHHMMSSZ.sql.gvbk | mysql -h HOST -u USUARIO -p BASE_ESCRUTINIO_VACIA
```

El SQL sale por stdout y se canaliza directo a `mysql`: así no queda en claro en disco. Si hay que guardarlo, pasar un tercer argumento (`SALIDA.sql`, no se sobrescribe) y borrarlo al terminar. En el hosting se puede importar el SQL descifrado con phpMyAdmin a una base vacía.

## Respaldo hecho con `backup.sh` (`.sql.age`)

```
set -o pipefail
age -d -i /ruta/segura/identity.txt guardia-AAAAmmddTHHMMSSZ.sql.age | mysql -h HOST -u USUARIO -p BASE_ESCRUTINIO_VACIA
```

Age autentica el archivo completo, pero igual vale la advertencia de arriba sobre archivos que usted no descargó. Con `age`, la verificación previa es `age -d -i identity.txt archivo > /dev/null`.

## Verificación tras restaurar

Comparar conteos por tabla y una suma de verificación de columnas elegidas entre origen y restauración (consulta usada en el simulacro, ejecutar en ambas bases):

```sql
SELECT 'consents', COUNT(*), MD5(IFNULL(GROUP_CONCAT(CONCAT_WS('|',id,created_at,policy_sha256,ip_hash) ORDER BY id SEPARATOR ';'),'')) FROM consents
UNION ALL SELECT 'quotes', COUNT(*), MD5(IFNULL(GROUP_CONCAT(CONCAT_WS('|',id,public_id,name,email,consent_id,purge_after) ORDER BY id SEPARATOR ';'),'')) FROM quotes
UNION ALL SELECT 'rate_limits', COUNT(*), MD5(IFNULL(GROUP_CONCAT(CONCAT_WS('|',key_hash,window_start,hits) ORDER BY key_hash,window_start SEPARATOR ';'),'')) FROM rate_limits
UNION ALL SELECT 'schema_migrations', COUNT(*), MD5(IFNULL(GROUP_CONCAT(CONCAT_WS('|',filename,checksum) ORDER BY filename SEPARATOR ';'),'')) FROM schema_migrations;
```

Si el respaldo es de una base real, repetir este simulacro al menos una vez antes del lanzamiento y luego cada trimestre, y registrar la fecha aquí. Tras restaurar en producción, correr `bin/migrate.php` (aplica 0 si el esquema estaba completo).

## Registro de simulacros

### 2026-12-05 (datos de prueba únicamente, base MariaDB 11.4 desechable en podman)

Origen: base `guardia_drill_src`, creada con las migraciones reales (`bin/migrate.php`: `Migrations applied: 3`) más 3 consentimientos, 3 cotizaciones y 2 filas de `rate_limits` ficticios (nombres con comillas, barra invertida, salto de línea y `ñ` para probar el escape). Se ejecutó `bin/purge.php` real: `purged rows=2 rate_limits=1` (una cotización vencida y su consentimiento; una ventana vieja), y quedó:

```
consents 2 | quotes 2 | rate_limits 1 | schema_migrations 3
```

1. PHP: `bin/backup-dump.php` produjo `guardia-20261205T155607Z.sql.gvbk` (3649 bytes, permisos 600, `status/backup.status` = `ok 2026-12-05T15:56:07Z bytes=3649`). `decrypt-dump.php decrypt ... | mariadb guardia_drill_restore1` (base vacía): `OK: 3517 bytes descifrados`.
2. `backup.sh` con herramientas reales: age 1.2.1 (alpine 3.20, paquete `age=1.2.1-r0`), rclone 1.68.2 (`docker.io/rclone/rclone:1.68.2`, remoto = carpeta local) y `mariadb-dump` del contenedor MariaDB 11.4, con `BACKUP_NOW=20261201T030000Z` (día 1). Se subieron `daily/` y `monthly/guardia-20261201T030000Z.sql.age`; carpeta local de paso vacía al terminar; ninguna coincidencia del correo de prueba en texto plano dentro del remoto; el archivo empieza con `age-encryption.org/v1`. Restauración: `age -d -i identity.txt ... | mariadb guardia_drill_restore2` (base vacía).
3. Comparación (idéntica en origen, `restore1` y `restore2`):

```
consents           2  09006dcda6a08b4a80232bf5505b7fff
quotes             2  438a593cc1c3d6bf0755ceb7992fd78c
rate_limits        1  d2b8c8f7757716e3e17b4a5931a4894a
schema_migrations  3  f1ee9c5b7566dbb55babc7ce76a6c03c
```

Hallazgo del simulacro: la primera versión de `backup.sh` usaba `--databases`, que agrega `USE <base origen>` y habría restaurado SOBRE la base de origen en lugar de la base vacía. Se corrigió (sin `--databases`) y se repitió el simulacro. El procedimiento automatizado equivalente está en `apps/api/tests/Backup/EncryptedBackupTest.php` (ida y vuelta con conteos y sumas) y `ops/backup/test/backup.test.sh`.

Pendiente antes del lanzamiento: repetir con el respaldo del hosting real (clave real, cron real) y registrar la fecha aquí.
