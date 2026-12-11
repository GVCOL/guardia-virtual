# API de Guardia Virtual

API en PHP 8.3. Por ahora contiene el estimador de cámaras (`src/Pricing`), que replica exactamente el cálculo de `packages/pricing` (matemática entera).

## Desarrollo sin PHP instalado

No hace falta instalar PHP ni Composer: `bin/dev` los ejecuta en contenedores podman sin privilegios.

```bash
apps/api/bin/dev composer install --no-interaction --prefer-dist
apps/api/bin/dev phpunit
apps/api/bin/dev php -v
```

- Ejecutar siempre primero `apps/api/bin/dev composer install` y solo después `phpunit` (sin `vendor/` no hay PHPUnit). Lo mismo aplica a la ejecución equivalente a CI.
- Subcomandos: `composer`, `php`, `phpunit`, `serve`.
- Usar siempre `composer install` (nunca `update`) para respetar `composer.lock`.
- Las dependencias están fijadas a versiones exactas con al menos 7 días de publicadas.

## Reglas de precios

Las pruebas leen `packages/pricing/rules/cameras.json` y `fixtures/cameras-cases.json` por ruta relativa. En el despliegue, las reglas se copian a `apps/api/rules/`.

## Base de datos y pruebas

La imagen local de PHP se define en `Containerfile` (PHP 8.3 con `pdo_mysql`); `bin/dev` la construye la primera vez y la reconstruye si el archivo cambia.

Las pruebas de base de datos (`tests/Db`) leen `TEST_DB_DSN`, `TEST_DB_USER` y `TEST_DB_PASS`. Sin ellas se reportan como OMITIDAS (no verdes en silencio). Cada prueba crea y borra su propia base `guardia_test_<aleatorio>`; se niega a usar un DSN con otro nombre de base.

```bash
apps/api/bin/dev composer install --no-interaction --prefer-dist   # primero, si no hay vendor/
apps/api/bin/test-db start        # MariaDB 11.4 desechable en 127.0.0.1:33306, clave aleatoria
eval "$(apps/api/bin/test-db env)" # exporta TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASS
apps/api/bin/dev phpunit
apps/api/bin/test-db stop
```

El usuario de pruebas necesita permiso para crear bases (en el helper es `root` del contenedor). Nunca apuntar estas variables a la base de producción. En CI, el trabajo `api` levanta un servicio `mariadb:11.4`.

## Retención y respaldo (cron)

- `bin/purge.php` (solo CLI, `GUARDIA_CONFIG`): `Purger::run` borra cotizaciones con `purge_after` anterior a hoy (UTC; las de hoy y futuras se conservan) y luego los `consents` sin cotizaciones, en lotes de 500 y una sola transacción; `Purger::purgeRateLimits` borra ventanas de `rate_limits` de más de 2 días. Imprime solo conteos.
- `bin/backup-dump.php` (solo CLI): volcado lógico con PDO cifrado con libsodium (`ext-sodium`, ya incluida en PHP 8.3) hacia `backup.dir`, solo con la clave PÚBLICA. Claves de config: `backup => [dir, public_key (base64), keep (por defecto 7)]` y `status_dir` (donde ambos scripts dejan `purge.status` / `backup.status` con la última ejecución exitosa). Ver `ops/backup/README.md`.

## Derechos del titular

- `bin/subject-request.php export|delete [--yes] <correo>` o `... export|delete [--yes] --stdin` (lee exactamente UNA línea no vacía con el correo; preferible, porque el argumento queda en el historial del shell y en la lista de procesos). Solo CLI, `GUARDIA_CONFIG`. Requiere `privacy_hash_secret` (mín. 32 caracteres, distinto de `ip_hash_secret`) en la config.
- `SubjectRequest::export` imprime las cotizaciones como JSON (único caso con datos personales en la salida); `delete` es un simulacro por defecto (solo conteos, código de salida 3, no escribe nada); con `--yes` borra las cotizaciones de ese correo y los `consents` que quedan sin cotización (solo los de esas cotizaciones) en una transacción con la fila de `privacy_log`, e imprime solo conteos y el id del log. Comparación por igualdad tras `trim` + minúsculas (nunca `LIKE`). Los errores no incluyen el correo.
- `privacy_log` guarda acción, fecha, conteo y `HMAC-SHA256(correo normalizado, privacy_hash_secret)`; cambiar el secreto impide cotejar las filas viejas. Procedimiento: `docs/legal/procedimiento-derechos-titular.md`.

## Correo (PHPMailer)

Tras guardar la cotización, `MailQuoteNotifier` envía dos correos independientes (cliente y dueños; HTML + texto). El estado pasa a `notified` solo si ambos salieron; si no, `mail_failed`. La respuesta sigue siendo 201 con `notified: true|false`. El log solo recibe códigos (`mail_client_failed`, `mail_owner_failed`) y el id público, nunca correos, nombres ni teléfonos.

- Extensiones PHP requeridas (también en el hosting): `mbstring`, `openssl`, `ctype`, `filter`, `hash`, además de `pdo_mysql` y `curl`.
- `MailerFactory::fromConfig`: con `smtp` vacío (`[]`) solo se acepta si `site_origin` es `localhost`/`127.0.0.1` (usa `NullMailer`, que no envía nada, devuelve `false` y registra `mail_null_mailer`: las cotizaciones de desarrollo quedan `mail_failed`, `notified:false`). En cualquier otro origen falla cerrado con `config_missing_smtp` (500 genérico). Con claves, todas son obligatorias: `host`, `port`, `secure` (`ssl` = SMTPS 465, `tls` = STARTTLS 587), `user`, `pass`, `from_email`, `from_name`. Verificación del certificado siempre activa.
- Tiempos: una sola conexión SMTP para ambos correos (keep-alive), conexión y lectura con 8 s y espera por respuesta de comando de 8 s. Primero se envía el correo a los dueños y luego el del cliente; si el primero falla por pérdida de conexión o tardó más de 12 s, no se intenta el segundo (`mail_deadline_exceeded`). Espera típica en el peor caso medido: unos 30 s (12 s hasta decidir más un envío completo). Es una ESTIMACIÓN, no un tope: no están acotados la resolución DNS, el handshake TLS ni los pasos AUTH (hasta 8 s cada uno antes de la comprobación de 12 s), ni un servidor que se detenga a mitad de DATA. El PDF adjunto (solo al cliente) se genera una vez por solicitud ANTES de abrir la conexión SMTP, fuera del plazo de 12 s; su costo se suma al total (ESTIMACIÓN: de uno a pocos segundos, sin tope medido), así que el peor caso estimado queda en unos 35 a 40 s. Si el PDF falla se registra `pdf_render_failed` (solo código e id) y el correo del cliente sale sin adjunto. `max_execution_time` del hosting debe ser >= 60 s (pedir 60 s). Un error fatal de PHP por límite de memoria o de tiempo durante el PDF NO es capturable: la cotización ya está guardada, la respuesta sería 500 y no se envía ningún correo. Además, el aviso a los dueños se retrasa lo que tarde el PDF, porque se genera antes de enviar el correo a los dueños.
- Claves opcionales: `company_name` (por defecto `Guardia Virtual`), `privacy_contact_email` (si falta, no se muestra en el correo) y `company_contact` (contacto del PDF, ver más abajo).
- El correo al cliente usa como Reply-To el primer correo de `owners_emails`; el de los dueños, el correo del cliente.
- Las plantillas están en `templates/` (se despliegan con la app, fuera del web root) y todo valor pasa por `$e()`/`$t()`.
- PHPMailer 7.4.0 está fijado por excepción de seguridad (ver `docs/security-notes.md`).

## Vista de cotizaciones para los dueños (`/api/admin/`)

Página con sesión para listar, buscar (correo, nombre o municipio; 25 por página), ver el detalle (por `public_id`) y exportar CSV. Solo lectura: `QuoteListQuery` solo ejecuta `SELECT`.

- Despliegue: `public/admin/` (`index.php`, `admin.css`, `logo.png`, `.htaccess`) va a `<web root>/api/admin/`; la lógica vive en `src/Admin/` y las plantillas en `templates/admin/` (fuera del web root). `index.php` usa el `app-root.php` generado en `<web root>/api/`. El `.htaccess` obliga HTTPS (mismas condiciones que el del sitio, compatibles con LiteSpeed), desactiva el listado y solo deja pasar `index.php`, `admin.css` y `logo.png`; al tener su propio `RewriteEngine On`, reemplaza las reglas de `api/.htaccess` en esa carpeta. La redirección a HTTPS confía en `X-Forwarded-Proto`/`X-Forwarded-SSL`, que el cliente puede falsificar: es una comodidad, no la protección. La protección real es la cookie `__Host-` con `Secure` (el navegador nunca la envía por HTTP) y HSTS, que debe activarse en el dominio (`Strict-Transport-Security`).
- Migraciones nuevas: `004_create_admins.sql` (`admins`: correo único en minúsculas, `password_hash`) y `005_create_admin_login_attempts.sql` (intentos fallidos por `ip_hash`). Se aplican con el cron de un solo uso como las demás.
- Crear un dueño (por cron de un solo uso o terminal): `php bin/create-admin.php dueno@example.com`. Pide la contraseña dos veces sin mostrarla (mínimo 12 caracteres), rechaza correos repetidos y nunca la imprime ni la registra. Sin terminal (cron) se niega, salvo con `--stdin`, que lee UNA línea de la entrada estándar sin confirmación: `php bin/create-admin.php dueno@example.com --stdin < archivo-0600` y luego borrar el archivo. La contraseña nunca va en los argumentos. No hay opción de restablecer: para cambiarla, borre la fila en phpMyAdmin y créela de nuevo.
- Búsqueda: los comodines `%` y `_` se escapan con `!` (`ESCAPE '!'`), que funciona igual con o sin `NO_BACKSLASH_ESCAPES`.
- Contraseñas: `password_hash` con Argon2id si PHP lo tiene, si no bcrypt; se re-cifran al iniciar sesión si el algoritmo cambia. Un correo inexistente hace una verificación ficticia (mismo costo, no revela si el correo existe).
- Límite de intentos: 5 fallos en 15 minutos por `ip_hash` (HMAC con `ip_hash_secret`, IPv6 agrupada por /64) bloquean el sexto intento con 429 aunque la contraseña sea correcta; la respuesta no revela si lo era. Un inicio exitoso NO borra los fallos (evita intercalar aciertos para seguir adivinando); vencen solos a los 15 minutos. Es atómico sin bloqueos: el intento se registra ANTES de contar (así las peticiones paralelas se ven entre sí) y se borra si resulta bloqueado o correcto. Las filas de más de un día se borran de forma oportunista.
- Sesión: cookie `__Host-gvadmin` (`Secure`, `HttpOnly`, `SameSite=Strict`, `Path=/`), modo estricto, id nuevo al iniciar sesión, 30 minutos de inactividad y 8 horas de vida máxima; `POST ?a=logout` cierra la sesión. Se usa la carpeta de sesiones por defecto del hosting (`session.save_path`); no se asume ninguna otra carpeta con escritura. `session.gc_maxlifetime` se fija en 1800 s en tiempo de ejecución, pero si otra aplicación comparte la misma carpeta de sesiones puede limpiar antes (solo acorta sesiones).
- CSRF: todo POST (inicio y cierre de sesión, y cualquier escritura futura) lleva el token de la sesión (token sincronizado; el formulario de ingreso usa el de la sesión anónima, que se renueva al ingresar). La exportación es un GET de solo lectura pero exige sesión.
- Cabeceras en toda respuesta: `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store`, `Referrer-Policy: no-referrer`, `X-Frame-Options: DENY` y una CSP estricta (sin scripts; CSS solo desde `admin.css`), también en el error 500 (`SecurityHeaders`). Todo valor dinámico de las plantillas pasa por `$e()`.
- CSV: UTF-8 con BOM, CRLF, encabezado fijo; cubre toda la búsqueda actual (no solo la página), hasta `QuoteListQuery::EXPORT_CAP` (5000) filas, las más recientes. Las celdas de texto que empiezan por `=`, `+`, `-`, `@`, tabulador, retorno de carro o salto de línea (también sus formas de ancho completo `＝＋－＠`, y aunque vayan precedidas de espacios, espacio duro o BOM) llevan un `'` adelante; las columnas numéricas (cámaras, total) quedan como enteros.
- Registro: solo códigos `admin.login_success`, `admin.login_failed`, `admin.login_blocked` y `admin.export_csv`, sin correo ni IP.
- Local: `apps/api/bin/dev serve` crea un dueño `owner@example.com` con contraseña aleatoria que imprime al arrancar; abrir `http://127.0.0.1:8080/api/admin/` (los navegadores aceptan cookies `Secure` en 127.0.0.1).

## Migraciones

Archivos SQL en `migrations/`, solo hacia adelante (sin `DROP` ni `TRUNCATE`) y con una sentencia por archivo. `Guardia\Api\Db\Migrator::run` los aplica en orden de nombre, registra nombre, sha256 y fecha en `schema_migrations` solo si el archivo terminó bien, y se niega a continuar si un archivo ya aplicado cambió. No editar migraciones aplicadas: agregar una nueva.

`bin/migrate.php` solo corre por CLI y lee la conexión de `GUARDIA_CONFIG` (por defecto `~/guardia-config/config.php`, ver `config.example.php`, clave `db`).

## Endpoint `POST /api/quote`

Entrada: JSON de máximo 16 KiB (`Content-Type: application/json`):

```json
{
  "kind": "cameras",
  "details": { "property": "casa", "zones": ["patio", "entrada"], "cameras": 3, "level": "estandar" },
  "municipio": "Medellín",
  "contact": { "name": "Ana Pérez", "email": "ana@example.com", "phone": "300 123 4567" },
  "consent": { "accepted": true, "policyVersion": "2026-12" },
  "turnstileToken": "<token>",
  "website": ""
}
```

`policyVersion` debe estar en `policy_versions` de la configuración (versión => sha256 del texto de la política); el API guarda ese sha256 con cada consentimiento. Regla: antes de desplegar una versión nueva de la política, agregue su entrada a `policy_versions` y solo después despliegue el sitio. La línea exacta (`'<versión>' => '<sha256>',`) la imprime `pnpm --filter @guardia/web policy:entry` (con `POLICY_EFFECTIVE_DATE=YYYY-MM-DD` si el repositorio es superficial). Deje las versiones anteriores en el mapa mientras haya páginas en caché que las envíen.

`website` es el campo trampa y debe ir vacío. `estimate` se acepta pero se ignora: el precio siempre lo calcula el servidor. `contact` lleva exactamente `name`, `email` y `phone`; los campos planos `name`/`email`/`phone` en el nivel superior ya no se aceptan. Cualquier otra clave (también dentro de `details`, `contact` y `consent`) da 422. En los 422 las claves de error son planas: `kind`, `property`, `zones`, `cameras`, `level`, `municipio`, `name`, `email`, `phone`, `consent`, `policyVersion`, `turnstileToken`, y además `details`/`contact` si el objeto no es válido y `body` para claves desconocidas. Las IPv6 se agrupan por prefijo /64 (y las IPv4 mapeadas como IPv4) antes de calcular `ip_hash`.

Respuestas: 201 `{ok, quoteId, estimate, notified}`; 422 `{ok:false, errors:{campo: mensaje}}`; 429 `{ok:false, error:'rate_limited'}` (5 peticiones por hora por `ip_hash`; la sexta falla); 200 `{ok:true}` sin `quoteId` para el campo trampa (no guarda nada); 403 origen distinto de `site_origin`; 405 (con `Allow: POST`), 413, 415 y 500 genéricos. No hay cabeceras CORS: solo mismo origen.

### Disposición de directorios (producción)

Solo `public/` es accesible por web: se despliega en `<web root>/api/` (`quote.php` y `.htaccess`). Fuera del web root van `src/`, `vendor/`, `migrations/`, `rules/cameras.json`, `data/antioquia-municipios.json` y la config (`~/guardia-config/config.php`, ver `config.example.php`; `guardia-config.htaccess.example` es una red de seguridad por si ese directorio se expusiera por error; permisos 700/600).

`public/quote.php` ubica la raíz de la aplicación con una sola constante, `GUARDIA_APP_ROOT` (por defecto `__DIR__ . '/..'`, correcto en este repositorio). En producción, `ops/deploy/assemble-api.sh` genera `app-root.php` junto a `quote.php` con la ruta relativa al directorio privado de la aplicación (ver `ops/deploy/README.md`). Si falta config, reglas o datos, responde 500 genérico y registra solo un código.

### Servidor local

```bash
eval "$(apps/api/bin/test-db env)"
apps/api/bin/dev serve   # http://127.0.0.1:8080/api/quote, token de Turnstile de desarrollo: dev-ok
```

`bin/dev serve` crea la base `guardia_test_dev_serve`, genera en tiempo de ejecución una config temporal (secretos aleatorios, `allow_missing_origin` y `turnstile_dev_bypass`, solo válidos con `site_origin` localhost/127.0.0.1) y copia las reglas y datos a `rules/` y `data/` (ignorados por git). `turnstile_dev_bypass` es solo de desarrollo: la config se rechaza si el origen no es local.

### Privacidad

- La IP nunca se guarda ni se registra en claro: solo `HMAC-SHA256(ip, ip_hash_secret)` en `consents.ip_hash` y `rate_limits.key_hash`. Se usa `REMOTE_ADDR`; las cabeceras `X-Forwarded-For` no se confían.
- La IP real sí se envía a Cloudflare Turnstile (`remoteip`) junto con el token para verificarlo; debe constar en la política de privacidad.
- Los registros de error (`error_log`) solo contienen códigos e identificadores, nunca datos personales.

### PDF de la cotización

`Guardia\Api\Pdf\QuotePdf::render($fila, $estimado)` devuelve los bytes del PDF (carta) con Dompdf. Recalcula el desglose con `CameraEstimator` solo si `rules_version` de la fila coincide con las reglas vigentes (y suma el total guardado); si no, imprime solo el total. Vigencia: `QuotePdf::VALIDITY_DAYS` (15) desde `created_at`. Los datos de contacto salen de la clave opcional `company_contact` de `config.php` (`phone`, `whatsapp`, `email`; las tres obligatorias si se define, `email` válido, sin caracteres de control, máx. 120) mediante `CompanyContact::fromConfig`; si falta se imprime `{{pendiente}}` (cargarla antes del lanzamiento, sin redespliegue de código). El logo es `templates/assets/logo.jpg` (reducido a 700 px de ancho, 17 KB; el original pesa 144 KB).

## Reseñas de clientes

- `POST /api/review` (`public/review.php`, `ReviewController`): mismas protecciones que la cotización (solo POST con JSON, Turnstile, honeypot `website`, límite de 3 envíos por hora y por IP con clave propia, para no gastar el cupo de cotizaciones). Guarda la reseña como `pending` con su `consent` (versión y hash de la política); nada es público hasta que los dueños la aprueben.
- No se pide correo ni teléfono: solo nombre, empresa o barrio opcional, categoría, calificación y texto (hasta 400 caracteres).
- Panel de los dueños (`?a=reviews`): lista pendientes con Aprobar o Rechazar (POST con CSRF) y muestra las aprobadas como JSON listo para guardar en `apps/web/content/reviews/<slug>.json`. El sitio es una exportación estática: la reseña aparece cuando ese archivo se publica con el sitio.
- Retención: las pendientes y rechazadas llevan `purge_after` (un año y el día siguiente, respectivamente) y `Purger` las borra junto con su `consent`; las aprobadas no caducan y se retiran a solicitud del autor (borrar el JSON y la fila).

- Estadisticas: `?a=stats` en el panel (visitas, paginas, referencias, embudo y cotizaciones por dia, municipio y nivel; rangos de 7, 30 y 90 dias). Las visitas llegan por `POST /api/hit` (`public/hit.php`, sin cookies, tabla `page_hits`, 120 dias de retencion). Detalle y decisiones en `docs/plans/2026-12-11-05-stats-panel.md`.
