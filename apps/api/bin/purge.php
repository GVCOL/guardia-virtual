<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Retention/Purger.php';
require_once __DIR__ . '/../src/Http/IpKey.php';
require_once __DIR__ . '/../src/Http/HitRecorder.php';
require_once __DIR__ . '/../src/Ops/Heartbeat.php';
require_once __DIR__ . '/../src/Log/Logger.php';

use Guardia\Api\Log\Logger;
use Guardia\Api\Http\HitRecorder;
use Guardia\Api\Ops\Heartbeat;
use Guardia\Api\Retention\Purger;

// Retention purge for cPanel cron. CLI only; config via GUARDIA_CONFIG. Prints counts only.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}

$configPath = getenv('GUARDIA_CONFIG') ?: (rtrim((string) getenv('HOME'), '/') . '/guardia-config/config.php');
if (!is_file($configPath)) {
    fwrite(STDERR, "purge_error: config_not_found\n");
    exit(1);
}
$config = require $configPath;
$db = is_array($config) ? ($config['db'] ?? null) : null;
if (!is_array($db) || !isset($db['dsn'], $db['user'], $db['pass'])) {
    fwrite(STDERR, "purge_error: config_invalid\n");
    exit(1);
}

$log = new Logger();
try {
    $pdo = new PDO($db['dsn'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $rows = Purger::run($pdo, $now->setTime(0, 0));
    $limits = Purger::purgeRateLimits($pdo, $now);
    // Visit-counter salts: keep only today's (Bogota day), so older visitor tokens can never be recomputed.
    // Isolated on purpose: a missing or broken statistics table (for example a deploy that runs before
    // migration 014) must never stop the personal-data retention above.
    try {
        HitRecorder::dropOldSalts($pdo, $now->setTimezone(new DateTimeZone('America/Bogota'))->format('Y-m-d'));
    } catch (Throwable) {
        $log->event('hit_salts_cleanup_failed');
    }
    if (isset($config['status_dir']) && is_string($config['status_dir']) && $config['status_dir'] !== '') {
        Heartbeat::write($config['status_dir'], 'purge', $now, ['rows' => $rows, 'rate_limits' => $limits]);
    }
} catch (Throwable) {
    $log->event('retention_failed');
    fwrite(STDERR, "purge_error: failed\n");
    exit(1);
}

(new Logger(static function (string $line): void { echo $line . "\n"; }))->event('retention_purged');
echo "purged rows=$rows rate_limits=$limits\n";
