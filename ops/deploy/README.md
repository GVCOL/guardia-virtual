# Despliegue del sitio web

El flujo `.github/workflows/deploy-web.yml` publica `apps/web/out/` por FTPS (TLS explícito) al hosting compartido. Corre en cada push a `main` que toque `apps/web/**`, `packages/**`, `pnpm-lock.yaml` o el propio flujo, y también a mano (`workflow_dispatch`). Primero corre `build` (lint, typecheck, tests, build); `deploy` solo corre si `build` pasó.

## Secretos y variables en GitHub

En el repositorio: Settings > Environments > `production`.

Secretos (Environment secrets):

- `DEPLOY_HOST`: `host43.latinoamericahosting.com` (FTPS explícito, puerto 21).
- `DEPLOY_USER`: usuario de la cuenta FTP dedicada.
- `DEPLOY_PASSWORD`: contraseña de esa cuenta.

Variables (Environment variables):

- `DEPLOY_WEB_DIR`: carpeta destino en el servidor, debe terminar en `/` (por ejemplo `public_html/`).
- `SITE_URL`: URL pública del sitio, por ejemplo `https://dominio.example` (la usa la prueba de humo).

## Seguridad

- Crear en cPanel una cuenta FTP dedicada, restringida al directorio del sitio. Nunca usar la cuenta principal de cPanel.
- Usar una contraseña fuerte y guardarla solo en los secretos de GitHub. Nunca en el repositorio.
- El flujo no usa limpieza total: solo sincroniza dentro de `DEPLOY_WEB_DIR` y no borra nada fuera.

## Proteger `main` y el entorno `production`

- Settings > Branches: regla para `main` con PR obligatorio y el chequeo `ci` requerido.
- Settings > Environments > `production`: activar revisores requeridos (opcional) y limitar a la rama `main`.
- Los secretos viven en el entorno, así que PRs y forks no tienen acceso.

## Despliegue manual de emergencia

1. `pnpm install --frozen-lockfile && pnpm build`.
2. Con un cliente FTPS (FileZilla, lftp) conectarse a `host43.latinoamericahosting.com`, puerto 21, cifrado explícito.
3. Subir el contenido de `apps/web/out/` a `DEPLOY_WEB_DIR`.

## Volver atrás

Actions > Deploy web > Run workflow, e indicar en `ref` un commit, etiqueta o rama anterior. Se reconstruye y se publica esa versión.

## Verificación en vivo (primer despliegue)

- [ ] El sitio se ve en el dominio.
- [ ] LiteSpeed acepta el `.htaccess` (sin error 500).
- [ ] HTTP redirige a HTTPS.
- [ ] Cabeceras de seguridad presentes (`curl -I https://dominio/`).
- [ ] Una ruta inexistente muestra la página 404 personalizada, con estado 404.
- [ ] Los archivos de `/_next/static/` traen cabeceras de caché.
- [ ] Con una variable ausente, el flujo falla con el mensaje esperado sin subir archivos.
