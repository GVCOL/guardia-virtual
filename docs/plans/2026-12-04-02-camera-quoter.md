# Cotizador de cámaras — Plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

> **Nota (2026-12-06):** el flujo de una sola página descrito en este plan se reemplazó por un asistente de 4 pasos, siguiendo las maquetas `cotizador_paso_1..4` (commit `334636b`). Ya no aplican "3 clics" ni el botón "Enviarme esta cotización" del panel lateral. Ver `docs/design/2026-12-04-arquitectura-design.md`.

**Goal:** Que un visitante cotice cámaras en `/cotizar` con máximo 3 clics hasta ver el precio, reciba la cotización por correo, y que los dueños sean avisados por correo y WhatsApp, cumpliendo la ley de datos desde el primer día.

**Architecture:** Las reglas de precio viven en un JSON compartido (`packages/pricing`). Dos implementaciones del mismo cálculo (TypeScript en el navegador y PHP en el servidor) se prueban contra los mismos casos. El navegador envía la solicitud a un endpoint PHP que valida, recalcula el precio, guarda en MySQL, envía correos por SMTP y responde. El servidor es la autoridad del precio.

**Tech Stack:** TypeScript, Zod, React Hook Form, Motion, Vitest, Playwright; PHP 8.x, Composer, PHPMailer, PHPUnit, MySQL/MariaDB, Cloudflare Turnstile, `age` y `rclone` para backups.

**Spec:** `docs/design/2026-12-04-arquitectura-design.md`

## Global Constraints

- `POST /api/quote` con JSON `{ kind: 'cameras' | 'internet', details{...}, municipio, contact{name,email,phone}, consent{accepted, policyVersion}, turnstileToken }` → `{ ok, quoteId, estimate }`. Para `cameras`, `details` lleva `{ property, zones[], cameras, level }`. `municipio` debe pertenecer a Antioquia.
- Máximo 3 clics hasta ver el precio estimado, con valores por defecto inteligentes, precio en vivo y datos de contacto solo al final.
- Primer filtro en `/cotizar`: cámaras o internet. Internet muestra "Próximamente" hasta tener planes y precios.
- La instalación siempre viene incluida en el precio. Cobertura solo en Antioquia; fuera de Antioquia se avisa y se ofrece WhatsApp.
- Datos mínimos: nombre, correo, celular y municipio. No se pide cédula ni dirección.
- Retención de cotizaciones: 12 meses, con borrado automático.
- Backup propio cifrado fuera del hosting, con prueba de restauración documentada.
- El precio se recalcula siempre en el servidor. Los precios de relleno nunca se publican.
- Sin emojis. Texto del sitio y de los correos en español. Código en inglés.
- Commits: Conventional Commits en inglés, descripción corta, imperativo, sin punto final.

## Review Focus

- Cliente que envía un estimado distinto al del servidor: la respuesta usa el cálculo del servidor.
- Municipio fuera de Antioquia o desconocido: el servidor rechaza con 422 y el sitio ofrece WhatsApp.
- Envío sin casilla de autorización o con `policyVersion` desconocida: 422 y no se guarda nada.
- Fallo del servidor de correo: la cotización queda guardada con estado `mail_failed`, el visitante ve el resumen y un botón de WhatsApp, y el error se registra sin datos personales.
- Mismo visitante enviando muchas veces o con el campo trampa lleno: límite de peticiones (429) o descarte silencioso, sin guardar.
- Cero zonas elegidas, `cameras` fuera de 1 a 16, o `level` desconocido: no se calcula precio y se explica por qué.
- Recarga o vuelta atrás en medio del flujo: se conserva lo elegido (URL y almacenamiento local, tolerando que este falle).
- Cotizador apagado (`NEXT_PUBLIC_QUOTER_ENABLED` distinto de `true`): `/cotizar/` muestra la página provisional y ningún precio.

---

### Task 1: Reglas y cálculo de precio en TypeScript

**Files:**
- Create: `packages/pricing/package.json`, `packages/pricing/src/types.ts`, `src/rules-schema.ts`, `src/estimate.ts`, `src/index.ts`, `packages/pricing/rules/cameras.json`, `packages/pricing/data/antioquia-municipios.json`, `packages/pricing/fixtures/cameras-cases.json`
- Test: `packages/pricing/tests/estimate.test.ts`, `tests/municipios.test.ts`

**Interfaces:**
- Produces (`@guardia/pricing`):
  - `type PropertyType = 'casa' | 'local' | 'bodega' | 'edificio'`; `type Level = 'basico' | 'estandar' | 'premium'`; `type ZoneId = 'entrada' | 'patio' | 'parqueadero' | 'caja' | 'bodega' | 'pasillo'`.
  - `interface CameraQuoteInput { property: PropertyType; zones: ZoneId[]; cameras: number; level: Level }`.
  - `interface Estimate { totalCop: number; breakdown: { label: string; amountCop: number }[]; rulesVersion: string }`.
  - `pricingRulesSchema` (Zod) y `type PricingRules` con: `meta { version: string; placeholder: boolean }`, `limits { minCameras: 1; maxCameras: 16 }`, `levels[Level] { cameraUnitCop, installPerCameraCop, recorderBaseCop }`, `propertyMultiplier[PropertyType]`, `suggestedCamerasByZone[ZoneId]`.
  - `estimateCameras(input: CameraQuoteInput, rules: PricingRules): Estimate`, `suggestCameras(zones: ZoneId[], rules: PricingRules): number`, `loadRules(): PricingRules`, `antioquiaMunicipios: string[]`.
- Algoritmo: `subtotal = cameras × (cameraUnitCop + installPerCameraCop)` del nivel; `total = subtotal × propertyMultiplier + recorderBaseCop`, redondeado hacia arriba al múltiplo de 1.000 COP. `breakdown` lista equipos, instalación (incluida) y grabador. Todo en enteros de pesos. `suggestCameras` suma los sugeridos por zona, acotado a los límites.

- [ ] **Step 1: Escribir las pruebas fallidas.** `fixtures/cameras-cases.json` contiene al menos 8 casos `{ input, expectedTotalCop }` calculados a mano con las reglas de relleno (incluye 1 y 16 cámaras, cada nivel y cada tipo de inmueble). Pruebas: cada caso del fixture coincide; `estimateCameras` lanza con `cameras: 0`, `17`, `zones: []` y nivel desconocido; `suggestCameras(['entrada','patio'], rules)` respeta los límites; `antioquiaMunicipios` tiene 125 elementos sin duplicados.
- [ ] **Step 2:** Ejecutar `pnpm --filter @guardia/pricing test`. Esperado: falla.
- [ ] **Step 3:** Implementar. Las reglas de `cameras.json` llevan `meta.placeholder: true` y valores de relleno. `loadRules` valida con `pricingRulesSchema`.
- [ ] **Step 4:** Agregar el script `check:pricing-ready` en el paquete, que falla si `meta.placeholder` es `true`, y llamarlo desde `deploy-web.yml` antes de desplegar a producción **solo cuando la variable de GitHub `NEXT_PUBLIC_QUOTER_ENABLED` es `true`**. Así las actualizaciones de contenido del sitio siguen publicándose mientras el cotizador esté apagado.
- [ ] **Step 5: Verificar** que las pruebas pasan, que `check:pricing-ready` falla con las reglas actuales (comportamiento esperado) y que el flujo de despliegue lo omite con `NEXT_PUBLIC_QUOTER_ENABLED` distinto de `true`.
- [ ] **Step 6: Commit**

```bash
git add packages/pricing
git commit -m "feat(pricing): add camera estimate rules and calculator"
```

### Task 2: Mismo cálculo en PHP

**Files:**
- Create: `apps/api/composer.json`, `apps/api/src/Pricing/CameraEstimator.php`, `apps/api/src/Pricing/Rules.php`, `apps/api/phpunit.xml`
- Test: `apps/api/tests/Pricing/CameraEstimatorTest.php`

**Interfaces:**
- Consumes: `packages/pricing/rules/cameras.json` y `fixtures/cameras-cases.json` (rutas relativas del monorepo; el despliegue copia `cameras.json` a `apps/api/rules/`).
- Produces: `Guardia\Api\Pricing\CameraEstimator::estimate(array $input, array $rules): array` con la misma forma que `Estimate` (`totalCop`, `breakdown`, `rulesVersion`). Lanza `InvalidArgumentException` con las mismas condiciones que la versión TypeScript.

- [ ] **Step 1: Escribir la prueba fallida** que recorre `fixtures/cameras-cases.json` y exige el mismo `expectedTotalCop` que el paquete TypeScript, más los mismos casos de error.
- [ ] **Step 2:** Instalar PHP 8.x y Composer en la máquina local (Fedora: `sudo dnf install php-cli php-mbstring php-pdo php-xml composer`). Ejecutar `composer install` y `vendor/bin/phpunit`. Esperado: falla.
- [ ] **Step 3:** Implementar `CameraEstimator` con el algoritmo de la tarea 1 (redondeo y enteros idénticos).
- [ ] **Step 4: Verificar** que PHPUnit pasa con el mismo fixture. Agregar el job de PHPUnit al CI.
- [ ] **Step 5: Commit**

```bash
git add apps/api .github/workflows/ci.yml
git commit -m "feat(api): port camera estimator to PHP"
```

### Task 3: Base de datos y migraciones

**Files:**
- Create: `apps/api/migrations/001_create_consents.sql`, `002_create_quotes.sql`, `003_create_rate_limits.sql`, `apps/api/src/Db/Migrator.php`, `apps/api/bin/migrate.php`
- Test: `apps/api/tests/Db/MigratorTest.php`

**Interfaces:**
- Produces:
  - `consents(id BIGINT UNSIGNED PK AI, created_at DATETIME, policy_version VARCHAR(16), policy_sha256 CHAR(64), ip_hash CHAR(64))`.
  - `quotes(id BIGINT UNSIGNED PK AI, public_id CHAR(12) UNIQUE, created_at DATETIME, kind ENUM('cameras','internet'), property VARCHAR(16), zones VARCHAR(255), cameras TINYINT UNSIGNED, level VARCHAR(16), estimate_cop INT UNSIGNED, rules_version VARCHAR(32), municipio VARCHAR(64), name VARCHAR(120), email VARCHAR(190), phone VARCHAR(24), consent_id BIGINT UNSIGNED FK, status ENUM('received','mail_failed','notified'), purge_after DATE)` con índices en `email` y `purge_after`.
  - `rate_limits(key_hash CHAR(64), window_start DATETIME, hits SMALLINT UNSIGNED, PK(key_hash, window_start))`.
  - `Migrator::run(PDO $pdo, string $dir): int` devuelve cuántas migraciones aplicó y es idempotente (tabla `schema_migrations`).

- [ ] **Step 1: Escribir la prueba fallida** contra una base MySQL de prueba (servicio en CI, local con Docker o con la base del hosting): `run` aplica 3 migraciones la primera vez y 0 la segunda; la tabla `quotes` rechaza un `consent_id` inexistente.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar migraciones y `Migrator`. Documentar en `ops/deploy/README.md` cómo ejecutar `php bin/migrate.php` en el hosting (por SSH o desde un script protegido, según `docs/hosting-capabilities.md`).
- [ ] **Step 4: Verificar** que pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/api ops
git commit -m "feat(api): add database migrations"
```

### Task 4: Endpoint `POST /api/quote`

**Files:**
- Create: `apps/api/public/quote.php`, `apps/api/public/.htaccess`, `apps/api/src/Http/QuoteController.php`, `Validator.php`, `Turnstile.php`, `RateLimiter.php`, `Config.php`, `apps/api/src/Repo/QuoteRepository.php`, `apps/api/config.example.php`
- Test: `apps/api/tests/Http/QuoteControllerTest.php`

**Interfaces:**
- Consumes: `CameraEstimator`, `antioquia-municipios.json` (copiado a `apps/api/data/`), tablas de la tarea 3.
- Produces: `QuoteController::handle(array $body, string $ip): array{status:int, body:array}`. Respuesta 201 `{ ok: true, quoteId: string, estimate: Estimate, notified: bool }`; 422 `{ ok: false, errors: { [field: string]: string } }`; 429 `{ ok: false, error: 'rate_limited' }`. `Config` lee `config.php` desde fuera de la carpeta pública (`~/guardia-config/config.php`) con claves `db`, `smtp`, `turnstile_secret`, `ip_hash_secret`, `owners_emails`, `policy_versions` (mapa versión → sha256).
- `ip_hash = HMAC-SHA256(ip, ip_hash_secret)`. Nunca se guarda la IP en claro.

- [ ] **Step 1: Escribir las pruebas fallidas** (controlador con dobles para Turnstile y correo):
  - petición válida → 201, fila en `quotes` y en `consents`, `purge_after` = fecha + 12 meses, `estimate.totalCop` igual al del estimador.
  - cliente que envía `estimate` distinto → igual se responde con el del servidor.
  - municipio de otro departamento → 422 en `municipio`.
  - `consent.accepted: false` o `policyVersion` desconocida → 422 y 0 filas guardadas.
  - correo con formato inválido, teléfono con letras, `name` vacío → 422 por campo.
  - campo trampa `website` con contenido → 200 silencioso y 0 filas.
  - 6 envíos de la misma IP en una hora → el sexto da 429.
  - token de Turnstile inválido → 422 en `turnstileToken`.
  - Inyección SQL en `name` (`'; DROP TABLE quotes;--`) se guarda como texto sin efecto.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar con PDO y consultas preparadas, validación explícita campo por campo, verificación de Turnstile por cURL con tiempo de espera de 5 s, y límite de 5 peticiones por hora por `ip_hash`. `.htaccess` reescribe `/api/quote` a `quote.php`, niega acceso a `src/`, `vendor/`, `migrations/`, y acepta solo POST con `Content-Type: application/json` y mismo origen.
- [ ] **Step 4: Verificar** con PHPUnit y una llamada real con `curl` al servidor local (`php -S 127.0.0.1:8080 -t apps/api/public`).
- [ ] **Step 5: Commit**

```bash
git add apps/api
git commit -m "feat(api): add quote endpoint with validation and rate limit"
```

### Task 5: Correos al cliente y a los dueños

**Files:**
- Create: `apps/api/src/Mail/Mailer.php`, `QuoteMailBuilder.php`, `apps/api/templates/quote-client.html.php`, `quote-owner.html.php`, `quote-client.txt.php`
- Modify: `apps/api/src/Http/QuoteController.php`
- Test: `apps/api/tests/Mail/QuoteMailBuilderTest.php`, `tests/Http/QuoteMailFailureTest.php`

**Interfaces:**
- Consumes: `Estimate` y la fila guardada.
- Produces: `QuoteMailBuilder::forClient(array $quote, array $estimate): Message` y `forOwners(...)`. `Mailer::send(Message $m): bool` usa PHPMailer por SMTP con la cuenta propia del dominio. Cada correo trae versión HTML y de texto, sin emojis, con el desglose y la leyenda "La instalación está incluida" y "Este valor es un estimado".

- [ ] **Step 1: Escribir las pruebas fallidas:** el correo del cliente contiene nombre, total formateado como `$1.850.000`, desglose y la frase de instalación incluida; el de los dueños contiene nombre, correo, teléfono, municipio y un enlace `wa.me` al cliente. Si `Mailer::send` devuelve `false`: el estado queda `mail_failed`, la respuesta sigue siendo 201 con `notified: false`, y el registro de errores no contiene el correo ni el teléfono del cliente.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar. Guardar primero, enviar después; actualizar `status` a `notified` o `mail_failed`. Escapar toda entrada del usuario en las plantillas.
- [ ] **Step 4: Verificar** que pasa. Prueba manual con un servidor SMTP local de captura (por ejemplo Mailpit) y, antes del lanzamiento, un envío real con SPF y DKIM válidos.
- [ ] **Step 5: Commit**

```bash
git add apps/api
git commit -m "feat(api): send quote emails to client and owners"
```

### Task 6: Cotizador en el sitio

**Files:**
- Create: `apps/web/src/app/cotizar/page.tsx` (reemplaza el provisional), `apps/web/src/components/quoter/Quoter.tsx`, `ProductFilter.tsx`, `PropertyStep.tsx`, `ZonesStep.tsx`, `LevelStep.tsx`, `LivePrice.tsx`, `ContactStep.tsx`, `SuccessView.tsx`, `apps/web/src/components/quoter/state.ts`, `apps/web/src/lib/api.ts`
- Test: `apps/web/tests/quoter-state.test.ts`, `apps/web/e2e/quoter.spec.ts`

**Interfaces:**
- Consumes: `estimateCameras`, `suggestCameras`, `loadRules`, `antioquiaMunicipios`, `buildWhatsAppUrl`.
- Produces:
  - `type QuoterState = { kind: 'cameras' | 'internet' | null; property?: PropertyType; zones: ZoneId[]; cameras: number; level: Level; municipio?: string }`.
  - `quoterReducer(state: QuoterState, action: QuoterAction): QuoterState` y `serializeToQuery(state): string` / `parseFromQuery(search: string): QuoterState`.
  - `submitQuote(payload: QuotePayload): Promise<QuoteResponse>` en `lib/api.ts`, con base `NEXT_PUBLIC_API_BASE` (por defecto `/api`).
  - Variables: `NEXT_PUBLIC_TURNSTILE_SITE_KEY`.

- [ ] **Step 1: Escribir las pruebas fallidas.**
  - Unitarias: elegir zonas ajusta las cámaras al valor de `suggestCameras`; cambiar el número de cámaras a mano deja de ser sobrescrito por zonas nuevas; `parseFromQuery(serializeToQuery(s))` devuelve `s`; una consulta con un `level` inválido vuelve al valor por defecto.
  - E2E con la API interceptada por Playwright: desde `/cotizar/` se llega a ver el precio con **3 clics o menos** (cámaras, tipo de inmueble, una zona) con el nivel recomendado ya elegido; el precio cambia al cambiar de nivel; al elegir "Internet" se ve "Próximamente" y un botón de WhatsApp; el formulario de contacto exige la casilla de autorización y bloquea el envío sin ella; un 422 por municipio muestra el mensaje y el botón de WhatsApp; la selección sobrevive a recargar la página.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar según las maquetas aprobadas (`cotizar-pagina-propia`): filtro inicial, tipo de inmueble, zonas con cámaras sugeridas, nivel preelegido como "Recomendado", precio en vivo con número animado (sin animación si `prefers-reduced-motion`), y datos de contacto solo tras pulsar "Enviarme esta cotización". El municipio es una lista de Antioquia más la opción "Otro departamento", que muestra el aviso de cobertura y WhatsApp. Estado en la URL y en `localStorage` dentro de `try/catch`. Sin emojis.
- [ ] **Step 4:** Los planes de la portada y las fichas enlazan a `/cotizar/?tipo=...&nivel=...`. Con `NEXT_PUBLIC_QUOTER_ENABLED` distinto de `true`, `/cotizar/` sigue mostrando la página provisional del plan 01 (prueba E2E incluida) y el cotizador no se incluye en el build.
- [ ] **Step 5: Verificar** que pasa y probar a mano en 375 px.
- [ ] **Step 6: Commit**

```bash
git add apps/web
git commit -m "feat(web): add camera quoter flow"
```

### Task 7: Política de datos publicada y consentimiento versionado

**Files:**
- Create: `apps/web/src/app/privacidad/page.tsx`, `apps/web/src/lib/policy.ts`, `apps/web/scripts/build-policy.mjs`
- Modify: `apps/web/src/components/quoter/ContactStep.tsx`
- Test: `apps/web/tests/policy.test.ts`

**Interfaces:**
- Consumes: `docs/legal/politica-tratamiento-datos.md` ya revisado por el abogado.
- Produces: `POLICY_VERSION: string` y `policySha256: string` calculados en el build a partir del texto; el sitio envía `policyVersion` y el API valida contra `policy_versions` de su configuración. El build falla si la política aún contiene `BORRADOR` o `{{`.

- [ ] **Step 1: Escribir la prueba fallida:** `build-policy.mjs` falla con la política actual (tiene `BORRADOR` y `{{`), y con una versión limpia genera la página y un `sha256` estable que cambia si se edita un carácter.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar la página `/privacidad/`, el enlace en la casilla de autorización y el aviso de privacidad corto junto al formulario.
- [ ] **Step 4: Verificar** que pasa. Al publicar una nueva versión, agregarla a `policy_versions` del API antes de desplegar el sitio.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): publish data policy with versioned consent"
```

### Task 8: Backups cifrados y retención

**Files:**
- Create: `ops/backup/backup.sh`, `ops/backup/restore.md`, `apps/api/bin/purge.php`, `apps/api/src/Retention/Purger.php`
- Test: `apps/api/tests/Retention/PurgerTest.php`

**Interfaces:**
- Produces: `Purger::run(PDO $pdo, DateTimeImmutable $today): int` borra cotizaciones con `purge_after < $today` y los `consents` huérfanos, y devuelve cuántas filas borró. `backup.sh` hace `mysqldump`, cifra con `age` usando la clave pública del dueño, sube con `rclone` a un almacenamiento externo (Cloudflare R2 o Backblaze B2), y conserva 30 diarios y 12 mensuales.

- [ ] **Step 1: Escribir la prueba fallida:** con 3 cotizaciones (`purge_after` ayer, hoy y mañana), `run` borra solo la de ayer; un `consent` sin cotizaciones se borra; uno con cotizaciones vigentes se conserva.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar `Purger` y `purge.php`. Escribir `backup.sh` con `set -euo pipefail`, que falla si falta una variable de entorno y nunca imprime credenciales. Programar ambos con cron según `docs/hosting-capabilities.md` (o el plan B anotado allí).
- [ ] **Step 4:** Ejecutar una **prueba de restauración real**: restaurar el último respaldo en una base vacía y comparar el conteo de filas. Documentar los pasos y la fecha en `ops/backup/restore.md`.
- [ ] **Step 5: Verificar** que `PurgerTest` pasa y que el respaldo restaurado coincide.
- [ ] **Step 6: Commit**

```bash
git add apps/api ops/backup
git commit -m "feat(ops): add encrypted backups and retention purge"
```

### Task 9: Despliegue del API y E2E completo

**Files:**
- Create: `.github/workflows/deploy-api.yml`, `docs/launch-checklist-quoter.md`
- Modify: `ops/deploy/README.md`

**Interfaces:**
- Consumes: todo lo anterior.

- [ ] **Step 1:** `deploy-api.yml` en `push` a `main` con filtro `apps/api/**` y `packages/pricing/**`: ejecuta PHPUnit, `composer install --no-dev --optimize-autoloader`, copia `cameras.json` y `antioquia-municipios.json` a `apps/api`, y sube a `${{ vars.DEPLOY_API_DIR }}` sin `config.php` (nunca va al repositorio).
- [ ] **Step 2:** `deploy-web.yml` ya ejecuta `check:pricing-ready`; verificar que bloquea el despliegue de producción con precios de relleno.
- [ ] **Step 3:** `launch-checklist-quoter.md` con la lista previa al lanzamiento: precios reales cargados (`placeholder: false`), política revisada por el abogado y publicada, `config.php` creado fuera de la carpeta pública, claves de Turnstile, SPF, DKIM y DMARC válidos, buzón de los dueños recibiendo, cron de backup y de purga activos, prueba de restauración hecha, y una cotización real de punta a punta (enviar, recibir el correo, ver la fila, borrarla).
- [ ] **Step 4: Verificar** ejecutando la lista completa en producción. Esperado: cada punto con su evidencia.
- [ ] **Step 5: Commit**

```bash
git add .github/workflows/deploy-api.yml docs/launch-checklist-quoter.md ops/deploy/README.md
git commit -m "ci(api): deploy api and add quoter launch checklist"
```
