# apps/web

Sitio de presentación de Guardia Virtual (Next.js, exportación estática).

## Variables de entorno

| Variable | Uso |
| --- | --- |
| `CONTENT_DIR` | Carpeta de contenido (`products/`, `services/`, `projects/`). Por defecto `apps/web/content`. |
| `IMAGES_SRC_DIR` | Carpeta de imágenes originales para `scripts/optimize-images.mjs`. Por defecto `images-src/`. |
| `IMAGES_OUT_DIR` | Carpeta de salida del optimizador. Por defecto `public/img/`. |
| `MANIFEST_PATH` | Ruta del `manifest.json` que lee `Picture`. Por defecto `public/img/manifest.json`. |
| `NEXT_DIST_DIR` | Carpeta de exportación de `next build`. Por defecto `out/`. |

Solo se publican los productos con `draft: false` y al menos una imagen. Los precios de relleno nunca se publican: un producto sin `priceFromCop` muestra "Cotiza". Las claves desconocidas en los JSON de contenido hacen fallar el build, con el archivo y la clave en el mensaje.

Si no hay productos publicados, la exportación genera igualmente `/productos/sin-productos/` (Next exige al menos una ruta con `output: 'export'`); esa página responde como 404 y es `noindex`.

## Build con fixtures

`scripts/build-fixtures.mjs` construye el sitio con el contenido de prueba de `tests/fixtures/content` (productos publicados, uno borrador) y las imágenes sintéticas de `tests/fixtures/images-src`. Usa las variables anteriores para no tocar `out/` ni `public/img/`: exporta a `out-fixtures/` y deja las imágenes optimizadas en `.fixtures-img/` (ambas ignoradas por git).

```sh
node scripts/build-fixtures.mjs
```

## Build con contacto configurado

`scripts/build-configured.mjs` construye el contenido real con valores FICTICIOS de `NEXT_PUBLIC_WHATSAPP_NUMBER` (`573001234567`) y `NEXT_PUBLIC_CONTACT_EMAIL` (`contacto@example.com`), solo para probar el caso "con WhatsApp y correo". Exporta a `out-configured/` y deja las imágenes en `.configured-img/` (ambas ignoradas por git). Los valores no están en ningún `.env` ni en el código.

```sh
node scripts/build-configured.mjs
```

## Pruebas

- `pnpm test`: pruebas unitarias (vitest).
- `pnpm e2e`: Playwright con tres proyectos. `default` sirve `out/` (contenido real, todo en borrador) en el puerto 4173 y ejecuta todas las specs; `fixtures` reconstruye siempre `out-fixtures/`, lo sirve en el puerto 4174 y ejecuta solo `e2e/products.spec.ts`. Por último, `configured` reconstruye siempre `out-configured/` (ver arriba), lo sirve en el puerto 4175 y ejecuta solo `e2e/contact.spec.ts` (el proyecto `default` también la ejecuta, sin número ni correo).
