<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Backup/SealedStream.php';
require_once __DIR__ . '/../src/Backup/SqlDumper.php';
require_once __DIR__ . '/../src/Backup/EncryptedBackup.php';
require_once __DIR__ . '/../src/Ops/Heartbeat.php';

use Guardia\Api\Backup\EncryptedBackup;
use Guardia\Api\Ops\Heartbeat;

// Encrypted logical dump for cPanel cron (no mysqldump/age needed). CLI only.
// Config (GUARDIA_CONFIG): db => [dsn,user,pass]; backup => [dir, public_key (base64), keep?]; status_dir?
// Only the PUBLIC key lives on the server. Output goes to backup.dir (outside the web root, 0700).
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$fail = static function (string $code): never {
    fwrite(STDERR, "backup_error: $code\n");
    exit(1);
};
if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}

$configPath = getenv('GUARDIA_CONFIG') ?: (rtrim((string) getenv('HOME'), '/') . '/guardia-config/config.php');
if (!is_file($configPath)) {
    $fail('config_not_found');
}
$config = require $configPath;
$db = is_array($config) ? ($config['db'] ?? null) : null;
$bk = is_array($config) ? ($config['backup'] ?? null) : null;
if (!is_array($db) || !isset($db['dsn'], $db['user'], $db['pass'])) {
    $fail('config_invalid_db');
}
if (!is_array($bk) || !isset($bk['dir'], $bk['public_key']) || !is_string($bk['dir']) || $bk['dir'] === '') {
    $fail('config_invalid_backup');
}
$pub = base64_decode((string) $bk['public_key'], true);
if ($pub === false || strlen($pub) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
    $fail('config_invalid_public_key');
}
$keep = isset($bk['keep']) ? (int) $bk['keep'] : 7;

try {
    $pdo = new PDO($db['dsn'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $path = EncryptedBackup::create($pdo, $bk['dir'], $pub, $now, $keep);
    if (isset($config['status_dir']) && is_string($config['status_dir']) && $config['status_dir'] !== '') {
        Heartbeat::write($config['status_dir'], 'backup', $now, ['bytes' => (int) filesize($path)]);
    }
} catch (Throwable) {
    $fail('failed');
}
echo 'backup ok ' . basename($path) . "\n";
