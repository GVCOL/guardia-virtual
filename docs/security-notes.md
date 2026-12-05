# Notas de seguridad

## Advisory abierto: glob (GHSA-c6wh-w8c3-cv3g, moderado)

- Paquete: `glob` 7.2.3 (vulnerable hasta 14.0.5; corregido en 14.0.6).
- Ruta: `@lhci/cli > chrome-launcher > rimraf > glob`, una devDependency de la raíz usada solo para Lighthouse CI.
- Efecto: un patrón `ignore` absoluto se omite si la ruta `root`/`cwd` contiene llaves. No afecta al sitio: `glob` nunca entra en el bundle ni en el HTML estático exportado, solo corre en herramientas locales/CI.
- No se aplica un `override`: la corrección exige saltar de glob 7 a 14 dentro de `rimraf` 3 (cambio mayor, riesgo de romper `lhci`).
- Volver a revisar: al actualizar `@lhci/cli` o `chrome-launcher`, y con `pnpm audit` periódico.

- PHPMailer 7.4.0 fijado dentro de las 24 a 72 horas de su publicacion por avisos de seguridad en versiones anteriores; revisar despues del 2026-12-11 que no haya regresiones ni nuevos avisos
