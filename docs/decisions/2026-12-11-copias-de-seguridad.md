# Decision: destino de las copias de seguridad

Fecha: 2026-12-11. Estado: elegido, falta configurarlo.

## Decision

Las copias siguen el diseno de `ops/backup/README.md` (opcion a): `bin/backup-dump.php` genera dentro
del hosting un volcado cifrado con libsodium (solo vive la clave publica en el hosting). Una maquina
de los propietarios lo descarga por FTPS/SFTP con `rclone` y lo sube a **Cloudflare R2**, ademas de
guardarlo localmente. La clave privada nunca sale de los propietarios.

## Por que R2 y no Backblaze B2

- Ya usamos Cloudflare (Turnstile): no se suma un proveedor nuevo a la politica de datos.
- Sin costo por descarga (el simulacro de restauracion no cuesta) y con capa gratuita muy por encima
  del tamano de la base (kilobytes hoy).
- Compatible con S3 y con `rclone` (`BACKUP_RCLONE_REMOTE=r2:guardia-backups`).
- El proveedor solo guarda archivos cifrados que no puede leer, asi que su papel sobre datos personales
  es minimo. B2 serviria igual; no hay una razon tecnica fuerte para preferirlo.

## Que falta hacer (propietarios)

1. Crear la cuenta y el bucket en R2 (considerar la jurisdiccion de la UE) y una credencial con permiso
   solo sobre ese bucket.
2. Generar el par de claves con `php ops/backup/decrypt-dump.php keygen`; guardar la clave privada en un
   gestor de claves y una copia sin conexion.
3. Configurar el remoto en `rclone config` y la tarea que descarga y sube (ver `ops/backup/README.md`).
4. Hacer un simulacro de restauracion y anotarlo en `ops/backup/restore.md`.
5. Hasta que esto este hecho, la politica de datos no debe afirmar que las copias existen.
