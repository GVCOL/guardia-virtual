# Sitio de presentación — Plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publicar el sitio que los clientes esperan ver: portada, productos, servicios, proyectos, nosotros y contacto, bonito, rápido y con SEO local, con el botón "Cotizar" siempre visible.

**Architecture:** Páginas estáticas de Next.js. El contenido vive en archivos JSON dentro de `apps/web/content`, validado con Zod durante el build (un contenido inválido rompe el build). Las secciones sin contenido publicado muestran un banner "Próximamente". Las imágenes se optimizan en el build.

**Tech Stack:** Next.js (export estático), TypeScript, Tailwind CSS, Motion (animaciones), Zod, sharp (script de imágenes), Vitest, Playwright, axe-core, Lighthouse CI.

**Spec:** `docs/design/2026-12-04-arquitectura-design.md`

## Global Constraints

- Next.js con `output: 'export'`, `trailingSlash: true`, `images: { unoptimized: true }`; solo modo claro.
- Sin emojis en el sitio: íconos de línea, animaciones sutiles y fotos reales. Texto del sitio en español.
- Los dueños no editan contenido: lo hace el desarrollador, desde archivos del repositorio.
- Cobertura inicial solo en Antioquia.
- La instalación siempre viene incluida en el precio de la cotización.
- Precios de relleno nunca se publican: un producto sin precio real muestra "Cotiza" en vez de una cifra.
- Analítica sin cookies, o ninguna al inicio. Sin iframes ni scripts de terceros que pongan cookies.
- Commits: Conventional Commits en inglés, descripción corta, imperativo, sin punto final.

## Review Focus

- Producto con `draft: true` o sin imágenes: no aparece en listados, en rutas ni en el sitemap.
- Sección sin elementos publicados (por ejemplo, proyectos): muestra el banner "Próximamente" y no una página vacía.
- Contenido con un campo faltante o un `slug` duplicado: el build falla con el nombre del archivo y el campo.
- Usuario con `prefers-reduced-motion`: las animaciones se desactivan y el contenido sigue legible.
- Celular con datos móviles: ninguna página supera el presupuesto de peso y el contenido llega antes de las animaciones.
- Enlace de WhatsApp sin número configurado: el botón no se muestra en vez de apuntar a una URL rota.

---

### Task 1: Estructura común: encabezado, pie y componentes base

**Files:**
- Create: `apps/web/src/components/layout/Header.tsx`, `Footer.tsx`, `WhatsAppButton.tsx`, `apps/web/src/components/ui/Section.tsx`, `Button.tsx`, `ComingSoonBanner.tsx`, `apps/web/src/lib/site.ts`
- Modify: `apps/web/src/app/layout.tsx`
- Test: `apps/web/e2e/layout.spec.ts`

**Interfaces:**
- Produces: `siteConfig` en `lib/site.ts`: `{ name: 'Guardia Virtual', url: string, whatsappNumber: string | undefined, email: string | undefined, coverage: 'Antioquia' }` leída de `NEXT_PUBLIC_SITE_URL`, `NEXT_PUBLIC_WHATSAPP_NUMBER`, `NEXT_PUBLIC_CONTACT_EMAIL`. `buildWhatsAppUrl(message: string): string | undefined` (devuelve `undefined` si no hay número). Componente `ComingSoonBanner({ title: string, description?: string })`.

- [ ] **Step 1: Escribir la prueba fallida** `layout.spec.ts`: en `/`, `/productos/` y `/contacto/` el encabezado contiene un enlace "Cotizar" a `/cotizar/` y enlaces a Productos, Servicios, Proyectos y Nosotros; el pie contiene enlace a la política de datos. Sin `NEXT_PUBLIC_WHATSAPP_NUMBER` no hay botón de WhatsApp.
- [ ] **Step 2:** Ejecutar la prueba. Esperado: falla.
- [ ] **Step 3:** Implementar encabezado fijo con el botón "Cotizar" destacado (rojo primario) y menú móvil accesible, pie con enlaces legales y contacto, y `WhatsAppButton` flotante que usa `buildWhatsAppUrl`.
- [ ] **Step 4: Verificar** que la prueba pasa. Probar manualmente en un ancho de 375 px.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add header, footer and base components"
```

### Task 2: Modelo de contenido validado en el build

**Files:**
- Create: `apps/web/src/content/schema.ts`, `apps/web/src/content/load.ts`, `apps/web/content/products/*.json`, `apps/web/content/services/*.json`, `apps/web/content/projects/*.json`
- Test: `apps/web/tests/content.test.ts`

**Interfaces:**
- Produces:
  - `productSchema`: `{ slug: string, name: string, category: 'camara' | 'grabador' | 'accesorio' | 'internet', summary: string, specs: { label: string, value: string }[], images: string[], priceFromCop?: number, draft: boolean }`.
  - `serviceSchema`: `{ slug, name, summary, steps: string[], image?: string, draft }`.
  - `projectSchema`: `{ slug, title, municipio: string, summary, images: string[], year: number, draft }`.
  - `getProducts(): Product[]`, `getProduct(slug: string): Product | undefined`, `getServices()`, `getProjects()`: devuelven solo elementos con `draft: false` y al menos una imagen, ordenados por nombre.

- [ ] **Step 1: Escribir las pruebas fallidas** en `content.test.ts`:
  - `getProducts()` excluye un producto con `draft: true`.
  - Un archivo con `slug` duplicado lanza un error que incluye el nombre del archivo.
  - Un producto sin `name` lanza un error que incluye la ruta del archivo y el campo `name`.
  - Un producto con `priceFromCop: 0` o negativo es inválido.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar los esquemas con Zod y los cargadores, que leen los JSON con `node:fs` en tiempo de build.
- [ ] **Step 4:** Crear contenido de muestra para 2 productos, 2 servicios y 1 proyecto, todos con `draft: true` mientras no haya fotos reales. Nunca poner una cifra inventada en `priceFromCop`.
- [ ] **Step 5: Verificar** que `pnpm --filter @guardia/web test` pasa.
- [ ] **Step 6: Commit**

```bash
git add apps/web
git commit -m "feat(web): add validated content model"
```

### Task 3: Pipeline de imágenes

**Files:**
- Create: `apps/web/scripts/optimize-images.mjs`, `apps/web/src/components/ui/Picture.tsx`, `apps/web/images-src/.gitkeep`
- Modify: `apps/web/package.json` (script `prebuild`)
- Test: `apps/web/tests/images.test.ts`

**Interfaces:**
- Produces: `optimize-images.mjs` lee `images-src/**` y escribe a `public/img/` versiones AVIF y WebP de anchos 480, 960 y 1600, más un placeholder borroso en base64 en `public/img/manifest.json` con forma `{ [name: string]: { width: number, height: number, blur: string } }`. Componente `Picture({ name: string, alt: string, sizes: string, priority?: boolean })`.

- [ ] **Step 1: Escribir la prueba fallida:** dado `fixture.jpg` de 2000x1000, el script genera tres anchos en AVIF y WebP y una entrada del manifiesto con `width: 2000` y `height: 1000`. Una imagen sin `alt` no compila (el tipo de `Picture` exige `alt`).
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar con `sharp`. `Picture` renderiza `<picture>` con AVIF, WebP y respaldo, y `loading="lazy"` salvo si `priority`.
- [ ] **Step 4: Verificar** que pasa y que `pnpm build` ejecuta el script primero.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add image optimization pipeline"
```

### Task 4: Portada

**Files:**
- Create: `apps/web/src/app/page.tsx`, `apps/web/src/components/home/Hero.tsx`, `ServicesPreview.tsx`, `FeaturedProducts.tsx`, `TrustPoints.tsx`, `CtaBand.tsx`, `apps/web/src/components/ui/Reveal.tsx`
- Test: `apps/web/e2e/home.spec.ts`

**Interfaces:**
- Consumes: `getProducts`, `getServices`, `ComingSoonBanner`, `Picture`, `Button`.
- Produces: `Reveal({ children })` aplica una animación de entrada con Motion y no anima con `prefers-reduced-motion`.

- [ ] **Step 1: Escribir la prueba fallida** `home.spec.ts`: la portada tiene un único `h1`, dos botones ("Cotizar ahora" a `/cotizar/` y "Ver productos" a `/productos/`), y la sección de productos destacados muestra el banner "Próximamente" cuando no hay productos publicados. Con `reducedMotion: 'reduce'` los elementos con `Reveal` son visibles de inmediato.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar la portada según el mockup `guardia_virtual_inicio_1` de Stitch: mensaje principal ("instalado por sus dueños, sin intermediarios"), puntos de confianza (sin terceros, instalación propia, precios más bajos, cobertura en Antioquia), vista previa de servicios, productos destacados y banda final de "Cotizar". Mientras no haya fotos reales, el bloque principal usa el logo sobre un fondo de tokens, sin imágenes de relleno inventadas.
- [ ] **Step 4: Verificar** que pasa y revisar en 375 px y 1280 px.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add home page"
```

### Task 5: Catálogo de productos

**Files:**
- Create: `apps/web/src/app/productos/page.tsx`, `apps/web/src/app/productos/[slug]/page.tsx`, `apps/web/src/components/products/ProductCard.tsx`, `ProductGrid.tsx`, `CategoryFilter.tsx`, `apps/web/src/lib/format.ts`
- Test: `apps/web/tests/format.test.ts`, `apps/web/e2e/products.spec.ts`

**Interfaces:**
- Consumes: `getProducts`, `getProduct`.
- Produces: `formatCop(amount: number): string` devuelve `$1.850.000`. `generateStaticParams` en la ficha devuelve un parámetro por producto publicado.

- [ ] **Step 1: Escribir las pruebas fallidas:** `formatCop(1850000)` es `$1.850.000` y `formatCop(580000)` es `$580.000`. E2E: un producto sin `priceFromCop` muestra "Cotiza" y no una cifra; el filtro por categoría oculta los productos de otras categorías sin recargar; cada ficha tiene un enlace "Cotizar" a `/cotizar/`.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar listado con filtro de categoría (estado en el cliente, categoría en la URL como `?categoria=camara`) y ficha con galería, especificaciones y el botón "Cotizar". Sin productos publicados, el listado muestra `ComingSoonBanner`.
- [ ] **Step 4: Verificar** que pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add product catalog pages"
```

### Task 6: Servicios, proyectos y nosotros

**Files:**
- Create: `apps/web/src/app/servicios/page.tsx`, `apps/web/src/app/proyectos/page.tsx`, `apps/web/src/app/nosotros/page.tsx`, `apps/web/src/components/projects/ProjectCard.tsx`, `apps/web/src/components/services/ServiceSteps.tsx`
- Test: `apps/web/e2e/sections.spec.ts`

**Interfaces:**
- Consumes: `getServices`, `getProjects`, `ComingSoonBanner`.

- [ ] **Step 1: Escribir la prueba fallida:** sin proyectos publicados, `/proyectos/` muestra "Próximamente"; con uno publicado, lo lista con su municipio. `/nosotros/` menciona que todo es hecho por los dueños y la cobertura en Antioquia. No hay reseñas ni formularios de reseñas (fuera de alcance).
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar las tres páginas según los mockups `servicios`, `proyectos` y `nosotros` de Stitch (sin reseñas). El texto de "Nosotros" es de relleno marcado con `{{pendiente}}` hasta que el usuario entregue el real.
- [ ] **Step 4: Verificar** que pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add services, projects and about pages"
```

### Task 7: Contacto y página provisional de cotización

**Files:**
- Create: `apps/web/src/app/contacto/page.tsx`, `apps/web/src/app/cotizar/page.tsx`
- Test: `apps/web/e2e/contact.spec.ts`

**Interfaces:**
- Consumes: `siteConfig`, `buildWhatsAppUrl`.
- Produces: `/cotizar/` provisional, que el plan 02 reemplaza por el cotizador.

- [ ] **Step 1: Escribir la prueba fallida:** `/contacto/` muestra WhatsApp (solo si hay número), correo y zona de cobertura "Antioquia". Sin formulario. `/cotizar/` muestra "Estamos preparando el cotizador" y un botón de WhatsApp con el mensaje `Hola, quiero cotizar`.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar ambas páginas.
- [ ] **Step 4: Verificar** que pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add contact and placeholder quote pages"
```

### Task 8: SEO local y datos estructurados

**Files:**
- Create: `apps/web/src/app/sitemap.ts`, `apps/web/src/app/robots.ts`, `apps/web/src/lib/seo.ts`
- Modify: páginas existentes para exportar `metadata`
- Test: `apps/web/tests/seo.test.ts`

**Interfaces:**
- Produces: `buildLocalBusinessJsonLd(): object` con tipo `LocalBusiness`, `areaServed: 'Antioquia'` y sin datos personales. `sitemap()` lista solo rutas publicadas.

- [ ] **Step 1: Escribir las pruebas fallidas:** el sitemap incluye `/productos/<slug>/` solo para productos publicados y nunca `/cotizar/` con parámetros. `robots.txt` apunta al sitemap. Cada página tiene `title` y `description` únicos. El JSON-LD tiene `areaServed` igual a `Antioquia`.
- [ ] **Step 2:** Ejecutar. Esperado: falla.
- [ ] **Step 3:** Implementar. Imagen Open Graph con el logo.
- [ ] **Step 4: Verificar** que pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/web
git commit -m "feat(web): add sitemap, robots and structured data"
```

### Task 9: Puertas de calidad: accesibilidad, rendimiento y animación reducida

**Files:**
- Create: `apps/web/e2e/a11y.spec.ts`, `lighthouserc.json`
- Modify: `.github/workflows/ci.yml`

**Interfaces:**
- Consumes: todas las páginas.

- [ ] **Step 1: Escribir la prueba:** con `@axe-core/playwright`, ninguna página principal tiene violaciones de nivel `serious` o `critical`.
- [ ] **Step 2:** Configurar Lighthouse CI para móvil con umbrales de rendimiento ≥ 0.85, accesibilidad ≥ 0.95, SEO ≥ 0.95 y buenas prácticas ≥ 0.9 sobre `/`, `/productos/` y `/nosotros/`.
- [ ] **Step 3:** Agregar ambos pasos a `ci.yml`.
- [ ] **Step 4: Verificar** con `pnpm --filter @guardia/web e2e` y `pnpm exec lhci autorun`. Esperado: todo pasa.
- [ ] **Step 5: Commit**

```bash
git add apps/web lighthouserc.json .github/workflows/ci.yml
git commit -m "ci(web): add accessibility and lighthouse gates"
```

### Task 10: Lanzamiento del sitio de presentación

**Files:**
- Create: `docs/launch-checklist-showcase.md`

- [ ] **Step 1:** Listar en el archivo lo que falta antes de apuntar el dominio: dominio y SSL activos, fotos reales y contenido publicado (`draft: false`), número de WhatsApp y correo configurados, logos finales, revisión visual en celular real.
- [ ] **Step 2:** Verificación en producción: tras el despliegue, recorrer cada ruta del sitemap con `curl --fail` y revisar que ninguna devuelve 404 ni contiene `{{`.
- [ ] **Step 3: Commit**

```bash
git add docs/launch-checklist-showcase.md
git commit -m "docs: add showcase launch checklist"
```
