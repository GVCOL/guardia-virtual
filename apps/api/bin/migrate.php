<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Db/Migrator.php';

use Guardia\Api\Db\Migrator;

/** Returns true only when running under the CLI SAPI (never web-reachable). */
function guardia_is_cli(string $sapi): bool
{
    return $sapi === 'cli';
}

if (!guardia_is_cli(PHP_SAPI)) {
    http_response_code(404);
    exit(1);
}

$configPath = getenv('GUARDIA_CONFIG') ?: (rtrim((string) getenv('HOME'), '/') . '/guardia-config/config.php');
if (!is_file($configPath)) {
    fwrite(STDERR, "Config not found: $configPath\n");
    exit(1);
}
$config = require $configPath;
$db = $config['db'] ?? null;
if (!is_array($db) || !isset($db['dsn'], $db['user'], $db['pass'])) {
    fwrite(STDERR, "Config must define db => [dsn, user, pass]\n");
    exit(1);
}

try {
    $pdo = new PDO($db['dsn'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $applied = Migrator::run($pdo, __DIR__ . '/../migrations');
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration error: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Migrations applied: $applied\n";
