<?php

declare(strict_types=1);

// GET /api/prices: current unit prices (nothing else). Same layout rules as quote.php.
define('GUARDIA_APP_ROOT', is_file(__DIR__ . '/app-root.php') ? require __DIR__ . '/app-root.php' : __DIR__ . '/..');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('UTC');

use Guardia\Api\Config;
use Guardia\Api\ConfigException;
use Guardia\Api\Http\PricesController;
use Guardia\Api\Pricing\PriceBook;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Pricing\Rules;

/** @param array<string, string> $headers */
function guardia_respond(int $status, array $body, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    foreach ($headers + ['Cache-Control' => 'no-store'] as $name => $value) {
        header($name . ': ' . $value);
    }
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function guardia_fail(string $code): never
{
    error_log('guardia: ' . $code);
    guardia_respond(500, ['ok' => false, 'error' => 'server_error']);
}

set_exception_handler(static function (Throwable $e): void {
    error_log('guardia: unhandled ' . get_class($e));
    guardia_respond(500, ['ok' => false, 'error' => 'server_error']);
});

$autoload = GUARDIA_APP_ROOT . '/vendor/autoload.php';
if (!is_file($autoload)) {
    guardia_fail('autoload_missing');
}
require $autoload;

$home = getenv('HOME') ?: (function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : '');
$configPath = getenv('GUARDIA_CONFIG') ?: rtrim((string) $home, '/') . '/guardia-config/config.php';
try {
    $config = Config::load($configPath);
    $rules = Rules::load(GUARDIA_APP_ROOT . '/rules/cameras.json');
    $pdo = new PDO($config->db['dsn'], $config->db['user'], $config->db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (ConfigException $e) {
    guardia_fail($e->getMessage());
} catch (Throwable $e) {
    guardia_fail('bootstrap_failed ' . preg_replace('/[^A-Za-z0-9_\\\\]/', '', get_class($e)));
}

$controller = new PricesController(
    new PriceBook(new PriceRepository($pdo), $rules['pricing']['priceValidDays']),
    static fn (): DateTimeImmutable => new DateTimeImmutable('now', new DateTimeZone('UTC')),
);
$result = $controller->handle((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
guardia_respond($result['status'], $result['body'], $result['headers']);
