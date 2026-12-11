# Notas de seguridad

## Advisory abierto: glob (GHSA-c6wh-w8c3-cv3g, moderado)

- Paquete: `glob` 7.2.3 (vulnerable hasta 14.0.5; corregido en 14.0.6).
- Ruta: `@lhci/cli > chrome-launcher > rimraf > glob`, una devDependency de la raíz usada solo para Lighthouse CI.
- Efecto: un patrón `ignore` absoluto se omite si la ruta `root`/`cwd` contiene llaves. No afecta al sitio: `glob` nunca entra en el bundle ni en el HTML estático exportado, solo corre en herramientas locales/CI.
- No se aplica un `override`: la corrección exige saltar de glob 7 a 14 dentro de `rimraf` 3 (cambio mayor, riesgo de romper `lhci`).
- Volver a revisar: al actualizar `@lhci/cli` o `chrome-launcher`, y con `pnpm audit` periódico.

- PHPMailer 7.4.0 fijado dentro de las 24 a 72 horas de su publicacion por avisos de seguridad en versiones anteriores; revisar despues del 2026-12-11 que no haya regresiones ni nuevos avisos

## Dependencia: Dompdf (PDF de la cotización)

- `dompdf/dompdf` 3.1.6 (exacta, ver `docs/decisions/0001-pdf-library.md`) más 4 paquetes transitivos fijados por `composer.lock`; `composer audit` sin avisos.
- Se usa con `isRemoteEnabled=false` y `chroot` en `apps/api/templates`: no descarga recursos remotos ni lee archivos fuera de esa carpeta. Toda entrada se escapa con `htmlspecialchars` antes de entrar a la plantilla.
- Al actualizar: ejecutar `composer audit` y respetar la antigüedad mínima de un día.

## Vista de administración

La vista de administración (`/api/admin/`) queda activa apenas se despliega el árbol del API y existe un administrador, con independencia de `NEXT_PUBLIC_QUOTER_ENABLED`. Es intencional: los dueños deben poder consultar las cotizaciones guardadas. No contiene datos mientras no existan cotizaciones.

## Revisión de seguridad (2026-12-06)

Alcance: sitio estático, API PHP, vista de administración, CI/CD, dependencias e historial de git. Sin pruebas contra el hosting real: todo lo que depende de LiteSpeed sigue en los checklists de lanzamiento.

**Sin hallazgos en:** consultas preparadas, validación de entrada y recálculo del precio en servidor, límite de peticiones (falla cerrado), Turnstile con TLS verificado, anti-CSRF y sesiones `__Host-` de la vista de administración, escape en plantillas, neutralización de fórmulas en el CSV, respaldos cifrados con clave pública, GitHub Actions fijadas por SHA, y ningún secreto en el historial.

**Corregido en esta revisión**
- El sitio no enviaba HSTS, y `api/admin/.htaccess` depende de él (confía en `X-Forwarded-Proto`). Ahora `public/.htaccess` envía HSTS (6 meses, sin `includeSubDomains`), `X-Frame-Options: SAMEORIGIN` y `Cross-Origin-Resource-Policy`.
- El sitio no tenía CSP. Ahora se envía solo en las páginas `.html` (las respuestas PHP llevan las suyas). Probada en un navegador contra todas las rutas y el cotizador con Turnstile: cero violaciones. Usa `'unsafe-inline'` en scripts porque Next inyecta su arranque en línea; endurecerlo con hashes requeriría un paso extra en el build.
- CI ahora ejecuta `pnpm audit --prod` y `composer audit --locked`, y hay Dependabot semanal con espera de 3 días.

**Riesgos aceptados o pendientes**
- La vista de administración no tiene segundo factor. Mitigación gratuita recomendada: proteger `api/admin/` con contraseña desde el panel del hosting ("Proteger directorios con contraseña"), además de la contraseña de la aplicación.
- El bloqueo de inicio de sesión es por IP: varios dueños detrás de la misma IP comparten el límite.
- `glob` (advisory moderado) sigue solo en herramientas de desarrollo; ver arriba.
- Si se activa la analítica, hay que agregar su dominio a `script-src` y `connect-src` de la CSP.
- Falta `security.txt` (requiere un correo de contacto de seguridad definido por los dueños).
