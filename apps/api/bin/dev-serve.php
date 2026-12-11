<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Guardia\Api\Admin\Auth;
use Guardia\Api\Db\Migrator;
use Guardia\Api\Pricing\PriceItems;
use Guardia\Api\Pricing\PriceRepository;

// Dev-only: prepares a throwaway database + runtime config (nothing secret is committed) and
// runs the built-in server. Needs TEST_DB_DSN/USER/PASS (see bin/test-db). CLI only.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
$root = dirname(__DIR__);
$dsn = (string) getenv('TEST_DB_DSN');
$user = (string) getenv('TEST_DB_USER');
$pass = (string) getenv('TEST_DB_PASS');
if ($dsn === '' || $user === '') {
    fwrite(STDERR, "Define TEST_DB_DSN/USER/PASS first: eval \"\$(apps/api/bin/test-db env)\"\n");
    exit(1);
}
$serverDsn = preg_replace('/;?dbname=[^;]*/', '', $dsn);
$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
$name = 'guardia_test_dev_serve';
$admin = new PDO($serverDsn, $user, $pass, $opts);
$admin->exec("DROP DATABASE IF EXISTS `$name`");
$admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo = new PDO("$serverDsn;dbname=$name", $user, $pass, $opts);
Migrator::run($pdo, $root . '/migrations');
// Throwaway dev owner for /api/admin/ (random password, printed once; this database is dropped on every start).
$devAdminPassword = bin2hex(random_bytes(8));
Auth::createAdmin($pdo, 'owner@example.com', $devAdminPassword, new DateTimeImmutable('now', new DateTimeZone('UTC')));

// A placeholder snapshot so the quoter has prices in development (the database is throwaway).
$devUnits = json_decode((string) file_get_contents($root . '/../../packages/pricing/fixtures/cameras-prices.json'), true, 8, JSON_THROW_ON_ERROR);
$devItems = [];
foreach (PriceItems::KEYS as $k) {
    $devItems[$k] = [
        'refs' => [['priceCop' => $devUnits[$k], 'source' => 'dev']],
        'costCop' => 1, 'discountPct' => 0, 'referenceCop' => $devUnits[$k], 'unitCop' => $devUnits[$k], 'floorApplied' => false,
    ];
}
(new PriceRepository($pdo))->publish($devItems, null, new DateTimeImmutable('now', new DateTimeZone('UTC')), 'dev');

// Task 9 copies these at deploy; for dev they are copied here (git-ignored).
foreach ([
    '/rules/cameras.json' => '/../../packages/pricing/rules/cameras.json',
    '/data/antioquia-municipios.json' => '/../../packages/pricing/data/antioquia-municipios.json',
] as $dest => $src) {
    @mkdir(dirname($root . $dest), 0755, true);
    copy($root . $src, $root . $dest);
}

$port = getenv('GUARDIA_DEV_PORT') ?: '8080';
$tmp = sys_get_temp_dir() . '/guardia-dev-' . bin2hex(random_bytes(4));
mkdir($tmp, 0700);
$config = [
    'db' => ['dsn' => "$serverDsn;dbname=$name", 'user' => $user, 'pass' => $pass],
    'smtp' => [], // localhost: NullMailer (quotes end as mail_failed)
    'turnstile_secret' => '',
    'ip_hash_secret' => bin2hex(random_bytes(32)),
    'owners_emails' => ['owner@example.com'],
    'policy_versions' => ['2026-12' => hash('sha256', 'dev-policy-text')],
    'site_origin' => "http://127.0.0.1:$port",
    'allow_missing_origin' => true,
    'turnstile_dev_bypass' => true,
];
file_put_contents("$tmp/config.php", '<?php return ' . var_export($config, true) . ';');
chmod("$tmp/config.php", 0600);
file_put_contents("$tmp/router.php", '<?php $p = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);'
    . ' if ($p === "/api/quote" || $p === "/api/quote/" || $p === "/quote.php") { require ' . var_export($root . '/public/quote.php', true) . '; return true; }'
    . ' if ($p === "/api/prices" || $p === "/api/prices/" || $p === "/prices.php") { require ' . var_export($root . '/public/prices.php', true) . '; return true; }'
    . ' if ($p === "/api/admin/" || $p === "/api/admin/index.php") { require ' . var_export($root . '/public/admin/index.php', true) . '; return true; }'
    . ' if ($p === "/api/admin/admin.css") { header("Content-Type: text/css"); readfile(' . var_export($root . '/public/admin/admin.css', true) . '); return true; }'
    . ' http_response_code(404); return true;');
putenv("GUARDIA_CONFIG=$tmp/config.php");
fwrite(STDERR, "Dev server on http://127.0.0.1:$port (POST /api/quote, GET /api/prices, token 'dev-ok')\n");
fwrite(STDERR, "Owners view: http://127.0.0.1:$port/api/admin/ (owner@example.com / $devAdminPassword)\n");
passthru(sprintf('php -S 127.0.0.1:%s -t %s %s', escapeshellarg($port), escapeshellarg($root . '/public'), escapeshellarg("$tmp/router.php")));
