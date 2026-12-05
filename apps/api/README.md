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

## Base de datos y pruebas

La imagen local de PHP se define en `Containerfile` (PHP 8.3 con `pdo_mysql`); `bin/dev` la construye la primera vez y la reconstruye si el archivo cambia.

Las pruebas de base de datos (`tests/Db`) leen `TEST_DB_DSN`, `TEST_DB_USER` y `TEST_DB_PASS`. Sin ellas se reportan como OMITIDAS (no verdes en silencio). Cada prueba crea y borra su propia base `guardia_test_<aleatorio>`; se niega a usar un DSN con otro nombre de base.

```bash
apps/api/bin/test-db start        # MariaDB 11.4 desechable en 127.0.0.1:33306, clave aleatoria
eval "$(apps/api/bin/test-db env)" # exporta TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASS
apps/api/bin/dev phpunit
apps/api/bin/test-db stop
```

El usuario de pruebas necesita permiso para crear bases (en el helper es `root` del contenedor). Nunca apuntar estas variables a la base de producción. En CI, el trabajo `api` levanta un servicio `mariadb:11.4`.

## Migraciones

Archivos SQL en `migrations/`, solo hacia adelante (sin `DROP` ni `TRUNCATE`) y con una sentencia por archivo. `Guardia\Api\Db\Migrator::run` los aplica en orden de nombre, registra nombre, sha256 y fecha en `schema_migrations` solo si el archivo terminó bien, y se niega a continuar si un archivo ya aplicado cambió. No editar migraciones aplicadas: agregar una nueva.

`bin/migrate.php` solo corre por CLI y lee la conexión de `GUARDIA_CONFIG` (por defecto `~/guardia-config/config.php`, ver `config.example.php`, clave `db`).
