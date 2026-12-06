<?php

declare(strict_types=1);

// Application root: the directory that holds src/, vendor/, migrations/, rules/ and data/.
// Development layout: apps/api/public/quote.php -> apps/api (the default below).
// Production layout: only public/ is web-reachable (deployed to <web root>/api/); ops/deploy/assemble-api.sh
// generates app-root.php next to this file, returning the path of the private app directory relative to it.
// app-root.php never exists in the repository, so development and tests keep the default.
define('GUARDIA_APP_ROOT', is_file(__DIR__ . '/app-root.php') ? require __DIR__ . '/app-root.php' : __DIR__ . '/..');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('UTC');

use Guardia\Api\Config;
use Guardia\Api\ConfigException;
use Guardia\Api\Http\CurlTurnstile;
use Guardia\Api\Http\DevTurnstile;
use Guardia\Api\Http\HttpGuard;
use Guardia\Api\Http\PublicIdGenerator;
use Guardia\Api\Http\QuoteController;
use Guardia\Api\Http\RateLimiter;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\MailQuoteNotifier;
use Guardia\Api\Mail\MailerFactory;
use Guardia\Api\Mail\QuoteMailBuilder;
use Guardia\Api\Pdf\QuotePdf;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\PriceBook;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Pricing\Rules;

/** @param array<string, string> $headers */
function guardia_respond(int $status, array $body, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    foreach ($headers as $name => $value) {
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
    // Class name only: messages may carry connection details or row values.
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
} catch (ConfigException $e) {
    guardia_fail($e->getMessage());
}

$guard = new HttpGuard($config->siteOrigin, $config->allowMissingOrigin);
$length = isset($_SERVER['CONTENT_LENGTH']) && ctype_digit((string) $_SERVER['CONTENT_LENGTH'])
    ? (int) $_SERVER['CONTENT_LENGTH'] : null;
$denied = $guard->check(
    (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
    $_SERVER['HTTP_ORIGIN'] ?? null,
    $_SERVER['HTTP_SEC_FETCH_SITE'] ?? null,
    $_SERVER['CONTENT_TYPE'] ?? null,
    $length,
);
if ($denied !== null) {
    guardia_respond($denied['status'], $denied['body'], $denied['headers']);
}

// Read at most cap + 1 bytes so a lying or missing Content-Length cannot exhaust memory.
$raw = (string) file_get_contents('php://input', false, null, 0, HttpGuard::MAX_BODY_BYTES + 1);
if (HttpGuard::tooLarge($raw)) {
    guardia_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}
$body = str_starts_with(ltrim($raw), '{') ? json_decode($raw, true, 8) : null;
if (!is_array($body)) {
    guardia_respond(400, ['ok' => false, 'error' => 'bad_request']);
}

$rulesPath = GUARDIA_APP_ROOT . '/rules/cameras.json';
$municipiosPath = GUARDIA_APP_ROOT . '/data/antioquia-municipios.json';
if (!is_file($rulesPath) || !is_file($municipiosPath)) {
    guardia_fail('rules_or_data_missing');
}
try {
    $rules = Rules::load($rulesPath);
    $municipios = json_decode((string) file_get_contents($municipiosPath), true, 8, JSON_THROW_ON_ERROR);
    if (!is_array($municipios) || $municipios === []) {
        throw new RuntimeException('municipios_invalid');
    }
    $pdo = new PDO($config->db['dsn'], $config->db['user'], $config->db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    guardia_fail('bootstrap_failed ' . preg_replace('/[^A-Za-z0-9_\\\\]/', '', get_class($e)));
}

$logger = new Logger();
try {
    $mailer = MailerFactory::fromConfig($config, $logger);
} catch (ConfigException $e) {
    guardia_fail($e->getMessage());
}
$mailBuilder = new QuoteMailBuilder(
    $config->siteOrigin,
    $config->companyName,
    $config->privacyContactEmail,
    $config->ownersEmails,
    $config->ownersEmails[0], // the client's replies go to the first owner
    GUARDIA_APP_ROOT . '/templates',
);

$controller = new QuoteController(
    pdo: $pdo,
    estimator: CameraEstimator::estimate(...),
    rules: $rules,
    priceBook: new PriceBook(new PriceRepository($pdo), $rules['pricing']['priceValidDays']),
    municipios: $municipios,
    turnstile: $config->turnstileDevBypass ? new DevTurnstile() : new CurlTurnstile($config->turnstileSecret),
    rateLimiter: new RateLimiter($pdo, 5),
    clock: static fn (): DateTimeImmutable => new DateTimeImmutable('now', new DateTimeZone('UTC')),
    idGenerator: Closure::fromCallable(new PublicIdGenerator()),
    policyVersions: $config->policyVersions,
    ipHashSecret: $config->ipHashSecret,
    logger: $logger,
    notifier: new MailQuoteNotifier($mailer, $mailBuilder, $logger, null, new QuotePdf($rules, GUARDIA_APP_ROOT . '/templates', \Guardia\Api\Pdf\CompanyContact::fromConfig($config->companyContact), snapshotFor: static fn (int $id): ?array => (new PriceRepository($pdo))->find($id))),
);

// REMOTE_ADDR only: forwarded-for headers are client-controlled and are never trusted.
$result = $controller->handle($body, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
guardia_respond($result['status'], $result['body']);
