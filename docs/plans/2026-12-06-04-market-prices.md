# Precios de mercado diarios Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Que los dueños publiquen cada día los precios de mercado desde el panel y que el cotizador (navegador y servidor) calcule con la última publicación.

**Architecture:** Tablas nuevas guardan "fotos" inmutables de precios. El precio unitario por partida se calcula en PHP al publicar (promedio de referencias, menos descuento, con piso de costo más margen). `GET /api/prices` entrega solo los precios unitarios. El estimador (TS y PHP) recibe un mapa de precios como tercer argumento en lugar de leerlos del JSON de reglas. Cada cotización guarda su `snapshot_id`.

**Tech Stack:** PHP 8.3 + PDO/MariaDB + PHPUnit (apps/api); TypeScript + zod + Vitest (packages/pricing); Next.js + Playwright (apps/web).

**Spec:** `docs/design/2026-12-06-precios-de-mercado-design.md` (secciones 5.1 a 5.8 y 5.10; la 5.9, consulta automática, queda FUERA de este plan).

## Global Constraints

- Costo extra de infraestructura: cero. Hosting compartido, PHP 8.3, sin SSH.
- El panel no usa JavaScript (CSP `default-src 'none'; style-src 'self'`): todo formulario es del servidor.
- Aritmética entera. Promedio redondeado al entero más cercano: `intdiv(2*suma + n, 2*n)`. `precioDescuento = intdiv(ref*(100-descuento), 100)`. `piso = intdiv(costo*(100+margen)+99, 100)`. `unitCop = max(precioDescuento, piso)`.
- Partidas (claves exactas): `camara_basico`, `camara_estandar`, `camara_premium`, `grabador_basico`, `grabador_estandar`, `grabador_premium`.
- Validación al publicar: 6 partidas completas; mínimo 3 referencias por partida (5 casillas); descuento 0 a 50; costo mayor que 0; fuente de hasta 255 caracteres, texto escapado, nunca HTML; si la fuente contiene `://` o empieza con `javascript:` debe empezar con `https://`.
- Advertencias que no bloquean: referencia a más de 40 % de la mediana de su partida; precio unitario que cambia más de 15 % frente a la foto anterior; piso aplicado. Con advertencias se exige marcar una casilla de confirmación.
- `GET /api/prices` devuelve solo `{ snapshotId, publishedAt, items }` con precios unitarios; 503 `prices_unavailable` si no hay foto o la última tiene más de `precioVigenteDias` (3) días; `Cache-Control: no-store`. Nunca costos, descuentos, referencias ni fuentes.
- Servidor acepta el `snapshotId` del cliente si es el vigente o si la foto siguiente se publicó hace menos de 24 horas; si no, 409 `prices_changed` con los precios nuevos.
- Vigencia de cotización: `cotizacionVigenciaDias` = 3 (reemplaza el 15 fijo de `QuotePdf::VALIDITY_DAYS`).
- Migraciones solo agregan. Commits: Conventional Commits en inglés, máximo 72 caracteres, sin `--no-verify`. Textos visibles en español.
- El cotizador sigue apagado por defecto (`NEXT_PUBLIC_QUOTER_ENABLED`); los valores nuevos de `cameras.json` son de relleno bajo `meta.placeholder: true`.

## Review Focus

1. Precios escritos al estilo colombiano (`1.200.000`, con espacios, `$`) deben aceptarse; `1,5`, negativos, cero, letras o vacío deben rechazarse con mensaje, sin error 500.
2. Fuente con `javascript:alert(1)`, `<script>` o 300 caracteres: se rechaza o se guarda como texto y se imprime escapada.
3. `snapshotId` del cliente ausente, texto, negativo o inexistente: 409 o 422 controlado, nunca 500 ni cotización guardada.
4. Sin foto publicada o con foto vencida: `POST /api/quote` responde 503 y no inserta nada; `GET /api/prices` responde 503.
5. Promedio de mercado por debajo del costo del proveedor: gana el piso, la vista previa lo avisa y el precio nunca baja del piso.

---

## File Structure

- `packages/pricing/rules/cameras.json`, `src/rules-schema.ts`, `src/types.ts`, `src/estimate.ts`, `src/prices.ts` (nuevo): reglas fijas y estimador con mapa de precios.
- `packages/pricing/fixtures/cameras-prices.json` (nuevo): los precios actuales de relleno, para que los casos esperados no cambien.
- `apps/api/src/Pricing/Rules.php`, `CameraEstimator.php`, `PriceItems.php`, `PriceCalculator.php`, `PriceValidator.php`, `PriceRepository.php`, `PriceBook.php` (nuevos salvo los dos primeros).
- `apps/api/migrations/007_create_price_snapshots.sql`, `008_add_quote_snapshot.sql`.
- `apps/api/src/Http/PricesController.php`, `public/prices.php`, `public/.htaccess` (el de `apps/api/public`), `bin/dev-serve.php`, `ops/deploy/assemble-api.sh`.
- `apps/api/src/Admin/AdminApp.php`, `templates/admin/prices.php`, `prices_preview.php`, `prices_history.php`, `price_detail.php`.
- `apps/api/src/Ops/PriceReminder.php`, `bin/price-reminder.php`.
- `apps/web/src/lib/api.ts`, `components/quoter/*`, `e2e/quoter.spec.ts`.

## Task 1: Reglas y estimador con mapa de precios (TS y PHP)

**Files:**
- Modify: `packages/pricing/rules/cameras.json`, `packages/pricing/src/rules-schema.ts`, `packages/pricing/src/types.ts`, `packages/pricing/src/estimate.ts`, `packages/pricing/src/index.ts`, `packages/pricing/tests/estimate.test.ts`, `apps/api/src/Pricing/Rules.php`, `apps/api/src/Pricing/CameraEstimator.php`, `apps/api/tests/Pricing/CameraEstimatorTest.php`
- Create: `packages/pricing/src/prices.ts`, `packages/pricing/fixtures/cameras-prices.json`

**Interfaces:**
- Produces (TS): `type PriceItemKey = 'camara_basico' | ... | 'grabador_premium'`; `type PriceMap = Record<PriceItemKey, number>`; `const PRICE_ITEM_KEYS: readonly PriceItemKey[]`; `estimateCameras(input, rules: PricingRules, prices: PriceMap): Estimate`.
- Produces (PHP): `CameraEstimator::estimate(array $input, array $rules, array $prices): array` (mismo resultado que hoy); `Rules::validate` acepta el JSON nuevo.
- Reglas nuevas: se quita `cameraUnitCop` y `recorderBaseCop` de cada nivel; se agrega `pricing: { "minMarginPct": 10, "priceValidDays": 3, "quoteValidDays": 3 }` (valores de relleno). `meta.placeholder` sigue en `true`.

- [ ] **Step 1: Escribir las pruebas que fallan.** `fixtures/cameras-prices.json` contiene los valores actuales (`camara_basico` 180000, `camara_estandar` 260000, `camara_premium` 420000, `grabador_basico` 350000, `grabador_estandar` 480000, `grabador_premium` 750000). Cambiar `estimate.test.ts` y `CameraEstimatorTest.php` para pasar ese mapa; los totales y desgloses esperados de `cameras-cases.json` no cambian. Agregar a cada una: precio faltante de una partida lanza error (`prices_invalid`), y un precio no entero o menor o igual a 0 lanza error.
- [ ] **Step 2: Ejecutar y ver que fallan.** `pnpm --filter @guardia/pricing test` y, en `apps/api`, `vendor/bin/phpunit tests/Pricing`. Esperado: FAIL.
- [ ] **Step 3: Implementar** los cambios de las Interfaces. El esquema zod es `strict`: agregar el bloque `pricing` (enteros: margen 0 a 100, días 1 a 30) y quitar los campos de precio de `levels`. `Rules::validate` valida lo mismo con `exactKeys`. `prices.ts` exporta las claves y una validación `assertPriceMap`. El estimador valida el mapa antes de calcular.
- [ ] **Step 4: Ejecutar** las mismas pruebas más `pnpm typecheck`. Esperado: PASS (los usos en `Quoter.tsx` se arreglan en la Tarea 9; si el typecheck del web falla solo por eso, anotarlo y seguir).
- [ ] **Step 5: Commit** `feat(pricing): take unit prices as an input map`.

## Task 2: Migraciones y respaldo

**Files:**
- Create: `apps/api/migrations/007_create_price_snapshots.sql`, `apps/api/migrations/008_add_quote_snapshot.sql`
- Modify: `apps/api/tests/Db/MigratorTest.php` (conteo 6 a 8), `apps/api/tests/Backup/EncryptedBackupTest.php`

**Interfaces:**
- Produces tablas: `price_snapshots(id, created_at DATETIME, admin_id INT UNSIGNED NULL, note VARCHAR(255) NULL)`; `price_items(snapshot_id, item_key VARCHAR(32), reference_cop INT, cost_cop INT, discount_pct TINYINT, unit_cop INT, floor_applied TINYINT, PK(snapshot_id,item_key), FK snapshot)`; `price_references(id, snapshot_id, item_key, price_cop INT, source VARCHAR(255), FK snapshot)`; columna `quotes.snapshot_id INT UNSIGNED NULL` con FK a `price_snapshots(id)`. Mismo motor y colación que `004_create_admins.sql`. `admin_id` sin FK (decisión mía: un dueño borrado no debe borrar el historial).

- [ ] **Step 1: Prueba que falla.** `MigratorTest` espera 8 migraciones y 8 filas en `schema_migrations`; agregar un caso que inserta una foto, un item y una referencia, y que borrar una foto referenciada por una cotización falla con error 1451. `EncryptedBackupTest`: tras migrar e insertar una foto, el volcado contiene `price_snapshots`.
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Db tests/Backup` con la base de pruebas (`eval "$(apps/api/bin/test-db env)"`). Esperado: FAIL.
- [ ] **Step 3: Escribir las dos migraciones.** `SqlDumper` ya vuelca todas las tablas base; solo verificar.
- [ ] **Step 4: Ejecutar.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): add price snapshot tables`.

## Task 3: Cálculo del precio unitario

**Files:**
- Create: `apps/api/src/Pricing/PriceItems.php`, `apps/api/src/Pricing/PriceCalculator.php`, `apps/api/tests/Pricing/PriceCalculatorTest.php`

**Interfaces:**
- Produces: `PriceItems::KEYS` (lista de las 6 claves) y `PriceItems::labels(): array<string,string>` (etiquetas en español para el panel: "Cámara básica", etc.).
- Produces: `PriceCalculator::unitPrice(array $marketCops, int $costCop, int $discountPct, int $minMarginPct): array{referenceCop:int, unitCop:int, floorApplied:bool}` y `PriceCalculator::median(array $values): int`.

- [ ] **Step 1: Prueba.** Casos: `[100000,120000,110000]`, costo 70000, descuento 10, margen 10 da `referenceCop` 110000, `unitCop` 99000, floor false. `[100000,100000,100000]`, costo 95000, descuento 10, margen 10 da piso 104500 y `unitCop` 104500, floor true. Promedio de `[1,2]` es 2 (redondeo al más cercano, mitades hacia arriba). Mediana de `[1,5,9,100]` es 7.
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Pricing/PriceCalculatorTest.php`. Esperado: FAIL.
- [ ] **Step 3: Implementar** con las fórmulas de Global Constraints. Rechazar con `InvalidArgumentException` una lista vacía.
- [ ] **Step 4: Ejecutar.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): add market price calculator`.

## Task 4: Validación de lo que escriben los dueños

**Files:**
- Create: `apps/api/src/Pricing/PriceValidator.php`, `apps/api/tests/Pricing/PriceValidatorTest.php`

**Interfaces:**
- Consumes: `PriceCalculator`, `PriceItems::KEYS`, reglas (`pricing.minMarginPct`).
- Produces: `PriceValidator::validate(array $post, int $minMarginPct, ?array $previousUnits): array{errors: array<string,string>, warnings: list<string>, items: array<string,array{refs: list<array{priceCop:int, source:string}>, costCop:int, discountPct:int, referenceCop:int, unitCop:int, floorApplied:bool}>}`. `$post` usa los campos `cost[<clave>]`, `discount[<clave>]`, `ref[<clave>][<0..4>][price]`, `ref[<clave>][<0..4>][source]`. `$previousUnits` es `array<string,int>|null` (precios unitarios de la foto anterior). Si `errors` no está vacío, `items` puede estar incompleto.
- Produces: `PriceValidator::parseCop(string $raw): ?int` (acepta `1.200.000`, `$ 1200000`, espacios; rechaza `1,5`, negativos, cero, letras).

- [ ] **Step 1: Pruebas** (una por línea): `parseCop('1.200.000')` es 1200000; `parseCop('1,5')`, `'-5'`, `'0'`, `'abc'`, `''` son null; menos de 3 referencias en una partida da error en esa clave; fuente `javascript:alert(1)` da error; fuente `https://tienda.example/x` pasa; fuente de 256 caracteres da error; descuento 51 da error; costo vacío da error; una referencia de 500000 entre `[100000,110000,120000]` da advertencia; unitario con cambio de 20 % frente a `$previousUnits` da advertencia; piso aplicado da advertencia.
- [ ] **Step 2: Ejecutar.** Esperado: FAIL.
- [ ] **Step 3: Implementar.** Las referencias con precio vacío y fuente vacía se ignoran; con uno de los dos solamente, error.
- [ ] **Step 4: Ejecutar.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): validate owner price entries`.

## Task 5: Repositorio de fotos y resolución para cotizar

**Files:**
- Create: `apps/api/src/Pricing/PriceRepository.php`, `apps/api/src/Pricing/PriceBook.php`, `apps/api/tests/Pricing/PriceRepositoryTest.php`, `apps/api/tests/Pricing/PriceBookTest.php` (ambas extienden `DbTestCase`)

**Interfaces:**
- Consumes: la salida `items` de `PriceValidator`.
- Produces: `PriceRepository::__construct(PDO $pdo)`; `publish(array $items, ?int $adminId, DateTimeImmutable $now, ?string $note): int` (transacción: foto, items y referencias); `latest(): ?array{id:int, publishedAt:DateTimeImmutable, units:array<string,int>}`; `find(int $id): ?array` (misma forma); `nextAfter(int $id): ?array{id:int, publishedAt:DateTimeImmutable}`; `history(int $limit = 30): list<array{id,publishedAt,adminEmail:?string,note:?string}>`; `detail(int $id): ?array` (con items y referencias, para el panel).
- Produces: `PriceBook::__construct(PriceRepository $repo, int $priceValidDays)`; `current(DateTimeImmutable $now): ?array` (la última si no venció); `forQuote(?int $clientSnapshotId, DateTimeImmutable $now): array{status:'ok', snapshot:array}|array{status:'unavailable'}|array{status:'changed', snapshot:array}`. Con `$clientSnapshotId` null y foto vigente: ok con la vigente.

- [ ] **Step 1: Pruebas.** Publicar dos fotos y leer: `latest()` devuelve la segunda; si falla una inserción de referencia a mitad, no queda ni foto ni items (transacción). `PriceBook`: sin fotos, unavailable; foto de hace 4 días con `priceValidDays` 3, unavailable; id del cliente igual al vigente, ok; id anterior cuya siguiente se publicó hace 2 horas, ok con la foto anterior; id anterior cuya siguiente se publicó hace 30 horas, changed con la vigente; id inexistente, changed.
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Pricing`. Esperado: FAIL.
- [ ] **Step 3: Implementar** con sentencias preparadas. La hora se guarda en UTC como el resto del proyecto.
- [ ] **Step 4: Ejecutar.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): store price snapshots and resolve them for quotes`.

## Task 6: Endpoint público y cotización con foto

**Files:**
- Create: `apps/api/src/Http/PricesController.php`, `apps/api/public/prices.php`, `apps/api/tests/Http/PricesControllerTest.php`
- Modify: `apps/api/src/Http/QuoteController.php`, `apps/api/src/Http/Validator.php`, `apps/api/src/Repo/QuoteRepository.php`, `apps/api/public/.htaccess`, `apps/api/bin/dev-serve.php`, `ops/deploy/assemble-api.sh`, `ops/deploy/test/assemble-api.test.sh`, `apps/api/tests/Http/QuoteControllerTest.php`

**Interfaces:**
- Consumes: `PriceBook::current`, `PriceBook::forQuote`; estimador de la Tarea 1.
- Produces: `PricesController::handle(string $method, array $headers): array{status:int, body:array, headers?:array}` con cuerpo `{ok:true, snapshotId:int, publishedAt:string(ISO 8601 UTC), items:array<string,int>}` o `{ok:false, error:'prices_unavailable'}` (503).
- `POST /api/quote` acepta el campo `snapshotId` (entero positivo o ausente); respuestas nuevas: 503 `{ok:false,error:'prices_unavailable'}`; 409 `{ok:false,error:'prices_changed', snapshotId, publishedAt, items}`; el 201 agrega `snapshotId`. El `Validator` rechaza `snapshotId` no entero con 422 en el campo `snapshotId`. `QuoteRepository::create` guarda `snapshot_id`.
- El `.htaccess` deja pasar `GET prices` (y `prices.php`) sin exigir JSON, y mantiene la regla POST de `quote`. `prices.php` aplica `HttpGuard` igual que `quote.php`.

- [ ] **Step 1: Pruebas.** `PricesControllerTest`: 200 con solo claves `ok, snapshotId, publishedAt, items`, `Cache-Control: no-store`, y el JSON serializado no contiene `cost`, `discount`, `source` ni `reference`; 503 sin foto; 503 con foto vencida; 405 con POST. `QuoteControllerTest`: sin foto, 503 y cero filas en `quotes`; con foto vigente, 201 y la fila tiene `snapshot_id`; `snapshotId` de 31 horas atrás, 409 con precios nuevos y cero filas; `snapshotId` `"abc"` y `-1`, 422 (Review Focus 3); el total del 201 coincide con el cálculo de la Tarea 1 usando los precios de la foto.
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Http`. Esperado: FAIL.
- [ ] **Step 3: Implementar.** El controlador de cotización pide a `PriceBook::forQuote` antes de estimar y llama al estimador con `$snapshot['units']`. `dev-serve.php` publica una foto de relleno al arrancar. `assemble-api.sh` y su prueba incluyen `prices.php`.
- [ ] **Step 4: Ejecutar** `vendor/bin/phpunit` completo y `bash ops/deploy/test/assemble-api.test.sh`. Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): serve daily prices and quote against a snapshot`.

## Task 7: Pantallas "Precios del día" en el panel

**Files:**
- Modify: `apps/api/src/Admin/AdminApp.php`, `apps/api/templates/admin/list.php` (enlace a Precios), `apps/api/public/admin/admin.css` si hace falta
- Create: `apps/api/templates/admin/prices.php`, `prices_preview.php`, `prices_history.php`, `price_detail.php`, `apps/api/tests/Admin/AdminPricesTest.php`

**Interfaces:**
- Consumes: `PriceValidator::validate`, `PriceRepository`, `PriceItems::labels`.
- Acciones nuevas (parámetro `a`): `prices` (GET formulario prellenado con costos y descuentos de la foto vigente; POST vista previa), `prices_publish` (POST), `prices_history` (GET), `price_detail` (GET, `id`). Todo POST exige sesión y CSRF (hoy el panel rechaza cualquier POST autenticado salvo logout; se amplía solo para estas acciones). La vista previa es sin estado: repite los datos como campos ocultos escapados y publica con otro POST que vuelve a validar todo. Con advertencias, `prices_publish` exige el campo `confirm=1`. `admin_id` sale de la sesión. Los costos solo se ven en el panel.

- [ ] **Step 1: Pruebas** (con `ArraySessionStore`, como `AdminAppTest`): sin sesión, `prices` redirige a login y no guarda nada; POST sin CSRF da 403; POST de vista previa válido muestra promedio, unitario y no guarda (cero filas); POST de `prices_publish` válido guarda una foto con el `admin_id` de la sesión; con advertencia y sin `confirm` no guarda; precios `1.200.000` se aceptan y `1,5` muestra error en esa casilla (Review Focus 1); fuente `<script>alert(1)</script>` se imprime escapada en vista previa e historial (Review Focus 2); el HTML de las cuatro pantallas no contiene `<script`; promedio bajo el costo muestra "piso aplicado" (Review Focus 5); historial lista las fotos y el detalle muestra referencias y fuentes.
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Admin`. Esperado: FAIL.
- [ ] **Step 3: Implementar** las acciones y plantillas siguiendo `list.php` y `detail.php` (escape con el mismo ayudante, textos en español). Cualquier error de validación vuelve a mostrar el formulario con los valores escritos.
- [ ] **Step 4: Ejecutar** `vendor/bin/phpunit tests/Admin`. Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): add daily prices screens to the owner panel`.

## Task 8: PDF y correos con la foto de la cotización

**Files:**
- Modify: `apps/api/src/Pdf/QuotePdf.php`, `apps/api/templates/quote-pdf.html.php`, `apps/api/src/Mail/QuoteMailBuilder.php`, `apps/api/templates/quote-client.html.php`, `quote-client.txt.php`, `apps/api/src/Admin/QuoteListQuery.php` (incluir `snapshot_id` en `find`), tests `Pdf/QuotePdfTest.php`, `Mail/QuoteMailBuilderTest.php`

**Interfaces:**
- `QuotePdf` recibe un `PriceRepository`; `build` recalcula el desglose con la foto `snapshot_id` de la cotización (si es null o no existe, omite el desglose, igual que hoy con `rules_version` distinto). Reemplazar `VALIDITY_DAYS` por `pricing.quoteValidDays` de las reglas. El PDF y el correo al cliente dicen "Precios del [d/m/Y de la foto]. Válida hasta [d/m/Y]".

- [ ] **Step 1: Pruebas.** El PDF de una cotización con foto muestra el desglose y la fecha de la foto; sin foto no muestra desglose pero sí el total; la vigencia es 3 días según las reglas; el correo al cliente contiene "Válida hasta".
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Pdf tests/Mail`. Esperado: FAIL.
- [ ] **Step 3: Implementar.**
- [ ] **Step 4: Ejecutar.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): show price date and validity on quotes`.

## Task 9: Cotizador web con precios del día

**Files:**
- Modify: `apps/web/src/lib/api.ts`, `apps/web/src/components/quoter/Quoter.tsx` y los pasos que llamen a `estimateCameras`, `apps/web/e2e/quoter.spec.ts`, pruebas unitarias de `lib/api` si existen
- Create: `apps/web/src/components/quoter/usePrices.ts`, `apps/web/e2e/mock-prices.ts`

**Interfaces:**
- `fetchPrices(): Promise<PricesResponse>` con `PricesResponse = {status:'ok', snapshotId:number, publishedAt:string, prices:PriceMap} | {status:'unavailable'} | {status:'network'}`. `QuotePayload` agrega `snapshotId: number`. `QuoteResponse` agrega `{status:'prices_changed', snapshotId:number, prices:PriceMap}` y `{status:'unavailable'}` (503 `prices_unavailable`). `usePrices(): {state:'loading'|'ready'|'unavailable', snapshotId?:number, prices?:PriceMap, publishedAt?:string, replace(next): void}`.
- `Quoter` no calcula ni muestra precio hasta `ready`; en `unavailable` muestra "Los precios se están actualizando" con `FallbackActions` (WhatsApp). Si el envío devuelve `prices_changed`, reemplaza los precios, avisa "Los precios cambiaron, revisa el nuevo valor" y no envía otra vez sola. Toda llamada a `estimateCameras` pasa `prices`.
- `mockPrices(page, opts?)` en `e2e/mock-prices.ts` intercepta `**/api/prices` con los precios de `fixtures/cameras-prices.json`; los casos existentes de `quoter.spec.ts` lo usan.

- [ ] **Step 1: Pruebas e2e que fallan** en `quoter.spec.ts`: con precios simulados se ve el total esperado (590.000 para casa, 1 cámara, básico); con `/api/prices` en 503 se ve el aviso y el enlace de WhatsApp, y no hay total; un envío que responde 409 con precios nuevos muestra el total nuevo y el aviso; el envío incluye `snapshotId` en el cuerpo.
- [ ] **Step 2: Ejecutar** `pnpm --filter @guardia/web e2e --project=quoter` con `NEXT_PUBLIC_WHATSAPP_NUMBER=` vacío. Esperado: FAIL.
- [ ] **Step 3: Implementar** según las Interfaces. `fetchPrices` valida la forma de la respuesta como `submitQuote` y trata cualquier cosa distinta como `unavailable`.
- [ ] **Step 4: Ejecutar** `pnpm typecheck`, `pnpm lint`, `pnpm test` y los e2e de todos los proyectos (default, fixtures, configured, quoter). Esperado: todo en verde.
- [ ] **Step 5: Commit** `feat(web): quote with the daily prices`.

## Task 10: Recordatorio diario por correo

**Files:**
- Create: `apps/api/src/Ops/PriceReminder.php`, `apps/api/bin/price-reminder.php`, `apps/api/tests/Ops/PriceReminderTest.php`

**Interfaces:**
- Consumes: `PriceRepository::latest`, `Mailer`, `Message`.
- Produces: `PriceReminder::run(PriceRepository $repo, Mailer $mailer, string $to, string $panelUrl, DateTimeImmutable $now): bool` (true si envió). No envía si la última foto se publicó el mismo día calendario en `America/Bogota`. El destinatario y el remitente salen de la misma configuración que usa el aviso de cotizaciones; `bin/price-reminder.php` sigue el patrón de `bin/purge.php` (solo CLI, `GUARDIA_CONFIG`, sin datos personales en la salida, latido con `Heartbeat`).

- [ ] **Step 1: Pruebas** con `FakeMailer`: sin foto de hoy, envía un correo con el enlace al panel; con foto de hoy, no envía; foto publicada a las 23:30 hora de Bogotá (04:30 UTC del día siguiente) cuenta como del día de Bogotá; si el envío falla devuelve false sin lanzar excepción.
- [ ] **Step 2: Ejecutar** `vendor/bin/phpunit tests/Ops`. Esperado: FAIL.
- [ ] **Step 3: Implementar.**
- [ ] **Step 4: Ejecutar.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat(api): add daily price reminder`.

## Task 11: Documentación y lanzamiento

**Files:**
- Modify: `docs/launch-checklist-phase2.md`, `docs/guia-paso-a-paso.md`, `docs/plans/README.md`

- [ ] **Step 1:** En la lista de lanzamiento del cotizador agregar: publicar al menos una foto real de precios; cron diario de `bin/price-reminder.php` a la hora acordada (hora de Bogotá); definir descuento, margen mínimo y días de vigencia reales en `cameras.json`; nombres definitivos de partidas.
- [ ] **Step 2:** En la guía paso a paso agregar cómo usar "Precios del día" (qué escribir, qué significan las advertencias) y cómo crear el cron en cPanel.
- [ ] **Step 3:** Registrar este plan en `docs/plans/README.md`. Ejecutar `pnpm lint`.
- [ ] **Step 4: Commit** `docs: document the daily prices flow`.

---

## Autorevisión

- Cobertura del diseño: 5.1 y 5.2 (Tareas 1, 3), 5.3 (2, 5), 5.4 (4, 7), 5.5 y 5.6 (6, 9), 5.7 (1), 5.8 (10), 5.10 (11). La sección 5.9 queda fuera a propósito.
- Decisión mía de este plan: un solo código `prices_unavailable` para "no hay foto" y "foto vencida"; así el navegador solo maneja un caso.
- Decisión mía: el estimador recibe los precios como tercer argumento (no se fusionan en las reglas) para que un precio olvidado falle en voz alta en vez de caer a un valor viejo.
- Nombres consistentes entre tareas: `PriceMap`, `PRICE_ITEM_KEYS`, `PriceItems::KEYS`, `PriceCalculator::unitPrice`, `PriceValidator::validate`, `PriceRepository::{publish,latest,find,nextAfter,history,detail}`, `PriceBook::{current,forQuote}`, `snapshotId`.
