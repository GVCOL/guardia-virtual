# Puesta en marcha del hosting (sin SSH)

Guía en orden para dejar el API y el panel de los dueños funcionando en cPanel. Reúne lo que está repartido en `ops/deploy/README.md`, `ops/backup/README.md`, `apps/api/README.md` y las listas de lanzamiento. Reemplace `CUENTA` por el usuario de cPanel (carpeta de inicio `/home/CUENTA`). Si algo de aquí contradice una lista de lanzamiento, manda la lista.

Nada de esto se hace con datos reales en el repositorio: `config.php`, las claves y las contraseñas viven solo en el hosting y en el gestor de claves de los dueños.

## 0. Antes de empezar

- [ ] Cuenta FTP nueva que llegue a `public_html/` y a `guardia-app/` (raíz en `/home/CUENTA`). Ver `ops/deploy/README.md`.
- [ ] Variables y secretos de GitHub creados (repositorio y entorno `production`).
- [ ] Deploy web y Deploy API en verde. Este último deja `public_html/api/` y `guardia-app/`.

## 1. PHP en cPanel (PHP Selector)

1. cPanel > Select PHP Version: elegir 8.3 explícito (no "native").
2. Marcar `pdo_mysql`, `mbstring`, `openssl`, `curl`, `sodium`, `ctype`, `filter`, `hash` (y `gd`, `zip`, `xml` si aparecen; Dompdf las aprovecha).
3. En Opciones, anotar `memory_limit` y `max_execution_time`. El PDF se diseñó asumiendo 128M; si el valor es menor, ver `docs/decisions/0001-pdf-library.md`. Pedir al menos 60 s de tiempo de ejecución.
4. Registrar los valores en `docs/hosting-capabilities.md`.

## 2. Base de datos

1. cPanel > Manage My Databases: crear la base (queda como `CUENTA_guardia`), un usuario (`CUENTA_usuario`) con contraseña larga y asignarlo a la base con todos los privilegios.
2. Guardar la contraseña en el gestor de claves.

## 3. Generar los secretos

En su computador (no en el hosting):

```bash
openssl rand -hex 32   # ip_hash_secret
openssl rand -hex 32   # privacy_hash_secret (DISTINTO del anterior)
php ops/backup/decrypt-dump.php keygen   # imprime PUBLIC_KEY= y SECRET_KEY=
pnpm --filter @guardia/web policy:entry  # línea para policy_versions (con la política ya revisada)
```

- `SECRET_KEY` del respaldo: gestor de claves más una copia offline. NUNCA en el hosting ni en el repositorio. Perderla es perder todos los respaldos.
- `ip_hash_secret` y `privacy_hash_secret`: si se cambian después, los registros viejos dejan de coincidir.
- `policy:entry` solo sirve cuando la política ya no es un borrador; el sitio con el cotizador encendido se niega a compilar con una política en borrador.

## 4. Crear `config.php`

Con el File Manager de cPanel, crear la carpeta `/home/CUENTA/guardia-config/` (permisos 700) y dentro `config.php` (permisos 600), partiendo de `apps/api/config.example.php`. Valores:

| Clave | Valor |
|---|---|
| `db.dsn` | `mysql:host=localhost;dbname=CUENTA_guardia;charset=utf8mb4` |
| `db.user` / `db.pass` | el usuario y la contraseña del paso 2 |
| `smtp` | `host` = `guardiavirtual.co`, `port` = 465, `secure` = `ssl`, `user` y `pass` del buzón dedicado (por ejemplo `cotizaciones@guardiavirtual.co`), `from_email` igual al usuario, `from_name` = `Guardia Virtual`. Todas las claves son obligatorias en producción |
| `company_name` | `Guardia Virtual` (o la razón social, cuando el abogado la confirme) |
| `privacy_contact_email` | el correo de privacidad |
| `status_dir` | `/home/CUENTA/guardia-status` |
| `backup` | `dir` = `/home/CUENTA/guardia-backups`, `public_key` = el `PUBLIC_KEY` del paso 3, `keep` = 7 |
| `company_contact` | `phone`, `whatsapp` (`+57 302 855 7777`) y `email` reales. El código rechaza los textos `CAMBIAR` y los `@example.com` |
| `turnstile_secret` | la clave secreta de Cloudflare Turnstile |
| `ip_hash_secret` | el primer valor del paso 3 |
| `privacy_hash_secret` | el segundo valor del paso 3 |
| `owners_emails` | los correos de los dueños (lista) |
| `policy_versions` | la línea de `policy:entry`. Se agrega ANTES de desplegar el sitio con la política nueva |
| `site_origin` | `https://guardiavirtual.co` (igual a `NEXT_PUBLIC_SITE_URL`, sin barra final) |
| `allow_missing_origin`, `turnstile_dev_bypass` | `false` |

Nunca se sube por FTP desde el repositorio: el despliegue excluye `config.php`.

## 5. Tareas de cron de un solo uso (cPanel > Cron Jobs)

Programar cada una para el minuto siguiente, revisar el resultado y BORRAR la tarea.

1. Migraciones (001 a 006):
   `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/migrate.php > /home/CUENTA/migrate.log 2>&1`
   El log debe decir `Migrations applied: N`. Verificar las tablas en phpMyAdmin y borrar `migrate.log`.
2. Primer administrador: el dueño escribe él mismo el archivo `/home/CUENTA/ruta-privada/clave.txt` (una línea, mínimo 12 caracteres, permisos 600) y se programa:
   `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/create-admin.php dueno@guardiavirtual.co --stdin < /home/CUENTA/ruta-privada/clave.txt > /home/CUENTA/admin.log 2>&1`
   Después borrar `clave.txt`, `admin.log` y la tarea. Si cPanel no admite `<` en el cron, no improvisar: avisar al desarrollador (ver `docs/launch-checklist-phase2.md`).

## 6. Tareas de cron recurrentes

Las dos corren todos los días y se dejan activas (`ops/backup/README.md`):

```
15 3 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/purge.php >/dev/null
30 3 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/backup-dump.php >/dev/null
```

Revisar cada semana que `status_dir/purge.status` y `backup.status` tengan menos de 26 horas, y descargar los respaldos cifrados a una máquina de los dueños.

## 7. Comprobaciones

```bash
curl -i https://guardiavirtual.co/api/quote            # 405 con Allow: POST
curl -I https://guardiavirtual.co/api/app-root.php     # 403 o 404
curl -I https://guardiavirtual.co/api/config.php       # 403 o 404
curl -I https://guardiavirtual.co/api/admin/           # 303 hacia el inicio de sesión
```

- La carpeta `guardia-app/` no debe existir dentro de `public_html/`.
- El panel `/api/admin/` responde aunque `NEXT_PUBLIC_QUOTER_ENABLED` sea `false`: queda activo en cuanto el API está desplegado (ver `docs/security-notes.md`).
- Con el cotizador apagado, nadie llama a `/api/quote`, pero el panel y el API ya existen.

## 8. Correo (SPF, DKIM, DMARC)

cPanel > Email Deliverability: dejar el dominio sin avisos. Probar enviando una cotización a un Gmail y a un correo corporativo y revisar que llega a la bandeja principal con el PDF adjunto.

## 9. Activar el cotizador (último paso)

Solo con precios reales (`placeholder: false`), política revisada por el abogado, clave de Turnstile y todo lo anterior verificado:

1. Variables de repositorio: `NEXT_PUBLIC_QUOTER_ENABLED=true`, `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, `POLICY_EFFECTIVE_DATE` (AAAA-MM-DD).
2. Ejecutar Deploy web y seguir `docs/launch-checklist-quoter.md` y `docs/launch-checklist-phase2.md`.
