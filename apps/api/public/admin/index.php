<?php

declare(strict_types=1);

// Owners view front controller (deployed at <web root>/api/admin/index.php). Thin: logic lives in
// src/Admin. app-root.php is generated one level up (<web root>/api/app-root.php) in production;
// it resolves the app path from its own __DIR__, so requiring it from here is correct.
define('GUARDIA_APP_ROOT', is_file(__DIR__ . '/../app-root.php') ? require __DIR__ . '/../app-root.php' : __DIR__ . '/../..');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('UTC');

use Guardia\Api\Admin\AdminApp;
use Guardia\Api\Admin\Auth;
use Guardia\Api\Admin\PhpSessionStore;
use Guardia\Api\Admin\QuoteListQuery;
use Guardia\Api\Admin\SecurityHeaders;
use Guardia\Api\Admin\View;
use Guardia\Api\Config;
use Guardia\Api\Log\Logger;

function guardia_admin_fail(string $code): never
{
    error_log('guardia: admin ' . $code);
    if (!class_exists(SecurityHeaders::class)) {
        // Autoloader unavailable: load the dependency-free header helper directly when present.
        foreach (['Response', 'SecurityHeaders'] as $f) {
            if (is_file(GUARDIA_APP_ROOT . '/src/Admin/' . $f . '.php')) {
                require_once GUARDIA_APP_ROOT . '/src/Admin/' . $f . '.php';
            }
        }
    }
    if (class_exists(SecurityHeaders::class)) {
        SecurityHeaders::emit(SecurityHeaders::serverError());
        exit;
    }
    // App tree missing entirely: deny framing and caching anyway.
    http_response_code(500);
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    exit;
}

set_exception_handler(static function (Throwable $e): void {
    guardia_admin_fail('unhandled ' . preg_replace('/[^A-Za-z0-9_\\\\]/', '', get_class($e)));
});

$autoload = GUARDIA_APP_ROOT . '/vendor/autoload.php';
if (!is_file($autoload)) {
    guardia_admin_fail('autoload_missing');
}
require $autoload;

$home = getenv('HOME') ?: (function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : '');
$configPath = getenv('GUARDIA_CONFIG') ?: rtrim((string) $home, '/') . '/guardia-config/config.php';
$config = Config::load($configPath);
$pdo = new PDO($config->db['dsn'], $config->db['user'], $config->db['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$logger = new Logger();
$clock = static fn (): DateTimeImmutable => new DateTimeImmutable('now', new DateTimeZone('UTC'));

$app = new AdminApp(
    new Auth($pdo, $config->ipHashSecret, $clock, $logger),
    new QuoteListQuery($pdo),
    new View(GUARDIA_APP_ROOT . '/templates/admin'),
    PhpSessionStore::start(),
    $clock,
    $logger,
    new \Guardia\Api\Pricing\PriceRepository($pdo),
    \Guardia\Api\Pricing\Rules::load(GUARDIA_APP_ROOT . '/rules/cameras.json')['pricing']['minMarginPct'],
    new \Guardia\Api\Repo\ReviewRepository($pdo),
    new \Guardia\Api\Admin\QuoteFollowUp($pdo),
    new \Guardia\Api\Admin\StatsQuery($pdo),
);
// REMOTE_ADDR only: forwarded-for headers are client-controlled and are never trusted.
$response = $app->handle(
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    $_GET,
    $_POST,
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
);
SecurityHeaders::emit($response);
