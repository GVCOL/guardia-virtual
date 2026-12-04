# PDF y vista de cotizaciones — Plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Adjuntar la cotización en PDF al correo del cliente, dar a los dueños una vista de solo lectura de las cotizaciones recibidas, y poder atender los derechos del titular (consultar, corregir, borrar) sin tocar la base de datos a mano.

**Architecture:** El PDF se genera en PHP a partir del mismo `Estimate` guardado. La vista de los dueños es una página PHP pequeña protegida por usuario y contraseña, sin escritura salvo el borrado a solicitud del titular. Todo reutiliza las tablas del plan 02.

**Tech Stack:** PHP 8.x, Dompdf (decisión en la tarea 1), PHPUnit, MySQL/MariaDB.

**Spec:** `docs/design/2026-12-04-arquitectura-design.md`

## Global Constraints

- PDF generado en PHP (Dompdf o TCPDF; la elección se decide en la tarea 1).
- Retención de cotizaciones: 12 meses, con borrado automático. Datos mínimos: nombre, correo, celular y municipio.
- La instalación siempre viene incluida en el precio; el PDF lo dice y aclara que el valor es un estimado.
- Sin emojis. Texto en español. Código en inglés.
- Los datos personales no se registran en los archivos de log.
- Commits: Conventional Commits en inglés, descripción corta, imperativo, sin punto final.

## Review Focus

- Nombre del cliente con tildes, eñes, comillas o etiquetas HTML: el PDF se genera bien y no ejecuta marcado.
- PDF que falla al generarse: el correo sale sin adjunto y con el resumen en el cuerpo; la cotización no se pierde.
- Vista de cotizaciones sin credenciales o con credenciales erróneas: 401 y límite de intentos; nunca muestra datos.
- Borrado a solicitud de un titular: elimina todas sus cotizaciones por correo, deja constancia sin datos personales y no toca las de otros.
- Cotización con 16 cámaras o con muchos conceptos: el PDF cabe en una hoja carta o sigue en una segunda sin cortar filas.
- Exportación CSV con celdas que empiezan por `=`, `+`, `-` o `@`: se neutralizan para que no ejecuten fórmulas en Excel.

---

### Task 1: Decidir la librería de PDF con una prueba rápida

**Files:**
- Create: `docs/decisions/0001-pdf-library.md`, `apps/api/spikes/pdf/` (descartable)

**Interfaces:**
- Produces: decisión registrada de usar Dompdf o TCPDF.

- [ ] **Step 1:** Con la versión de PHP del hosting (según `docs/hosting-capabilities.md`), generar la cotización de ejemplo con ambas librerías a partir del mismo `Estimate` y de la maqueta `cotizacion_en_pdf_hoja_carta_guardia_virtual`.
- [ ] **Step 2:** Comparar fidelidad con el diseño, tiempo de generación y memoria usada (`memory_get_peak_usage`) frente al límite de PHP del hosting.
- [ ] **Step 3:** Escribir `0001-pdf-library.md` con la decisión, los números medidos y la razón. Borrar `spikes/`.
- [ ] **Step 4: Commit**

```bash
git add docs/decisions
git commit -m "docs: record pdf library decision"
```

### Task 2: Generar el PDF de la cotización

**Files:**
- Create: `apps/api/src/Pdf/QuotePdf.php`, `apps/api/templates/quote-pdf.html.php`
- Test: `apps/api/tests/Pdf/QuotePdfTest.php`

**Interfaces:**
- Consumes: la fila de `quotes` y `Estimate`.
- Produces: `QuotePdf::render(array $quote, array $estimate): string` devuelve los bytes del PDF (tamaño carta). Contiene logo, nombre, municipio, desglose, total, la frase "La instalación está incluida", la vigencia del estimado y los datos de contacto de la empresa.

- [ ] **Step 1: Escribir las pruebas fallidas:** el resultado empieza por `%PDF-`; con nombre `María "Peña" <b>x</b>` el texto extraído del PDF contiene el nombre literal y no interpreta la etiqueta; 16 cámaras generan un PDF válido de 1 o 2 páginas; el peso es menor de 500 KB.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar con la librería elegida. Escapar toda entrada.
- [ ] **Step 4: Verificar** que pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/api
git commit -m "feat(api): generate quote pdf"
```

### Task 3: Adjuntar el PDF al correo

**Files:**
- Modify: `apps/api/src/Mail/QuoteMailBuilder.php`, `apps/api/src/Http/QuoteController.php`
- Test: `apps/api/tests/Mail/QuotePdfAttachmentTest.php`

**Interfaces:**
- Consumes: `QuotePdf::render`.
- Produces: el `Message` del cliente incluye el adjunto `cotizacion-guardia-virtual-<public_id>.pdf`.

- [ ] **Step 1: Escribir las pruebas fallidas:** el correo al cliente tiene un adjunto `application/pdf` con ese nombre; si `QuotePdf::render` lanza una excepción, el correo se envía sin adjunto, la cotización se guarda, y se registra un error sin datos personales.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar. El PDF solo va al cliente, no a los dueños.
- [ ] **Step 4: Verificar** que pasa y abrir el PDF recibido en un correo real de prueba.
- [ ] **Step 5: Commit**

```bash
git add apps/api
git commit -m "feat(api): attach pdf to client email"
```

### Task 4: Vista de cotizaciones para los dueños

**Files:**
- Create: `apps/api/public/admin/index.php`, `apps/api/public/admin/.htaccess`, `apps/api/src/Admin/Auth.php`, `QuoteListQuery.php`, `CsvExporter.php`, `apps/api/bin/create-admin.php`
- Modify: `apps/api/migrations/` (nueva `004_create_admins.sql`)
- Test: `apps/api/tests/Admin/AuthTest.php`, `tests/Admin/CsvExporterTest.php`, `tests/Admin/QuoteListQueryTest.php`

**Interfaces:**
- Produces:
  - `admins(id, email UNIQUE, password_hash, created_at)` con `password_hash()` de PHP (Argon2id o bcrypt).
  - `Auth::attempt(string $email, string $password, string $ip): bool` con límite de 5 intentos por 15 minutos por `ip_hash`.
  - `QuoteListQuery::page(int $page, ?string $search): array{rows: array, total: int}` busca por correo, nombre o municipio, 25 por página, solo lectura.
  - `CsvExporter::toCsv(array $rows): string` neutraliza celdas que empiezan por `=`, `+`, `-` o `@` anteponiendo `'`.
  - `bin/create-admin.php <email>` pide la contraseña por la terminal y nunca la imprime.

- [ ] **Step 1: Escribir las pruebas fallidas:** credenciales correctas inician sesión; 5 fallos seguidos bloquean al sexto intento aunque la contraseña sea correcta; `toCsv` convierte `=HYPERLINK(...)` en `'=HYPERLINK(...)`; la búsqueda por correo con `%` o `_` no actúa como comodín; la página 2 con 30 filas devuelve 5.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar la vista con sesión PHP (`cookie` `HttpOnly`, `Secure`, `SameSite=Strict`), cabecera `X-Robots-Tag: noindex`, listado, detalle y botón "Exportar CSV". La carpeta `admin/` se despliega con su propio `.htaccess` que obliga HTTPS.
- [ ] **Step 4: Verificar** que pasa y probar en navegador: sin sesión se redirige al inicio de sesión y no se ve ningún dato.
- [ ] **Step 5: Commit**

```bash
git add apps/api
git commit -m "feat(api): add owner quote list with csv export"
```

### Task 5: Derechos del titular: consultar y borrar por correo

**Files:**
- Create: `apps/api/bin/subject-request.php`, `apps/api/src/Privacy/SubjectRequest.php`, `docs/legal/procedimiento-derechos-titular.md`
- Modify: `apps/api/migrations/` (nueva `005_create_privacy_log.sql`)
- Test: `apps/api/tests/Privacy/SubjectRequestTest.php`

**Interfaces:**
- Produces:
  - `privacy_log(id, created_at, action ENUM('export','delete'), email_hash CHAR(64), rows_affected INT)`, sin datos personales en claro.
  - `SubjectRequest::export(PDO $pdo, string $email): array` devuelve todas las cotizaciones de ese correo.
  - `SubjectRequest::delete(PDO $pdo, string $email): int` borra las cotizaciones y los `consents` huérfanos de ese correo y devuelve cuántas filas borró.

- [ ] **Step 1: Escribir las pruebas fallidas:** con cotizaciones de `a@x.com` y `b@x.com`, `delete('a@x.com')` borra solo las de A, devuelve la cantidad correcta y deja una fila en `privacy_log` con el hash del correo y no el correo; la comparación ignora mayúsculas; `export` de un correo sin datos devuelve una lista vacía.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar. `bin/subject-request.php export|delete <correo>` imprime un resumen sin datos personales salvo en `export`.
- [ ] **Step 4:** `procedimiento-derechos-titular.md` describe el paso a paso para los dueños: recibir la solicitud en el correo de privacidad, verificar identidad, ejecutar el comando y responder dentro de los plazos de la ley (revisar los plazos exactos con el abogado).
- [ ] **Step 5: Verificar** que pasa.
- [ ] **Step 6: Commit**

```bash
git add apps/api docs/legal
git commit -m "feat(api): add data subject export and delete"
```

### Task 6: Lanzamiento de la fase 2

**Files:**
- Create: `docs/launch-checklist-phase2.md`

- [ ] **Step 1:** Listar: el primer administrador creado con `create-admin.php`, contraseñas guardadas en un gestor, `admin/` sin indexar, un PDF real recibido y revisado en celular, y una solicitud de borrado de prueba ejecutada de punta a punta.
- [ ] **Step 2: Verificar** en producción cada punto. Esperado: evidencia anotada junto a cada uno.
- [ ] **Step 3: Commit**

```bash
git add docs/launch-checklist-phase2.md
git commit -m "docs: add phase 2 launch checklist"
```
