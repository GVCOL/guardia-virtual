# Lista de lanzamiento del cotizador

Responsables: **dueños** (negocio, precios, correo) y **desarrollador** (técnico). Cada punto indica quién lo hace y cómo se comprueba. Esta lista se ejecuta en producción, con el hosting y el dominio reales; ningún punto está hecho todavía. Complementa `docs/launch-checklist-showcase.md`, `ops/deploy/README.md` y `ops/backup/README.md`.

## 1. Precios y política

- [ ] Precios reales cargados en `packages/pricing/rules/cameras.json` con `meta.placeholder: false`. Aprueban los dueños (por escrito); carga el desarrollador. Verificar: `pnpm --filter @guardia/pricing check:pricing-ready` en verde.
- [ ] Revisión del texto "Precios más bajos" y de los precios mostrados por los dueños: confirmar o reemplazar la afirmación comparativa. Dueños. Verificar: acta o mensaje de aprobación.
- [ ] Política de tratamiento de datos revisada por el abogado y publicada: sin marcadores `BORRADOR`, `{{` ni `[VALIDAR CON ABOGADO`. Abogado + dueños. Verificar: `pnpm --filter @guardia/web check:policy` en verde.
- [ ] Entrada de la política agregada a `policy_versions` en `config.php` ANTES de desplegar el sitio. Desarrollador. Verificar: `POLICY_EFFECTIVE_DATE=AAAA-MM-DD pnpm --filter @guardia/web policy:entry` imprime la línea y esa línea está en `config.php`; si falta, el API responde 422 (`policyVersion`).
- [ ] Variable de repositorio `POLICY_EFFECTIVE_DATE` (`AAAA-MM-DD`) igual a la vigencia de la política. Desarrollador. Verificar: el paso "Check data policy is ready" del flujo del sitio pasa.
- [ ] La política nombra a Cloudflare como encargado del tratamiento (Turnstile recibe la IP del visitante y un desafío del navegador) y menciona la transmisión internacional de datos. Dueños + abogado. Verificar: leer el texto publicado en `/politica-de-datos/` y encontrar a Cloudflare y la transferencia internacional.
- [ ] Datos de municipios contrastados con DANE (hoy salen de Wikipedia, `packages/pricing/data/antioquia-municipios.json`). Desarrollador. Verificar: lista comparada con la divipola de DANE, diferencias corregidas.

## 2. Hosting y `config.php`

- [ ] PHP 8.3 fijado en PHP Selector (no "native") con las extensiones activadas: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `sodium`, `ctype`, `filter`, `hash`. Desarrollador. Verificar: cPanel > PHP Selector muestra 8.3 con esas casillas marcadas; `/usr/local/bin/ea-php83 -m` (por cron de una vez) las lista.
- [ ] `max_execution_time` >= 60 s (un envío con dos correos suele tardar unos 30 s en el peor caso, solo como estimación: DNS, TLS, AUTH y un servidor detenido a mitad de DATA no tienen tope). Desarrollador. Verificar: PHP Selector > Opciones.
- [ ] `config.php` creado FUERA de la carpeta pública (`~/guardia-config/config.php`), directorio 700 y archivo 0600, con todas las claves de `apps/api/config.example.php`. Desarrollador. Verificar: `ls -l` en File Manager y revisar cada clave:
  - `db` (`dsn`, `user`, `pass`) de la base real.
  - `site_origin` EXACTO (esquema + host, sin barra final), igual a `NEXT_PUBLIC_SITE_URL`.
  - `allow_missing_origin` en `false`; `turnstile_dev_bypass` AUSENTE (o `false`).
  - `turnstile_secret` real.
  - `ip_hash_secret` de al menos 32 caracteres aleatorios (`openssl rand -hex 32`); no se cambia después, porque invalida los `ip_hash` previos.
  - `privacy_hash_secret` de al menos 32 caracteres aleatorios, distinto de `ip_hash_secret` (nunca reutilizar el mismo valor) (`openssl rand -hex 32`); lo usa `bin/subject-request.php`. Si se cambia, las filas viejas de `privacy_log` dejan de poder cotejarse.
  - `owners_emails` (lista de correos de los dueños).
  - `smtp` completo (`host`, `port`, `secure` `ssl` o `tls`, `user`, `pass`, `from_email`, `from_name`).
  - `company_name`, `privacy_contact_email`.
  - `policy_versions` con la entrada vigente.
  - `status_dir` y `backup` (`dir`, `public_key`, `keep`), ver sección 6.
- [ ] Una clave desconocida o inválida en `config.php` hace fallar el API (`config_unknown_key`): comprobar el log de errores tras la primera cotización de prueba. Desarrollador.

## 3. Turnstile y correo

- [ ] Claves de Cloudflare Turnstile creadas: el secreto en `config.php` (`turnstile_secret`), la clave de sitio en la variable `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, y el dominio de producción autorizado en el widget. Desarrollador. Verificar: panel de Cloudflare muestra el dominio; en el sitio el widget carga sin error.
- [ ] Buzón dedicado para el remitente (`smtp.from_email`). Dueños + desarrollador. Verificar: el buzón existe y la contraseña está solo en `config.php`.
- [ ] SPF, DKIM y DMARC válidos para el dominio del remitente. Desarrollador. Verificar: enviar un correo real a un buzón de prueba (Gmail), abrir "Mostrar original" y ver `spf=pass`, `dkim=pass`, `dmarc=pass`; o consultar `dig TXT dominio`, `dig TXT _dmarc.dominio` y el selector DKIM, y una herramienta de verificación (por ejemplo MXToolbox).
- [ ] Prueba REAL de SMTP con TLS verdadero (el SMTP nunca se probó contra un servidor real con TLS durante el desarrollo): el certificado se verifica y el envío llega. Desarrollador. Verificar: una cotización real (sección 7) llega sin errores `mail_*` en el log; probar el modo configurado (`ssl` 465 o `tls` 587).
- [ ] Buzón de los dueños recibiendo. Dueños. Verificar: el correo de aviso de la cotización de prueba llega a todos los de `owners_emails` (revisar también spam).

## 4. Base de datos y despliegue del API

- [ ] Variables `DEPLOY_API_PUBLIC_DIR`, `DEPLOY_API_APP_DIR` y `DEPLOY_API_APP_RELATIVE_PATH` creadas (la última como variable de REPOSITORIO), según `ops/deploy/README.md`. Desarrollador. Verificar: el paso "Check API deploy configuration" del flujo pasa.
- [ ] Cuenta FTP que alcanza la raíz web y la carpeta privada de la aplicación. La cuenta actual está restringida a la carpeta del sitio (según `ops/deploy/README.md`), así que probablemente haga falta una cuenta FTP NUEVA con raíz en el inicio de cPanel. `DEPLOY_USER` y `DEPLOY_PASSWORD` son compartidos por el despliegue del sitio y el del API; cambiar de cuenta cambia el inicio FTP, por lo que `DEPLOY_WEB_DIR` debe rebasarse (por ejemplo `public_html/`), el estado de sincronización del sitio parecerá nuevo y el primer despliegue del sitio volverá a subir todo: entonces la prueba del centinela de la sección 5 es OBLIGATORIA. Desarrollador. Verificar: conectar por FTPS y ver ambas carpetas.
- [ ] API desplegado con Actions > Deploy API, vigilando la primera ejecución real (el `composer install --no-dev` y el ensamblado nunca corrieron fuera de pruebas). Desarrollador. Verificar: flujo en verde y `guardia-app/` presente fuera de `public_html/`; ANTES de migrar, descargar y revisar el artefacto `api-deploy`: sin `tests/`, sin `phpunit`, sin `config*.php`, `public/app-root.php` coincide con `DEPLOY_API_APP_RELATIVE_PATH` y `app/vendor` sin paquetes de desarrollo.
- [ ] Migraciones aplicadas con un cron de un solo uso, que luego se ELIMINA. Desarrollador. Verificar: `migrate.log` dice `Migrations applied: N`; en phpMyAdmin existen `schema_migrations`, `consents`, `quotes`, `rate_limits`, `admins`, `admin_login_attempts` y `privacy_log`, y la tabla de migraciones lista 001 a 006; la tarea de cron ya no existe.
- [ ] Rutas protegidas. Desarrollador. Verificar: `curl -i https://dominio/api/quote` (GET) devuelve 405 con `Allow: POST`; `https://dominio/api/app-root.php`, `https://dominio/api/config.php` y `https://dominio/api/../src/` (y `vendor/`) devuelven 403 o 404; no existe `public_html/guardia-app/`.

## 5. Sitio con el cotizador encendido

- [ ] Variables de repositorio `NEXT_PUBLIC_QUOTER_ENABLED=true`, `NEXT_PUBLIC_TURNSTILE_SITE_KEY` y `POLICY_EFFECTIVE_DATE` creadas en GitHub. Desarrollador. Verificar: Settings > Secrets and variables > Actions.
- [ ] Sitio desplegado (`deploy-web.yml`) con los pasos `check:pricing-ready` y `check:policy` en verde. Desarrollador. Verificar: el flujo termina en verde; si falla, no se publica nada.
- [ ] Prueba del centinela: el despliegue del sitio no borra el API. Antes del primer despliegue del sitio con el API ya en su sitio, crear a mano `<raíz web>/api/sentinel.txt` en File Manager. Después del despliegue: siguen existiendo `api/sentinel.txt`, `api/quote.php` y `api/.ftp-deploy-sync-state.json`; `curl -i -X GET https://dominio/api/quote` sigue devolviendo 405; el `.ftp-deploy-sync-state.json` de la raíz web no lista rutas `api/`. Borrar el centinela. Repetir tras cualquier cambio de cuenta FTP o de `DEPLOY_WEB_DIR`. Desarrollador.
- [ ] Comprobaciones del sitio. Desarrollador. Verificar: `curl -I https://dominio/cotizar/` devuelve 200 y su HTML no contiene `noindex`; `curl -I https://dominio/politica-de-datos/` devuelve 200; `curl -s https://dominio/sitemap.xml` lista ambas; `curl -s https://dominio/robots.txt` correcto.

## 6. Respaldos y retención

- [ ] Cron de purga y de respaldo activos con las líneas exactas de `ops/backup/README.md` (solo `>/dev/null`, nunca `2>&1`). Desarrollador. Verificar: cPanel > Cron jobs muestra las dos; el correo de contacto de cPanel es uno que alguien lee.
- [ ] Señales de último éxito revisadas: `purge.status` y `backup.status` en `status_dir` con menos de 26 horas. Dueños + desarrollador. Verificar: fechas de los archivos tras la primera ejecución real.
- [ ] Clave pública de respaldo en `config.php`; clave privada FUERA del hosting, guardada por los dueños (gestor de claves y copia offline). Dueños. Verificar: la privada no existe en el servidor.
- [ ] Descarga externa del respaldo por FTPS probada (`ops/backup/README.md`). Desarrollador. Verificar: un `.sql.gvbk` descargado fuera del hosting.
- [ ] Prueba de restauración REAL con datos de producción de prueba, hecha y fechada en `ops/backup/restore.md`. Desarrollador. Verificar: entrada con fecha, conteos revisados en una base de escrutinio.

## 7. Prueba de punta a punta (en producción)

- [ ] Cotización real enviada desde el sitio. Desarrollador. Verificar: respuesta exitosa en pantalla; llegan el correo del cliente y el de los dueños; la fila existe en `quotes` y su consentimiento en `consents`; `purge_after` = fecha de la cotización + 12 meses.
- [ ] Esa cotización de prueba BORRADA, sin rastro. Desarrollador. Verificar: `SELECT` por correo/id en `quotes` y `consents` sin resultados; el correo de prueba no queda en `rate_limits` ni en el log.
- [ ] El PDF adjunto llega y abre bien: abrir el PDF recibido en el correo real de prueba (nombre `cotizacion-guardia-virtual-<id>.pdf`, logo, desglose y datos de contacto correctos) y confirmar que el correo de los dueños NO lo trae. Desarrollador. Verificar: captura o nota de la apertura.
- [ ] Prueba de límite: 6 envíos seguidos desde la misma IP devuelven 429 al sexto. Desarrollador. Verificar: `curl` o el sitio; luego limpiar las filas de prueba.
- [ ] Prueba de Turnstile real: un envío sin token válido es rechazado. Desarrollador. Verificar: respuesta de rechazo del API y registro sin datos personales.

## 8. Operación

- [ ] Cómo apagar el cotizador: poner `NEXT_PUBLIC_QUOTER_ENABLED` en `false` (o borrarla) y volver a desplegar el sitio; `/cotizar/` vuelve a la página provisional y deja de listarse. El API puede quedar desplegado (solo responde a POST con Origin del sitio). Si algo falla: apagar, revisar el log de errores del hosting (los códigos son `guardia: <código>`, sin datos personales) y, si hace falta, volver a una versión anterior (`ops/deploy/README.md`, "Volver atrás"). Desarrollador.
- [ ] Conservación de 12 meses entendida: el cron de purga borra lo vencido. Dueños. Verificar: `purge.status` reciente.
- [ ] Derechos del titular (consulta, corrección, supresión): el procedimiento está en `docs/legal/procedimiento-derechos-titular.md` y su prueba de punta a punta y la revisión del abogado están en `docs/launch-checklist-phase2.md`. Dueños + abogado.
- [ ] Herramientas administrativas de cotizaciones (vista de los dueños y `bin/subject-request.php`): verificación en `docs/launch-checklist-phase2.md`. Desarrollador.
- [ ] Revisar PHPMailer 7.4.0 después del 2026-12-11 (regresiones o avisos nuevos), ver `docs/security-notes.md`. Desarrollador.

## Estado de ejecución

Ningún punto está ejecutado todavía: requiere el hosting, el dominio, el buzón y las claves reales. Registrar la fecha y la evidencia de cada punto al marcarlo.
