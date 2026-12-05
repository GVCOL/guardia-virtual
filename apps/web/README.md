# apps/web

Sitio de presentación de Guardia Virtual (Next.js, exportación estática).

## Variables de entorno

| Variable | Uso |
| --- | --- |
| `CONTENT_DIR` | Carpeta de contenido (`products/`, `services/`, `projects/`). Por defecto `apps/web/content`. |
| `IMAGES_SRC_DIR` | Carpeta de imágenes originales para `scripts/optimize-images.mjs`. Por defecto `images-src/`. |
| `IMAGES_OUT_DIR` | Carpeta de salida del optimizador. Por defecto `public/img/`. |
| `MANIFEST_PATH` | Ruta del `manifest.json` que lee `Picture`. Por defecto `public/img/manifest.json`. |
| `NEXT_PUBLIC_SITE_URL` | Origen público del sitio (por ejemplo `https://dominio`), sin ruta. Ver SEO abajo. |
| `NEXT_PUBLIC_QUOTER_ENABLED` | `true` en el build activa el cotizador en `/cotizar/` (indexable, en el sitemap). Cualquier otro valor deja la página provisional `noindex` y el cotizador y las reglas de `@guardia/pricing` fuera del bundle (alias `#quoter-entry` en `next.config.ts`). |
| `NEXT_PUBLIC_TURNSTILE_SITE_KEY` | Clave pública de Cloudflare Turnstile. Sin ella, el paso de contacto muestra "no disponible" y WhatsApp. El script de Cloudflare se carga solo al mostrar el paso de contacto. |
| `NEXT_PUBLIC_API_BASE` | Base de la API (por defecto `/api`, mismo origen). |
| `NEXT_DIST_DIR` | Carpeta de exportación de `next build`. Por defecto `out/`. |

Solo se publican los productos con `draft: false` y al menos una imagen. Los precios de relleno nunca se publican: un producto sin `priceFromCop` muestra "Cotiza". Las claves desconocidas en los JSON de contenido hacen fallar el build, con el archivo y la clave en el mensaje.

Si no hay productos publicados, la exportación genera igualmente `/productos/sin-productos/` (Next exige al menos una ruta con `output: 'export'`); esa página responde como 404 y es `noindex`.

## SEO

`NEXT_PUBLIC_SITE_URL` alimenta `metadataBase`, las URL canónicas, `og:image` (el logo `/brand/logo-ojo-rojo-con-eslogan.jpg`, 1600x1366: no es 1200x630, se reutiliza sin fabricar arte), `sitemap.xml`, `robots.txt` y el JSON-LD `LocalBusiness` de la portada. Si no está definida (build por defecto, CI y local) el sitio no inventa un host: `sitemap.xml` sale con `urlset` vacío y el build imprime una advertencia, `robots.txt` no lleva línea `Sitemap:` y se omiten canonical, `og:image` y `url`/`image` del JSON-LD. Defínala en el build de producción.

El sitemap sale de `getProducts()` (nunca de `generateStaticParams`), incluye `/cotizar/` solo con el cotizador activado (si no, es provisional y `noindex`) ni `/productos/sin-productos/`, que `robots.txt` bloquea. El JSON-LD solo incluye `telephone`/`email` si `NEXT_PUBLIC_WHATSAPP_NUMBER`/`NEXT_PUBLIC_CONTACT_EMAIL` están definidas; nunca calificaciones, horarios ni precios.

## Build con fixtures

`scripts/build-fixtures.mjs` construye el sitio con el contenido de prueba de `tests/fixtures/content` (productos publicados, uno borrador) y un `NEXT_PUBLIC_SITE_URL` ficticio (`https://example.test`) y las imágenes sintéticas de `tests/fixtures/images-src`. Usa las variables anteriores para no tocar `out/` ni `public/img/`: exporta a `out-fixtures/` y deja las imágenes optimizadas en `.fixtures-img/` (ambas ignoradas por git).

```sh
node scripts/build-fixtures.mjs
```

## Build con contacto configurado

`scripts/build-configured.mjs` construye el contenido real con valores FICTICIOS de `NEXT_PUBLIC_SITE_URL` (`https://example.test`), `NEXT_PUBLIC_WHATSAPP_NUMBER` (`573001234567`) y `NEXT_PUBLIC_CONTACT_EMAIL` (`contacto@example.com`), solo para probar el caso "con WhatsApp y correo". Exporta a `out-configured/` y deja las imágenes en `.configured-img/` (ambas ignoradas por git). Los valores no están en ningún `.env` ni en el código.

```sh
node scripts/build-configured.mjs
```

## Build con cotizador

`scripts/build-quoter.mjs` construye con `NEXT_PUBLIC_QUOTER_ENABLED=true`, la clave de PRUEBA de Turnstile de Cloudflare (`1x00000000000000000000AA`) y valores ficticios de sitio y WhatsApp, a `out-quoter/` (`.quoter-img/`, ignorados por git). Las pruebas interceptan el script de Turnstile y `/api/quote`: nunca hay red real.

## Política de datos

`/politica-de-datos/` existe solo con `NEXT_PUBLIC_QUOTER_ENABLED=true` (con el cotizador apagado ni la ruta, ni el enlace del pie, ni la entrada del sitemap existen: el archivo `page.policy.tsx` solo es página si `next.config.ts` habilita la extensión `policy.tsx`). `scripts/build-policy.mjs` (corre en `build`, `dev` y `typecheck`) lee `POLICY_SOURCE` (por defecto `docs/legal/politica-tratamiento-datos.md`), normaliza CRLF a LF, calcula el sha256 y la versión `YYYY-MM-DD-<8 hex>` (fecha de `POLICY_EFFECTIVE_DATE` o del último commit del archivo; en clones superficiales es obligatoria la variable) y genera `src/generated/` (ignorado por git; cada build usa su `POLICY_GENERATED_DIR`). Con el cotizador activo el script falla si el texto contiene `BORRADOR`, `{{`, `[VALIDAR CON ABOGADO` o `Estado: BORRADOR`, indicando marcador y línea.

- `pnpm --filter @guardia/web check:policy`: solo valida (estricto siempre).
- `pnpm --filter @guardia/web policy:entry`: imprime la línea para `policy_versions` del API (ver `apps/api/README.md`).
- `build-quoter.mjs` usa el texto de PRUEBA `tests/fixtures/policy/politica-de-datos.md` con `POLICY_EFFECTIVE_DATE=2026-12-01`; ese build nunca se despliega, y el flujo de despliegue valida el texto real, no el de prueba.

## Pruebas

- `pnpm test`: pruebas unitarias (vitest).
- `pnpm e2e`: Playwright con cuatro proyectos (el cuarto, `quoter`, puerto 4176, `out-quoter/`, ejecuta `quoter.spec.ts`). `default` reconstruye siempre `out/` (`pnpm build`, nunca sirve una exportación vieja) y lo sirve (contenido real, todo en borrador) en el puerto 4173 y ejecuta todas las specs; `fixtures` reconstruye siempre `out-fixtures/`, lo sirve en el puerto 4174 y ejecuta `products`, `sections`, `seo` y `a11y`. Por último, `configured` reconstruye siempre `out-configured/` (ver arriba), lo sirve en el puerto 4175 y ejecuta `contact`, `seo` y `a11y` (el proyecto `default` también la ejecuta, sin número ni correo).

## Lighthouse CI

`lighthouserc.json` (raíz) audita `/`, `/productos/` y `/nosotros/` en móvil (3 corridas) sobre `apps/web/out` con umbrales de rendimiento >= 0.85, accesibilidad >= 0.95, SEO >= 0.95 y buenas prácticas >= 0.9. Los resultados quedan en `.lighthouseci/` (ignorado por git); no se sube nada a terceros. Localmente: `pnpm build` y luego `CHROME_PATH=$(cd apps/web && pnpm exec node -e "console.log(require('@playwright/test').chromium.executablePath())") pnpm exec lhci autorun` (requiere `pnpm exec playwright install chromium`). `lhci autorun` necesita un Chrome: sin uno instalado, `CHROME_PATH` debe apuntar al Chromium de Playwright, cuya ruta imprime `pnpm --filter @guardia/web exec node -e "console.log(require('@playwright/test').chromium.executablePath())"`.
