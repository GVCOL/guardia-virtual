# Guardia Virtual

Monorepo pnpm.

- `apps/web`: sitio web (Next.js, exportación estática)
- `apps/api`: API en PHP (aún no existe; se crea en el plan 02)
- `packages/pricing`: lógica de cotización (aún no existe; se crea en el plan 02)
- `ops`: operación e infraestructura
- `docs`: documentación

Scripts raíz (delegan con `pnpm -r`): `lint`, `format`, `typecheck`, `test`, `build`.

CI: el flujo `.github/workflows/ci.yml` corre lint, typecheck, test, build y e2e en cada pull request y en cada push a `main`.
La verificación `ci` debe configurarse como requerida en la protección de la rama `main` (Settings > Branches).
