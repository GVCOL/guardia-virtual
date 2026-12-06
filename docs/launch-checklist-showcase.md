# Lista de lanzamiento del sitio de presentación

Responsables: **dueños** (negocio y contenido) y **desarrollador** (técnico). Cada punto indica quién lo hace y cómo se comprueba.

## 1. Antes de apuntar el dominio

- [ ] Dominio y SSL activos. Dueños + desarrollador. Verificar: `https://dominio/` abre sin aviso y el certificado es válido.
- [ ] Cuenta FTP dedicada creada en cPanel con carpeta raíz igual a la raíz web del dominio (ver `ops/deploy/README.md`). Desarrollador. Verificar: conectar por FTPS y ver la carpeta destino.
- [ ] Secretos (`DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PASSWORD`) y variables (`DEPLOY_WEB_DIR`, `SITE_URL`) cargados en el entorno `production`. Desarrollador. Verificar: el paso "Check deploy configuration" del flujo pasa.
- [ ] Variables de REPOSITORIO de build configuradas: `NEXT_PUBLIC_SITE_URL`, `NEXT_PUBLIC_WHATSAPP_NUMBER`, `NEXT_PUBLIC_CONTACT_EMAIL` (ver `ops/deploy/README.md`). Desarrollador. Verificar: el paso "Require NEXT_PUBLIC_SITE_URL" del job `build` pasa.
- [ ] Rama `main` protegida (PR obligatorio y chequeo `ci` requerido). Desarrollador. Verificar: Settings > Branches.
- [ ] Pasar la verificación del sitio (`verify-site.sh`) de no bloqueante a bloqueante en `.github/workflows/deploy-web.yml` (quitar `continue-on-error: true`) cuando los dueños entreguen el texto real de `/nosotros/`. Desarrollador.

## 2. Contenido que falta (bloquea el lanzamiento)

- [ ] Textos reales de `/nosotros/`. Dueños entregan, desarrollador carga. Hoy la página tiene un texto provisional general y un marcador oculto `{{pendiente}}` (elemento `data-pending="nosotros"`) a propósito: la verificación de producción lo detecta. Al cargar la historia y la foto de los dueños, borrar ese elemento. Verificar: `grep -r --include='*.html' '{{' apps/web/out` sin resultados tras `pnpm build`.
- [ ] Fotos reales y productos publicados. Dueños entregan, desarrollador carga. Los productos son archivos en `apps/web/content/products/` con `draft: false` y sus imágenes; las fotos van en `apps/web/images-src/` con nombres en kebab-case, sin tildes, mayúsculas ni puntos extra (por ejemplo `casco-azul-frente.jpg`). Verificar: `/productos/` lista los productos y no aparece `/productos/sin-productos/` en el sitemap.
- [ ] Servicios y proyectos publicados (`apps/web/content/services/` y `apps/web/content/projects/`, `draft: false`). Dueños + desarrollador. Verificar: `/servicios/` y `/proyectos/` muestran contenido real.
- [ ] Número de WhatsApp y correo configurados como variables de build (`NEXT_PUBLIC_WHATSAPP_NUMBER`, `NEXT_PUBLIC_CONTACT_EMAIL`). Dueños entregan, desarrollador configura. Verificar: `/contacto/` muestra ambos canales.
- [ ] Logos finales. Dueños entregan. Hoy se usa `logo-ojo-rojo-sin-eslogan.jpg` poco nítido, y el `og:image` es un JPEG de 1600x1366 que las redes pueden recortar. Pedir una versión nítida del logo y una imagen de 1200x630. Verificar: compartir el enlace en WhatsApp y ver la vista previa.
- [ ] Revisión visual en celular real (inicio, productos, contacto, 404). Dueños. Verificar: sin textos cortados, botones usables, imágenes nítidas.
- [ ] Revisión de los textos de marketing por los dueños. Por ejemplo, "Precios más bajos" es una afirmación comparativa sin cifras: confirmarla o reemplazarla. Dueños.

## 3. Enlaces conocidos pendientes (no deben quedar rotos)

- [ ] Con el cotizador apagado (`NEXT_PUBLIC_QUOTER_ENABLED` sin definir), el sitio no genera `/politica-de-datos/`, el pie no la enlaza y el sitemap no lista `/cotizar/` ni la política; el flujo lo comprueba en el sitemap. Si se enciende el cotizador, seguir `docs/launch-checklist-quoter.md` (la política debe estar revisada por el abogado). Desarrollador. Verificar: `curl -I https://dominio/politica-de-datos/` devuelve 404 mientras esté apagado.
- [ ] Con el cotizador apagado, `/cotizar/` es una página provisional con `noindex` y fuera del sitemap. Confirmar que los enlaces a ella (encabezado, inicio, contacto, productos) no dejan al visitante en un callejón sin salida. Desarrollador + dueños.

## 4. Verificación en producción (tras el despliegue)

- [ ] (a, b, g) Recorrer el sitemap con el script del repositorio. Desarrollador. Comando:

  ```sh
  sh ops/deploy/verify-site.sh https://dominio
  ```

  El script descarga `sitemap.xml`, falla si no tiene ningún `<loc>`, si contiene `sin-productos` o `/cotizar/`, si alguna URL no devuelve 200 (`curl --fail`, hasta 5 redirecciones, solo https) o si algún cuerpo contiene `{{`. Imprime una línea `OK` por URL y un resumen; sale con 1 ante cualquier fallo. Reescribe el origen de cada `<loc>` al host indicado. El flujo de despliegue lo corre después de la prueba de humo (hoy no bloqueante, ver sección 1).
- [ ] (c) `robots.txt` tiene la línea `Sitemap:` y el `Disallow` de la ruta de relleno. Desarrollador. Verificar: `curl -s https://dominio/robots.txt` muestra `Disallow: /productos/sin-productos/` y `Sitemap: https://dominio/sitemap.xml`.
- [ ] (d) Lista de verificación de `.htaccess` de `ops/deploy/README.md` ("Verificación en vivo (primer despliegue)"), incluido el bucle de redirecciones. Desarrollador. No se duplica aquí.
- [ ] (e) Revisar en móvil con datos móviles: el tiempo de carga es razonable. Dueños.
- [ ] (f) Lighthouse: `pnpm exec lhci` apuntando a la URL pública no está configurado. Verificación manual opcional con PageSpeed Insights de Google sobre el dominio real. Desarrollador.

## Respaldos y retención del cotizador

- [ ] Cron de `purge.php` y `backup-dump.php` creados en cPanel y clave pública cargada en la config (ver `ops/backup/README.md`). Desarrollador.
- [ ] Heartbeat: `purge.status` y `backup.status` (o el `backup.status` de `backup.sh`, en `BACKUP_STATUS_FILE`) en `status_dir` tienen menos de 26 horas; revisar cada semana. Dueños.
- [ ] Simulacro de restauración con un respaldo real descargado fuera del hosting, registrado con fecha en `ops/backup/restore.md`. Desarrollador.
- [ ] Clave privada guardada en un gestor de claves y una copia offline. Dueños.

- [ ] Analítica sin cookies (opcional). Desarrollador + dueños. Definir `NEXT_PUBLIC_ANALYTICS_DOMAIN` (y `NEXT_PUBLIC_ANALYTICS_SRC` si es autoalojada) antes del build. Sin esa variable no se carga ningún script. Eventos: `cotizador_paso_2` a `cotizador_paso_4` y `cotizacion_enviada`, sin datos personales. Antes de activarla, confirmar con el abogado si la política de datos debe mencionarla (Plausible Cloud procesa en la Unión Europea). Verificar: `grep -c plausible apps/web/out/index.html` devuelve 1.
