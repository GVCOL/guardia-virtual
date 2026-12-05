# Guardia Virtual

Reglas del proyecto para cualquier agente o colaborador.

## Convención de commits

- Conventional Commits, en inglés, aplicados por commitlint y husky (hook `commit-msg`).
- Tipos permitidos: `feat`, `fix`, `refactor`, `docs`, `chore`, `test`, `style`, `perf`, `build`, `ci`.
- Descripción corta, en imperativo, sin punto final y sin iniciar con mayúscula (se admiten siglas dentro del texto, como `add FTPS deploy`). Encabezado de máximo 72 caracteres.
- Alcances recomendados: `web`, `api`, `pricing`, `ops`, `docs` (el alcance es opcional).
- Ejemplo: `feat(quote): add camera zone selector`
- Nunca saltar el hook con `--no-verify`.

## Idioma y estilo

- Sin emojis en código, documentos ni commits.
- El texto visible del sitio va en español; el código, los identificadores y los commits van en inglés.
- Los documentos del proyecto (como este) van en español.

## Reglas de negocio

- La cobertura es solo Antioquia.
- La instalación está incluida siempre en toda cotización.
- Los precios de relleno (placeholder) nunca se publican.
- El cotizador está controlado por la variable `NEXT_PUBLIC_QUOTER_ENABLED`.

## Documentación

- Diseño en `docs/design` y planes en `docs/plans`.

## Herramientas

- Gestor de paquetes: pnpm (monorepo con workspaces).
- Lint y formato: Biome (`pnpm lint`, `pnpm format`).
- Node 24 (ver `.nvmrc`).
- Cadena de suministro: `pnpm-workspace.yaml` exige `minimumReleaseAge: 1440` (1 día); saltarla requiere un `minimumReleaseAgeExclude` explícito y revisado.
