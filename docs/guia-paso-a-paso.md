# Guía paso a paso: de tu computador a guardiavirtual.co

Para quién: el desarrollador (tú), con los dueños como apoyo en lo que solo ellos pueden entregar. Nada de esto cuesta dinero, salvo la revisión del abogado (Fase B, paso B12).

Datos del hosting ya confirmados (ver `docs/hosting-capabilities.md`): Latinoamérica Hosting, servidor `host43.latinoamericahosting.com`, cPanel, dominio `guardiavirtual.co` con SSL activo, PHP 8.3 disponible, cron disponible, SSH NO disponible, FTPS en el puerto 21. En todo el texto, reemplaza `CUENTA` por tu usuario de cPanel (aparece arriba a la derecha o en "Información general") y `guardiavirtual.co` si el dominio fuera otro.

Cómo leer esta guía: se hace EN ORDEN. La Fase A publica la vitrina (lo que esperan los clientes) y no necesita base de datos, correo ni abogado. La Fase B enciende el cotizador y solo se empieza cuando la Fase A está estable.

Marca cada casilla al terminar. Si algo falla, no sigas: pega el mensaje de error en la conversación.

---

## Antes de empezar: cuentas y herramientas

- [ ] Cuenta de GitHub con acceso al repositorio (el que ejecutará las Actions).
- [ ] Acceso a cPanel del hosting (usuario y contraseña de los dueños).
- [ ] Un gestor de contraseñas gratuito (por ejemplo Bitwarden: bitwarden.com > Get started). Aquí guardarás TODAS las contraseñas y claves de esta guía. Nunca en el repositorio, nunca en chats.
- [ ] Cuenta gratuita de Cloudflare (cloudflare.com > Sign up). Solo se usa para Turnstile (anti-spam del cotizador). No hace falta cambiar los DNS del dominio ni mover el sitio.
- [ ] En tu computador: `git`, `pnpm`, `openssl` y `php` (con la extensión sodium). En Fedora: `sudo dnf install php-cli openssl`. Comprueba con `php -m | grep -i sodium`.

---

# FASE A: publicar la vitrina

Meta: que `https://guardiavirtual.co` muestre el sitio. El cotizador queda apagado.

## A1. Subir el código a GitHub

El repositorio local tiene 9 commits sin subir y su remoto se llama `fork` (`https://github.com/Mayday3003/guardia-virtual.git`). El diseño del proyecto menciona `GVCOL/guardia-virtual`. Decide cuál es el repositorio definitivo, porque ahí correrán las Actions.

1. En la terminal, dentro de la carpeta `guardia-virtual`:
   ```
   git remote -v
   ```
2. Si el repositorio definitivo es el de `fork`: `git push fork main`.
3. Si es `GVCOL/guardia-virtual`: `git remote add origin https://github.com/GVCOL/guardia-virtual.git` y luego `git push -u origin main`.
4. Abre el repositorio en el navegador, pestaña "Actions": debe aparecer una ejecución de "CI". Espera a que termine en verde. Si falla, avisa antes de seguir.

Nota: en repositorios privados con cuenta gratuita, GitHub no permite reglas de protección de rama ni revisores del entorno. Si es tu caso, salta A3.2 y A3.3.

## A2. Respaldar lo que ya haya en el hosting

El primer despliegue sobrescribe archivos con el mismo nombre dentro de `public_html/`.

1. cPanel > Administrador de archivos (File Manager) > entra a `public_html`.
2. Si hay archivos (un `index.html` de bienvenida, un sitio anterior, WordPress): selecciónalos todos > botón "Comprimir" (Compress) > "Zip Archive" > guarda el `.zip` y descárgalo a tu computador.
3. Anota si existe un `.htaccess` previo (activa "Settings" > "Show Hidden Files (dotfiles)" arriba a la derecha para verlo).

## A3. Cuenta FTP y secretos de GitHub

### A3.1 Crear la cuenta FTP dedicada (no uses la cuenta principal de cPanel)

1. cPanel > Cuentas FTP (FTP Accounts) > "Agregar cuenta FTP".
2. Inicio de sesión: `deploy` (queda `deploy@guardiavirtual.co`).
3. Contraseña: botón "Generador de contraseñas", cópiala al gestor de claves.
4. Directorio: déjalo VACÍO o pon solo la carpeta de inicio (`/home/CUENTA`). Debe llegar a `public_html/` y, en la Fase B, a `guardia-app/`. No lo restrinjas a `public_html`.
5. "Crear cuenta FTP". Anota: servidor `host43.latinoamericahosting.com`, puerto 21, usuario `deploy@guardiavirtual.co`.

### A3.2 Crear el entorno `production` en GitHub

1. Repositorio > Settings > Environments > "New environment" > nombre exacto: `production` > "Configure environment".
2. En "Environment secrets" > "Add environment secret", crea los tres:
   - `DEPLOY_HOST` = `host43.latinoamericahosting.com`
   - `DEPLOY_USER` = `deploy@guardiavirtual.co`
   - `DEPLOY_PASSWORD` = la contraseña del paso A3.1
3. En "Environment variables" > "Add environment variable":
   - `DEPLOY_WEB_DIR` = `public_html/` (con la barra final)
   - `SITE_URL` = `https://guardiavirtual.co` (sin barra final)
4. (Opcional) "Deployment branches and tags" > "Selected branches" > `main`.

### A3.3 Variables de build (de REPOSITORIO, no del entorno)

1. Repositorio > Settings > Secrets and variables > Actions > pestaña "Variables" > "New repository variable":
   - `NEXT_PUBLIC_SITE_URL` = `https://guardiavirtual.co` (EXACTAMENTE igual a `SITE_URL`)
   - `NEXT_PUBLIC_WHATSAPP_NUMBER` = el número de WhatsApp en solo dígitos con prefijo de país, por ejemplo `573001234567`
   - `NEXT_PUBLIC_CONTACT_EMAIL` = el correo de contacto de los dueños
2. NO crees todavía `NEXT_PUBLIC_QUOTER_ENABLED`. Sin ella el cotizador queda apagado.

### A3.4 Proteger `main` (solo si el repositorio lo permite)

1. Settings > Branches > "Add branch ruleset" (o "Add rule") > rama `main`.
2. Marca "Require a pull request before merging" y "Require status checks to pass" > agrega el chequeo `ci`.

## A4. Contenido mínimo antes de publicar

Con lo que hay hoy, el sitio saldría con imágenes de prueba que dicen "IMAGEN DE PRUEBA". El despliegue lo impide a propósito: con `NEXT_PUBLIC_SITE_URL` definido, el build falla si algún producto o proyecto usa `placeholder/`. Tienes dos caminos:

- Camino recomendado: pedir a los dueños 4 a 6 fotos reales (ver A4.1) y cargarlas.
- Camino rápido para mostrar algo hoy: publicar la vitrina SIN productos ni proyectos (se muestran como "Próximamente"). Para eso, en `apps/web/content/products/*.json` y `apps/web/content/projects/*.json` pon `"draft": true`, haz commit y push.

### A4.1 Qué pedir a los dueños

- 1 a 3 fotos de cada producto principal (cámara exterior, domo, grabador, kit), con buena luz y fondo limpio. Mínimo 1600 píxeles de ancho.
- 2 a 4 fotos de instalaciones terminadas (fachada, local, conjunto), con permiso del cliente.
- Una foto de los dueños trabajando o instalando.
- Un párrafo con su historia (cuántos años, de dónde son, por qué hacen todo ellos).
- Logo nítido en PNG o SVG (el actual es un JPG de baja resolución).

### A4.2 Cargar las fotos (cuando lleguen)

1. Copia cada foto a `apps/web/images-src/` con nombre en minúsculas, sin tildes ni espacios: `camara-exterior-frente.jpg`.
2. Edita `apps/web/content/products/camara-exterior.json`: cambia `"images": ["placeholder/camara"]` por `"images": ["camara-exterior-frente"]` (sin extensión) y deja `"draft": false`.
3. Haz lo mismo con los proyectos y servicios.
4. Borra la carpeta `apps/web/images-src/placeholder/` y `apps/web/tests/fixtures/images-src/brand/` si ya no la usas.
5. Prueba local: `pnpm --filter @guardia/web build` debe terminar sin errores.
6. En `apps/web/src/app/nosotros/page.tsx` escribe la historia real y BORRA el elemento oculto `data-pending="nosotros"`.
7. `git add`, `git commit -m "feat(web): add real photos and about text"`, `git push`.

## A5. Primer despliegue de la vitrina

1. Repositorio > pestaña "Actions" > en la izquierda "Deploy web" > botón "Run workflow" > rama `main` > "Run workflow".
2. Abre la ejecución. Debe pasar `build` y luego `deploy`. En `deploy`, el paso "Upload via FTPS" tarda unos minutos la primera vez.
3. Si falla, lee el primer paso en rojo. Causas comunes: variable vacía (el mensaje dice cuál), contraseña FTP mal pegada, o un producto que aún usa `placeholder/`.

## A6. Verificar en vivo

1. Abre `https://guardiavirtual.co` en el navegador y en tu celular con datos móviles.
2. En la terminal:
   ```
   curl -IL http://guardiavirtual.co/        # debe terminar en 200 y pasar a https
   curl -I https://guardiavirtual.co/        # debe mostrar Strict-Transport-Security y Content-Security-Policy
   curl -I https://guardiavirtual.co/ruta-que-no-existe/   # debe responder 404
   sh ops/deploy/verify-site.sh https://guardiavirtual.co
   ```
3. Si ves error 500: `.htaccess` rechazado por LiteSpeed. En cPanel > Administrador de archivos > abre `public_html/.htaccess`, y en el editor busca la línea problemática (Apache/LiteSpeed no lo dice por pantalla; mira cPanel > Errores (Errors) al final). Avisa y lo corregimos.
4. Comparte el enlace por WhatsApp a ti mismo: debe verse la vista previa con el logo.
5. Pasa el sitio por https://pagespeed.web.dev con tu dominio (gratis).

Hito: la vitrina está publicada. Puedes avisar a los clientes.

---

# FASE B: encender el cotizador

No empieces la Fase B hasta tener en mano: los precios reales aprobados por escrito, y un abogado que revise la política de datos. Sin eso el sitio se niega a compilar con el cotizador activo, por diseño.

## B1. PHP 8.3 y extensiones

1. cPanel > Seleccionar versión de PHP (Select PHP Version).
2. En el selector de arriba elige `8.3` (no "native") > "Set as current".
3. Pestaña "Extensiones": marca `pdo_mysql`, `mbstring`, `openssl`, `curl`, `sodium`, `ctype`, `filter`, `hash` (y `gd`, `zip`, `xml` si existen).
4. Pestaña "Opciones": `max_execution_time` = 60 o más, `memory_limit` = 128M o más. Anota los valores en `docs/hosting-capabilities.md`.

## B2. Base de datos

1. cPanel > Asistente de bases de datos MySQL (MySQL Database Wizard).
2. Paso 1: nombre `guardia` (queda `CUENTA_guardia`) > "Siguiente".
3. Paso 2: usuario `usuario` (queda `CUENTA_usuario`) y contraseña con el botón "Generador de contraseñas". Cópiala al gestor de claves > "Crear usuario".
4. Paso 3: marca "TODOS LOS PRIVILEGIOS" > "Siguiente".

## B3. Buzones de correo

1. cPanel > Cuentas de correo > "Crear".
2. Crea `cotizaciones@guardiavirtual.co` (remitente del cotizador), con contraseña larga (al gestor de claves).
3. Crea `privacidad@guardiavirtual.co` (canal de derechos del titular de datos, exigido por la Ley 1581).
4. Entra a Webmail con cada una una vez para confirmar que abren.
5. cPanel > Entregabilidad de correo (Email Deliverability) > "Administrar" en `guardiavirtual.co`. Si SPF o DKIM dicen "problema", botón "Instalar el valor sugerido" (o "Reparar").
6. DMARC: cPanel > Editor de zona (Zone Editor) > "Administrar" > "Agregar registro" > tipo `TXT`, nombre `_dmarc`, valor `v=DMARC1; p=none; rua=mailto:privacidad@guardiavirtual.co`.

## B4. Turnstile (anti-spam, gratis)

1. dash.cloudflare.com > menú izquierdo "Turnstile" > "Add widget".
2. Nombre: `guardiavirtual`. Hostname: `guardiavirtual.co`. Widget Mode: Managed. "Create".
3. Copia la "Site Key" (pública) y la "Secret Key" (privada) al gestor de claves.

## B5. Generar los secretos (en tu computador)

```
openssl rand -hex 32     # guarda el resultado como ip_hash_secret
openssl rand -hex 32     # guarda OTRO resultado como privacy_hash_secret
php ops/backup/decrypt-dump.php keygen
```

El último comando imprime `PUBLIC_KEY=` y `SECRET_KEY=`.

- `SECRET_KEY`: al gestor de claves Y una copia en papel o USB guardada aparte. NUNCA al hosting ni a GitHub. Si la pierdes, todos los respaldos son ilegibles.
- `PUBLIC_KEY`: va en `config.php`.
- Los dos `hash_secret` no se cambian después de lanzar.

## B6. Crear `config.php` en el hosting

1. cPanel > Administrador de archivos > carpeta de inicio (`/home/CUENTA`, NO `public_html`).
2. Botón "+ Carpeta" > `guardia-config` > crear. Clic derecho sobre ella > "Permisos" > `700`.
3. Entra a `guardia-config` > "+ Archivo" > `config.php` > crear. Clic derecho > "Editar".
4. Pega el contenido de `apps/api/config.example.php` y reemplaza cada `CAMBIAR`:

   | Clave | Valor |
   |---|---|
   | `db.dsn` | `mysql:host=localhost;dbname=CUENTA_guardia;charset=utf8mb4` |
   | `db.user`, `db.pass` | `CUENTA_usuario` y su contraseña (B2) |
   | `smtp` | `host` `guardiavirtual.co`, `port` 465, `secure` `ssl`, `user` y `from_email` `cotizaciones@guardiavirtual.co`, `pass` (B3), `from_name` `Guardia Virtual` |
   | `company_name` | `Guardia Virtual` (o la razón social que confirme el abogado) |
   | `privacy_contact_email` | `privacidad@guardiavirtual.co` |
   | `status_dir` | `/home/CUENTA/guardia-status` |
   | `backup` | `dir` `/home/CUENTA/guardia-backups`, `public_key` el `PUBLIC_KEY` (B5), `keep` 7 |
   | `company_contact` | `phone`, `whatsapp` y `email` reales (rechaza `CAMBIAR` y `@example.com`) |
   | `turnstile_secret` | la Secret Key de B4 |
   | `ip_hash_secret`, `privacy_hash_secret` | los dos valores de B5 |
   | `owners_emails` | los correos reales de los dueños |
   | `site_origin` | `https://guardiavirtual.co` |
   | `allow_missing_origin`, `turnstile_dev_bypass` | `false` |
   | `policy_versions` | se completa en B13, antes de activar |

5. "Guardar cambios". Clic derecho en `config.php` > "Permisos" > `600`.

## B7. Variables y primer despliegue del API

1. GitHub > Settings > Secrets and variables > Actions > Variables > "New repository variable":
   - `DEPLOY_API_APP_RELATIVE_PATH` = `../../guardia-app`
2. Settings > Environments > `production` > "Add environment variable":
   - `DEPLOY_API_PUBLIC_DIR` = `public_html/api/`
   - `DEPLOY_API_APP_DIR` = `guardia-app/`
3. Actions > "Deploy API" > "Run workflow" > `main`. Vigila el primer despliegue completo.
4. Antes de seguir: en la ejecución, sección "Artifacts" > descarga `api-deploy` > ábrelo y confirma que NO hay `tests/`, `phpunit`, ni `config*.php`, y que `public/app-root.php` contiene `../../guardia-app`.
5. En el Administrador de archivos debe existir `/home/CUENTA/guardia-app/` (fuera de `public_html`) y `public_html/api/quote.php`.

## B8. Crear las tablas (cron de un solo uso)

1. cPanel > Tareas Cron (Cron Jobs) > "Agregar nueva tarea cron".
2. Elige "Una vez por minuto" y en "Comando" pega:
   ```
   /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/migrate.php > /home/CUENTA/migrate.log 2>&1
   ```
3. "Agregar nueva tarea cron". Espera 2 minutos.
4. Administrador de archivos > abre `/home/CUENTA/migrate.log`: debe decir `Migrations applied: 6`.
5. phpMyAdmin (cPanel > phpMyAdmin) > base `CUENTA_guardia`: deben existir `schema_migrations`, `consents`, `quotes`, `rate_limits`, `admins`, `admin_login_attempts`, `privacy_log`.
6. BORRA la tarea cron (lista de tareas > "Eliminar") y borra `migrate.log`.

## B9. Primer administrador (el dueño)

1. El dueño crea, en el Administrador de archivos, el archivo `/home/CUENTA/clave-admin.txt` con UNA línea: su contraseña de al menos 12 caracteres. Permisos `600`.
2. Cron de un solo uso:
   ```
   /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/create-admin.php dueno@guardiavirtual.co --stdin < /home/CUENTA/clave-admin.txt > /home/CUENTA/admin.log 2>&1
   ```
   (reemplaza el correo por el del dueño). Si el cron de tu hosting no acepta `<`, avisa y vemos otra vía.
3. Revisa `admin.log` (debe confirmar la creación). Borra `clave-admin.txt`, `admin.log` y la tarea cron.
4. Protege la carpeta del panel con una segunda contraseña (gratis): cPanel > Privacidad de directorios (Directory Privacy) > `public_html/api/admin` > marca "Proteger con contraseña" > crea un usuario y contraseña distintos de la cuenta del panel.
5. Prueba: `https://guardiavirtual.co/api/admin/` pide primero esa contraseña y después el inicio de sesión del panel.
6. Cuidado: cPanel guarda esa protección editando `public_html/api/admin/.htaccess`, que también es un archivo del despliegue del API. Mientras ese archivo no cambie en el repositorio, el despliegue no lo vuelve a subir. Después de CADA "Deploy API" repite la prueba del punto 5; si la contraseña extra ya no se pide, repite el punto 4.

## B10. Cron diario de retención y respaldo

cPanel > Tareas Cron: crea estas dos con "Una vez al día" (o configura hora/minuto a mano), exactamente así:

```
15 3 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/purge.php >/dev/null
30 3 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/backup-dump.php >/dev/null
```

Y una tercera, el recordatorio de precios (ver B12b). cPanel usa la hora del servidor, que puede no ser la de Colombia: si el servidor está en UTC, las 9:00 de Colombia son las 14:00. Revisa la hora del servidor en cPanel > Tareas Cron (arriba dice "Hora del servidor") y ajusta:

```
0 14 * * * /usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/price-reminder.php >/dev/null
```

El correo solo sale si ese día (hora de Colombia) todavía no se publicaron los precios. Revisa que exista `price-reminder.status` en `/home/CUENTA/guardia-status/`.

Además, en cPanel > "Correo de contacto" (Contact Information) deja un correo que alguien lea: ahí llegan los errores de estas tareas.

Al día siguiente, revisa en `/home/CUENTA/guardia-status/` que `purge.status` y `backup.status` existan y sean recientes, y que haya un `.sql.gvbk` en `/home/CUENTA/guardia-backups/`.

## B11. Descargar respaldos a un lugar externo (semanal)

Un respaldo que solo vive en el mismo hosting no sirve si el hosting falla.

1. Instala FileZilla (gratis) en un computador de los dueños.
2. Archivo > Gestor de sitios > nuevo sitio: protocolo "FTP", servidor `host43.latinoamericahosting.com`, puerto 21, cifrado "Requerir FTP explícito sobre TLS", usuario y contraseña de la cuenta `deploy@`.
3. Descarga `guardia-backups/` a una carpeta del computador (y mejor aún, a un disco externo).
4. Una vez: haz el simulacro de restauración con `php ops/backup/decrypt-dump.php decrypt ...` (ver `ops/backup/restore.md`) y anota la fecha.

## B12. Revisión legal y precios (lo que desbloquea el cotizador)

1. Reglas fijas (NO los precios del día): pide a los dueños el valor de instalación por cámara de cada nivel, el margen mínimo sobre el costo (`pricing.minMarginPct`) y los días de vigencia (`pricing.priceValidDays`, `pricing.quoteValidDays`); edita `packages/pricing/rules/cameras.json` y pon `meta.placeholder` en `false`. Los precios de cámaras y grabadores ya no están en este archivo: los publican los dueños cada día (B12b). Comprueba: `pnpm --filter @guardia/pricing check:pricing-ready` en verde. Los dueños aprueban por escrito (mensaje de WhatsApp basta).
2. Abogado: es el único costo posible. Entrégale `docs/legal/` completo y `docs/legal/preguntas-para-abogado.md`. Debe revisar la política de tratamiento, el aviso de privacidad, el formato de autorización y el procedimiento de derechos del titular. Dos puntos a incluir en la consulta: (a) el servidor está en Alemania (Hetzner), así que la política debe cubrir la transferencia internacional; (b) Cloudflare Turnstile recibe la IP del visitante. Pregúntale también si la empresa debe inscribir sus bases de datos en el Registro Nacional de Bases de Datos de la SIC.
3. Cuando el abogado apruebe, aplica sus cambios en `docs/legal/politica-tratamiento-datos.md` (sin `BORRADOR`, `{{` ni `[VALIDAR CON ABOGADO`). Comprueba: `pnpm --filter @guardia/web check:policy`.

## B12b. Precios del día (los publican los dueños)

Los precios de cámaras y grabadores salen del promedio de mercado del día menos un descuento, nunca por debajo del costo del proveedor más el margen mínimo. Si no hay precios publicados (o la última publicación tiene más de `priceValidDays` días), el cotizador no calcula y manda al cliente a WhatsApp.

Cada día los dueños hacen esto (5 minutos):

1. Entran a `https://guardiavirtual.co/api/admin/` y tocan "Precios del día".
2. Para cada una de las 6 partidas (cámara y grabador, en nivel básico, estándar y premium) escriben:
   - el costo que les cobra su proveedor, en pesos (se llena solo con el de la última publicación; confírmenlo);
   - el descuento sobre el promedio de mercado (0 a 50 %);
   - de 3 a 5 precios de mercado encontrados hoy en Google, cada uno con su fuente (el enlace https o el nombre de la tienda). Se pueden escribir como `1.200.000` o `1200000`.
3. Tocan "Ver vista previa". Aún no se guarda nada. Revisan el promedio, el precio al cliente y las advertencias:
   - "una referencia se aleja más de 40 % de la mediana": probablemente un precio mal copiado o un producto distinto; corríjanlo.
   - "el precio cambia más de 15 %": confirmen que es real.
   - "se aplicó el piso": el mercado está tan bajo que el precio al cliente queda en costo más margen.
4. Tocan "Publicar precios". Si había advertencias, antes marcan la casilla de confirmación.
5. Para ver o auditar publicaciones anteriores: "Historial de precios".

Recordatorio: si a la hora del cron (B10) no se publicaron precios ese día, llega un correo a los dueños con el enlace.

Antes de encender el cotizador (B14) debe haber al menos una publicación real: haz una de prueba con precios verdaderos y comprueba `curl -s https://guardiavirtual.co/api/prices` (debe responder `ok: true` con 6 precios y sin costos ni fuentes).

## B13. Registrar la versión de la política (ANTES de encender)

1. `POLICY_EFFECTIVE_DATE=2026-12-20 pnpm --filter @guardia/web policy:entry` (usa la fecha de vigencia real). Imprime una línea como `'2026-12' => 'abc123...'`.
2. cPanel > Administrador de archivos > `guardia-config/config.php` > Editar > pega esa línea dentro de `policy_versions` > Guardar.

## B14. Encender el cotizador

1. GitHub > Settings > Secrets and variables > Actions > Variables > repositorio:
   - `NEXT_PUBLIC_QUOTER_ENABLED` = `true`
   - `NEXT_PUBLIC_TURNSTILE_SITE_KEY` = la Site Key de B4
   - `POLICY_EFFECTIVE_DATE` = la misma fecha de B13
2. Prueba del centinela (que el sitio no borra el API): en el Administrador de archivos crea `public_html/api/sentinel.txt`.
3. Actions > "Deploy web" > "Run workflow". Debe pasar `check:pricing-ready` y `check:policy`.
4. Confirma que siguen existiendo `public_html/api/sentinel.txt`, `quote.php` y `.ftp-deploy-sync-state.json`. Borra el centinela.
5. Comprobaciones:
   ```
   curl -i https://guardiavirtual.co/api/quote                 # 405 y "Allow: POST"
   curl -i https://guardiavirtual.co/api/prices                # 200 con precios (503 si no hay publicación vigente)
   curl -I https://guardiavirtual.co/api/app-root.php          # 403 o 404
   curl -I https://guardiavirtual.co/api/config.php            # 403 o 404
   curl -I https://guardiavirtual.co/cotizar/                  # 200
   curl -I https://guardiavirtual.co/politica-de-datos/        # 200
   ```

## B15. Prueba de punta a punta

1. En `https://guardiavirtual.co/cotizar/` haz una cotización completa con tu propio correo (Gmail) y tu celular.
2. Debe verse la pantalla de éxito; debe llegar el correo con el PDF adjunto a tu Gmail; y el aviso a los correos de los dueños (revisa spam).
3. En Gmail abre el correo > tres puntos > "Mostrar original" y confirma `SPF: PASS`, `DKIM: PASS`, `DMARC: PASS`.
4. Entra a `https://guardiavirtual.co/api/admin/` y comprueba que la cotización aparece.
5. Borra la cotización de prueba (`docs/legal/procedimiento-derechos-titular.md`, comando `bin/subject-request.php` por cron de un solo uso) y confirma en phpMyAdmin que no quedó en `quotes` ni `consents`.
6. Prueba de límite: 6 envíos seguidos; el sexto debe responder "demasiadas solicitudes".

Hito: cotizador en producción.

---

# Mantenimiento

Cada semana (15 minutos):
- [ ] `purge.status` y `backup.status` en `guardia-status/` con menos de 26 horas.
- [ ] Descargar los respaldos nuevos al disco externo.
- [ ] Revisar las cotizaciones nuevas en el panel.
- [ ] Mirar los PR de Dependabot en GitHub y fusionar los que pasen CI.

Cada mes:
- [ ] Revisar el log de errores de PHP (cPanel > Errores).
- [ ] Cambiar contraseñas si alguien dejó de trabajar con el negocio.

Si algo se rompe tras un despliegue: Actions > "Deploy web" (o "Deploy API") > "Run workflow" > en `ref` escribe el commit anterior que funcionaba.

Para apagar el cotizador en una emergencia: pon `NEXT_PUBLIC_QUOTER_ENABLED` en `false` y vuelve a ejecutar "Deploy web".

---

# Referencias

Todo esto sale de `docs/hosting-setup.md`, `ops/deploy/README.md`, `ops/backup/README.md` y de las listas `docs/launch-checklist-*.md`. Si una lista contradice esta guía, manda la lista.
