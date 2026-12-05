# API de Guardia Virtual

API en PHP 8.3. Por ahora contiene el estimador de cámaras (`src/Pricing`), que replica exactamente el cálculo de `packages/pricing` (matemática entera).

## Desarrollo sin PHP instalado

No hace falta instalar PHP ni Composer: `bin/dev` los ejecuta en contenedores podman sin privilegios.

```bash
apps/api/bin/dev composer install --no-interaction --prefer-dist
apps/api/bin/dev phpunit
apps/api/bin/dev php -v
```

- Subcomandos: `composer`, `php`, `phpunit`.
- Usar siempre `composer install` (nunca `update`) para respetar `composer.lock`.
- Las dependencias están fijadas a versiones exactas con al menos 7 días de publicadas.

## Reglas de precios

Las pruebas leen `packages/pricing/rules/cameras.json` y `fixtures/cameras-cases.json` por ruta relativa. En el despliegue, las reglas se copian a `apps/api/rules/`.
