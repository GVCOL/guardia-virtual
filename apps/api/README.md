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

## Correo (PHPMailer)

Tras guardar la cotización, `MailQuoteNotifier` envía dos correos independientes (cliente y dueños; HTML + texto). El estado pasa a `notified` solo si ambos salieron; si no, `mail_failed`. La respuesta sigue siendo 201 con `notified: true|false`. El log solo recibe códigos (`mail_client_failed`, `mail_owner_failed`) y el id público, nunca correos, nombres ni teléfonos.

- Extensiones PHP requeridas (también en el hosting): `mbstring`, `openssl`, `ctype`, `filter`, `hash`, además de `pdo_mysql` y `curl`.
- `MailerFactory::fromConfig`: con `smtp` vacío (`[]`) solo se acepta si `site_origin` es `localhost`/`127.0.0.1` (usa `NullMailer`, que no envía nada, devuelve `false` y registra `mail_null_mailer`: las cotizaciones de desarrollo quedan `mail_failed`, `notified:false`). En cualquier otro origen falla cerrado con `config_missing_smtp` (500 genérico). Con claves, todas son obligatorias: `host`, `port`, `secure` (`ssl` = SMTPS 465, `tls` = STARTTLS 587), `user`, `pass`, `from_email`, `from_name`. Verificación del certificado siempre activa.
- Tiempos: una sola conexión SMTP para ambos correos (keep-alive), conexión y lectura con 8 s y espera por respuesta de comando de 8 s. Primero se envía el correo a los dueños y luego el del cliente; si el primero falla por pérdida de conexión o tardó más de 12 s, no se intenta el segundo (`mail_deadline_exceeded`). Espera típica en el peor caso medido: unos 30 s (12 s hasta decidir más un envío completo). Es una ESTIMACIÓN, no un tope: no están acotados la resolución DNS, el handshake TLS ni los pasos AUTH (hasta 8 s cada uno antes de la comprobación de 12 s), ni un servidor que se detenga a mitad de DATA. El PDF adjunto (solo al cliente) se genera una vez por solicitud ANTES de abrir la conexión SMTP, fuera del plazo de 12 s; su costo se suma al total (ESTIMACIÓN: de uno a pocos segundos, sin tope medido), así que el peor caso estimado queda en unos 35 a 40 s. Si el PDF falla se registra `pdf_render_failed` (solo código e id) y el correo del cliente sale sin adjunto. `max_execution_time` del hosting debe ser >= 60 s (pedir 60 s).
- Claves opcionales: `company_name` (por defecto `Guardia Virtual`) y `privacy_contact_email` (si falta, no se muestra en el correo).
- El correo al cliente usa como Reply-To el primer correo de `owners_emails`; el de los dueños, el correo del cliente.
- Las plantillas están en `templates/` (se despliegan con la app, fuera del web root) y todo valor pasa por `$e()`/`$t()`.
- PHPMailer 7.4.0 está fijado por excepción de seguridad (ver `docs/security-notes.md`).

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

`Guardia\Api\Pdf\QuotePdf::render($fila, $estimado)` devuelve los bytes del PDF (carta) con Dompdf. Recalcula el desglose con `CameraEstimator` solo si `rules_version` de la fila coincide con las reglas vigentes (y suma el total guardado); si no, imprime solo el total. Vigencia: `QuotePdf::VALIDITY_DAYS` (15) desde `created_at`. Los datos de contacto salen de `CompanyContact`; mientras no existan los reales se imprime `{{pendiente}}` (reemplazar antes del lanzamiento). El logo es `templates/assets/logo.jpg` (reducido a 700 px de ancho, 17 KB; el original pesa 144 KB).
