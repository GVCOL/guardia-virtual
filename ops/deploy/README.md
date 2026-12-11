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

## Variables de build (repositorio)

El job `build` no usa el entorno `production` (no tiene secretos), así que estas variables van como variables de REPOSITORIO: Settings > Secrets and variables > Actions > Variables > Repository variables (NO en el entorno). No son secretas.

- `NEXT_PUBLIC_SITE_URL`: origen público, por ejemplo `https://dominio.example`. Obligatoria: sin ella el sitemap saldría vacío y el build de despliegue falla.
- `NEXT_PUBLIC_WHATSAPP_NUMBER`: número de WhatsApp (solo dígitos con prefijo de país).
- `NEXT_PUBLIC_CONTACT_EMAIL`: correo de contacto.
- `NEXT_PUBLIC_QUOTER_ENABLED` (opcional): con `true` el build activa el cotizador y el flujo exige `check:pricing-ready` (falla si las reglas son de relleno); con otro valor o vacía, el cotizador queda apagado y el chequeo se omite.
- `NEXT_PUBLIC_HITS_ENABLED` (opcional): con `true`, y solo con el cotizador activo, el sitio envía el contador de visitas propio (sin cookies) que alimenta `?a=stats` del panel. Debe coincidir con la sección 14 de la política de datos; sin esta variable no se cuentan visitas.
- `POLICY_EFFECTIVE_DATE` (obligatoria si el cotizador está activo): fecha de vigencia de la política de datos, `YYYY-MM-DD`. El clon del flujo es superficial y no da una fecha de git confiable. Con el cotizador activo el flujo ejecuta `pnpm --filter @guardia/web check:policy` (junto a `check:pricing-ready`) y falla si `docs/legal/politica-tratamiento-datos.md` aún tiene `BORRADOR`, `{{` o `[VALIDAR CON ABOGADO`. La versión publicada es `YYYY-MM-DD-<8 primeros hex del sha256>`.

**Regla de versiones de política:** antes de desplegar una versión nueva de la política, agregue su entrada a `policy_versions` en la configuración del API (`pnpm --filter @guardia/web policy:entry` imprime la línea exacta) y solo después despliegue el sitio. Si no, el API rechaza el consentimiento con 422 (`policyVersion`).

`NEXT_PUBLIC_SITE_URL` (repositorio) y `SITE_URL` (entorno `production`) deben tener EXACTAMENTE el mismo valor, y ser un origen sin ruta (`https://dominio`). `verify-site.sh` falla si el origen del sitemap difiere del de `SITE_URL`; `ALLOW_HTTP=1` y `ALLOW_ORIGIN_MISMATCH=1` son solo para pruebas locales y el flujo no los define.

Solo el paso `pnpm build` las recibe (no `pnpm test` ni `ci.yml`). Orden: 1) crear las tres variables de repositorio; 2) cargar secretos y variables del entorno `production`; 3) hacer push a `main` o correr el flujo a mano. Tras la prueba de humo, `ops/deploy/verify-site.sh` recorre el sitemap publicado; hoy es no bloqueante por el marcador `{{pendiente}}` de `/nosotros/` (ver `docs/launch-checklist-showcase.md`).

## Seguridad

- Crear en cPanel una cuenta FTP dedicada, restringida al directorio del sitio. Nunca usar la cuenta principal de cPanel.
- Usar una contraseña fuerte y guardarla solo en los secretos de GitHub. Nunca en el repositorio.
- El flujo no usa limpieza total: solo sincroniza dentro de `DEPLOY_WEB_DIR`; no toca nada fuera de esa carpeta.

## Proteger `main` y el entorno `production`

- Settings > Branches: regla para `main` con PR obligatorio y el chequeo `ci` requerido.
- Settings > Environments > `production`: activar revisores requeridos (opcional) y limitar a la rama `main`.
- Los secretos viven en el entorno, así que PRs y forks no tienen acceso.

## Archivo de estado

FTP-Deploy-Action crea `.ftp-deploy-sync-state.json` dentro de `DEPLOY_WEB_DIR` y lo usa para saber qué subió antes.

- La primera ejecución no tiene estado: sube todo y sobrescribe archivos con el mismo nombre, incluso un `.htaccess` puesto a mano.
- Después solo borra archivos que subió antes y ya no existen en local. Lo subido a mano nunca se borra.
- Un despliegue manual de emergencia desincroniza el estado. Para recuperarse, borrar `.ftp-deploy-sync-state.json` del servidor: la siguiente ejecución vuelve a subir todo.
- El `.htaccess` del sitio deniega el acceso público a ese archivo.

## Despliegue manual de emergencia

1. `pnpm install --frozen-lockfile && pnpm build`.
2. Con un cliente FTPS (FileZilla, lftp) conectarse a `host43.latinoamericahosting.com`, puerto 21, cifrado explícito.
3. Subir el contenido de `apps/web/out/` a `DEPLOY_WEB_DIR`.

## Volver atrás

Actions > Deploy web > Run workflow, e indicar en `ref` un commit, etiqueta o rama anterior. Se reconstruye esa referencia y se publica con los scripts de despliegue ACTUALES (los del commit del flujo), no los de la referencia antigua.

## Verificación en vivo (primer despliegue)

- [ ] Sin bucle de redirecciones en `http://` ni en `https://` (`curl -IL` termina en 200; si hay proxy, debe enviar `X-Forwarded-Proto` o `X-Forwarded-SSL`).
- [ ] El sitio se ve en el dominio.
- [ ] LiteSpeed acepta el `.htaccess` (sin error 500).
- [ ] HTTP redirige a HTTPS.
- [ ] Cabeceras de seguridad presentes (`curl -I https://dominio/`).
- [ ] Una ruta inexistente muestra la página 404 personalizada, con estado 404.
- [ ] Los archivos de `/_next/static/` traen cabeceras de caché.
- [ ] Con una variable ausente, el flujo falla con el mensaje esperado sin subir archivos.

## Acciones de GitHub fijadas por SHA

Las acciones de `.github/workflows/` se fijan por SHA de commit completo con el tag en un comentario `# vX.Y.Z`. Para actualizar, use Dependabot o resuelva el SHA a mano con `git ls-remote https://github.com/<owner>/<repo>.git "refs/tags/<tag>" "refs/tags/<tag>^{}"` (en tags anotados, el SHA de `^{}`).

## Migraciones de base de datos (sin SSH)

El hosting no tiene SSH utilizable (ver `docs/hosting-capabilities.md`). Opciones:

1. Cron de una sola vez (preferida):
   1. Desplegar el API (ver arriba) y crear `~/guardia-config/config.php` (fuera de `public_html`) a partir de `apps/api/config.example.php`.
   2. En cPanel > Cron jobs, crear una tarea que corra en el próximo minuto: `/usr/local/bin/ea-php83 /home/CUENTA/guardia-app/bin/migrate.php > /home/CUENTA/migrate.log 2>&1`.
   3. Revisar `migrate.log` (debe decir `Migrations applied: N`) y ELIMINAR la tarea de cron.
   - El script se niega a correr fuera de CLI, así que no es accesible por web.
2. phpMyAdmin (alternativa), solo en una base vacía:
   1. Generar el SQL completo: `apps/api/bin/dev php bin/dump-sql.php > migrations-all.sql`. Incluye las migraciones en orden y al final crea `schema_migrations` y registra cada archivo con su sha256.
   2. Importar `migrations-all.sql` en phpMyAdmin.
   3. Como queda registrado, una ejecución posterior de `bin/migrate.php` aplica 0 migraciones y no falla con "table already exists". Las migraciones futuras se aplican con el cron.

# Despliegue del API

El flujo `.github/workflows/deploy-api.yml` publica el API PHP (`apps/api`) por FTPS. Corre en cada push a `main` que toque `apps/api/**`, `packages/pricing/**`, `ops/deploy/**` o el propio flujo, y a mano (`workflow_dispatch`, con `ref` opcional). Jobs: `test` (PHPUnit con `--fail-on-skipped` contra MariaDB, pruebas de `backup.sh` y de `assemble-api.sh`), `build` (`composer install --no-dev --optimize-autoloader`, ensamblado y guardias, un solo artefacto `api-deploy`) y `deploy` (entorno `production`). Un grupo de concurrencia (`deploy-api`) evita despliegues simultáneos y nunca cancela uno en curso.

## Disposición en el servidor

Las rutas FTP son relativas a la carpeta de inicio de la cuenta FTP, que debe poder llegar a las dos carpetas (la raíz web y la carpeta privada de la aplicación). La cuenta FTP actual está restringida a la carpeta del sitio (ver "Seguridad"), así que probablemente haga falta una cuenta FTP NUEVA con raíz en el inicio de cPanel. `DEPLOY_USER` y `DEPLOY_PASSWORD` son los mismos para el despliegue del sitio y del API. Cambiar de cuenta cambia el inicio FTP: hay que rebasar `DEPLOY_WEB_DIR` (por ejemplo `public_html/`), el estado de sincronización del sitio parecerá nuevo y el primer despliegue del sitio volverá a subir todo; en ese caso la prueba del centinela (abajo) es OBLIGATORIA.

```
/home/CUENTA/                       <- inicio de la cuenta FTP
  public_html/                      <- DEPLOY_WEB_DIR (sitio web)
    api/                            <- DEPLOY_API_PUBLIC_DIR
      .htaccess
      quote.php
      app-root.php                  <- generado: return __DIR__ . '/../../guardia-app';
  guardia-app/                      <- DEPLOY_API_APP_DIR (FUERA de la raíz web)
    src/  vendor/  templates/  migrations/  bin/  rules/  data/
  guardia-config/config.php         <- se crea a mano, nunca se despliega
  guardia-status/  guardia-backups/ <- los crean los scripts de cron
```

`quote.php` usa `GUARDIA_APP_ROOT`: sin `app-root.php` (desarrollo y pruebas) vale `__DIR__ . '/..'`; en producción `ops/deploy/assemble-api.sh` genera `app-root.php` con la ruta relativa de `DEPLOY_API_APP_RELATIVE_PATH`. Nunca se edita el código a mano.

## Variables

Todas son variables (no secretos). Los secretos son los mismos `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PASSWORD` del entorno `production`.

- `DEPLOY_API_PUBLIC_DIR`: por ejemplo `public_html/api/`. Termina en `/`, dentro de `DEPLOY_WEB_DIR` y distinta de ella.
- `DEPLOY_API_APP_DIR`: por ejemplo `guardia-app/`. Termina en `/`; no puede ser, estar dentro de, ni contener a `DEPLOY_WEB_DIR`.
- `DEPLOY_API_APP_RELATIVE_PATH`: por ejemplo `../../guardia-app`. Ruta de la aplicación relativa a `DEPLOY_API_PUBLIC_DIR`, sin `/` final, solo `../` al inicio y luego nombres (letras, dígitos, `_`, `.`, `-`; sin espacios ni metacaracteres). Debe ser VARIABLE DE REPOSITORIO (la lee el job `build`, que no ve el entorno); el job `deploy` verifica que el artefacto se construyó con el mismo valor.
- `DEPLOY_WEB_DIR` y `SITE_URL`: las mismas del sitio.

`ops/deploy/check-api-deploy-env.sh` rechaza: variables vacías, rutas sin `/` final, absolutas, con `..`, espacios o `//`, carpetas iguales, la app dentro de (o igual a, o contenedora de) la raíz web, la carpeta pública fuera de la raíz web y una ruta relativa que no resuelva exactamente a `DEPLOY_API_APP_DIR`.

## `config.php`

Nunca está en el repositorio ni se despliega: el ensamblado falla si encuentra `config.php` o `config.example.php`, y el paso FTP los excluye. Crearlo una sola vez en cPanel > File Manager: crear `guardia-config/` en el inicio (permisos 700), subir o pegar el contenido de `apps/api/config.example.php` completado como `config.php` (permisos 600). Sin `GUARDIA_CONFIG`, el API lo busca en `~/guardia-config/config.php`.

## Archivo de estado y por qué los dos despliegues no se borran entre sí

FTP-Deploy-Action guarda `.ftp-deploy-sync-state.json` dentro de cada `server-dir` y solo borra archivos que ELLA subió antes (los listados en ese archivo) y que ya no existen en local; con `dangerous-clean-slate: false` no borra nada más. El sitio (`public_html/`) y el API (`public_html/api/` y `guardia-app/`) usan carpetas y archivos de estado distintos y conjuntos de archivos disjuntos: el sitio nunca sube nada bajo `api/`, así que nunca lo borra. Además `config.php`, `config.example.php` y el archivo de estado están en `exclude`. Comprobado en el README de la acción fijada (v4.3.5) para `state-name`, `exclude` y `dangerous-clean-slate`; la lógica de borrado se deduce de la descripción del archivo de estado, no se probó contra el servidor. Si la primera ejecución no tiene estado, sube todo y sobrescribe archivos con el mismo nombre (nunca toca `config.php`, que no está en el árbol local).

## Primer despliegue: orden

1. Crear las variables y el `config.php` (secciones anteriores) y avanzar en `docs/launch-checklist-quoter.md`.
2. Ejecutar Actions > Deploy API y VIGILAR esta primera ejecución real (el `composer install --no-dev` y el ensamblado solo se probaron con un árbol falso). ANTES de migrar, descargar el artefacto `api-deploy` (Actions > la ejecución > Artifacts) e inspeccionarlo: sin `tests/` ni `phpunit`, sin `config*.php`, `public/app-root.php` con el valor de `DEPLOY_API_APP_RELATIVE_PATH` (`return __DIR__ . '/../../guardia-app';`) y `app/vendor` sin paquetes de desarrollo (solo `phpmailer`, `dompdf` con sus 4 dependencias y `composer`). `bin/migrate.php` viaja en el árbol de la aplicación, así que el API debe subirse antes de poder migrar; mientras el sitio no tenga el cotizador encendido, nadie llama a `/api/quote`.
3. Migrar con el cron de una sola vez (ver "Migraciones de base de datos (sin SSH)") y comprobar las tablas.
4. Verificar: `curl -i https://dominio/api/quote` devuelve 405 y `https://dominio/api/app-root.php` y `https://dominio/api/config.php` no son accesibles (403/404). `guardia-app/` no debe existir dentro de la raíz web.
5. Prueba del centinela (que el despliegue del sitio no borra el API): antes del primer despliegue del sitio con el API ya en su sitio, crear a mano en File Manager `<raíz web>/api/sentinel.txt`. Después del despliegue del sitio, confirmar que siguen existiendo `api/sentinel.txt`, `api/quote.php` y `api/.ftp-deploy-sync-state.json` (el nombre que la acción escribe por defecto en cada `server-dir`; este flujo no define `state-name`), que `curl -i -X GET https://dominio/api/quote` sigue devolviendo 405, y que el `.ftp-deploy-sync-state.json` de la raíz web (el del sitio) no lista ninguna ruta `api/`. Luego borrar el centinela. Repetir esta prueba tras cualquier cambio de cuenta FTP o de `DEPLOY_WEB_DIR`.
6. Con la entrada de la política ya agregada a `policy_versions` en `config.php`, desplegar el sitio con `NEXT_PUBLIC_QUOTER_ENABLED=true` (ver "Regla de versiones de política"). El paso 5 se hace alrededor de este despliegue.

## Migraciones nuevas

El despliegue NO aplica migraciones (no hay SSH). Si un commit agrega un archivo en `apps/api/migrations/`: desplegar el API y aplicar el archivo con el cron de una sola vez ANTES de la primera cotización posterior, y luego eliminar la tarea. Mientras tanto, una cotización puede fallar con 500 si el código ya espera la tabla o columna nueva.

## Volver atrás

Actions > Deploy API > Run workflow con `ref` de un commit anterior, que debe ser el commit `6b5cb5c` o posterior (soporte de `app-root.php`; uno anterior dejaría `GUARDIA_APP_ROOT` mal apuntado). Las migraciones solo van hacia adelante: volver atrás NUNCA revierte el esquema, así que una migración nueva debe ser compatible con el código anterior (solo agregar). Para apagar el cotizador sin tocar el API, ver `docs/launch-checklist-quoter.md`.

Ver también `apps/api/README.md`, `ops/backup/README.md` y `docs/launch-checklist-quoter.md`.
