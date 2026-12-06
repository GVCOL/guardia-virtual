<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Guardia\Api\Config;
use Guardia\Api\ConfigException;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\MailerFactory;
use Guardia\Api\Ops\Heartbeat;
use Guardia\Api\Ops\PriceReminder;
use Guardia\Api\Pricing\PriceRepository;

// Daily cPanel cron (for example 09:00 America/Bogota): mails the owners if no prices were published today.
// CLI only; config via GUARDIA_CONFIG. Prints a status word only, never addresses or prices.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$configPath = getenv('GUARDIA_CONFIG') ?: (rtrim((string) getenv('HOME'), '/') . '/guardia-config/config.php');
$log = new Logger();
try {
    $config = Config::load($configPath);
    $raw = require $configPath;
    $pdo = new PDO($config->db['dsn'], $config->db['user'], $config->db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $mailer = MailerFactory::fromConfig($config, $log);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $url = rtrim($config->siteOrigin, '/') . '/api/admin/?a=prices';
    $sent = PriceReminder::run(new PriceRepository($pdo), $mailer, $config->ownersEmails, $url, $now);
    if (isset($raw['status_dir']) && is_string($raw['status_dir']) && $raw['status_dir'] !== '') {
        Heartbeat::write($raw['status_dir'], 'price-reminder', $now, ['sent' => $sent ? 1 : 0]);
    }
} catch (ConfigException) {
    fwrite(STDERR, "price_reminder_error: config_invalid\n");
    exit(1);
} catch (Throwable) {
    $log->event('price_reminder_failed');
    fwrite(STDERR, "price_reminder_error: failed\n");
    exit(1);
}
echo $sent ? "price_reminder: sent\n" : "price_reminder: nothing_to_send\n";
