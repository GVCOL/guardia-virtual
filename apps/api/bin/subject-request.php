<?php

declare(strict_types=1);

// Data subject rights by email. CLI only; config via GUARDIA_CONFIG.
// Usage: php bin/subject-request.php export|delete <email>
//        php bin/subject-request.php export|delete --stdin   (reads exactly ONE non-empty line with the email)
// `delete` is a DRY RUN by default (counts only, exit 3, nothing written); add --yes to really delete.
// The email in argv stays in the shell history and the process list; prefer --stdin.
// stdout of `delete` has counts and the privacy_log id only. `export` prints the quotes as JSON.
// Errors on stderr never include the email.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require __DIR__ . '/../vendor/autoload.php';

use Guardia\Api\Log\Logger;
use Guardia\Api\Privacy\SubjectRequest;

$args = array_slice($argv, 1);
$useStdin = in_array('--stdin', $args, true);
$confirm = in_array('--yes', $args, true);
$rest = array_values(array_filter($args, static fn (string $a): bool => $a !== '--stdin' && $a !== '--yes'));
$action = $rest[0] ?? '';
$expected = $useStdin ? 1 : 2;
if (!in_array($action, ['export', 'delete'], true) || count($rest) !== $expected
    || (!$useStdin && str_starts_with($rest[1], '-')) || ($confirm && $action !== 'delete')) {
    fwrite(STDERR, "Uso: php bin/subject-request.php export|delete <correo> | --stdin  (delete: simulacro; --yes borra de verdad)\n");
    exit(2);
}
if ($useStdin) {
    $lines = array_values(array_filter(
        array_map('trim', preg_split('/\R/', (string) stream_get_contents(STDIN)) ?: []),
        static fn (string $l): bool => $l !== ''
    ));
    if (count($lines) !== 1) {
        fwrite(STDERR, "subject_request_error: stdin_needs_exactly_one_line\n");
        exit(2);
    }
    $email = $lines[0];
} else {
    $email = $rest[1];
}
if (trim($email) === '' || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "subject_request_error: invalid_email\n");
    exit(2);
}

$configPath = getenv('GUARDIA_CONFIG') ?: (rtrim((string) getenv('HOME'), '/') . '/guardia-config/config.php');
if (!is_file($configPath)) {
    fwrite(STDERR, "subject_request_error: config_not_found\n");
    exit(1);
}
$config = require $configPath;
$db = is_array($config) ? ($config['db'] ?? null) : null;
if (!is_array($db) || !isset($db['dsn'], $db['user'], $db['pass'])) {
    fwrite(STDERR, "subject_request_error: config_invalid\n");
    exit(1);
}
$secret = $config['privacy_hash_secret'] ?? null;
if (!is_string($secret) || strlen($secret) < SubjectRequest::MIN_SECRET) {
    fwrite(STDERR, "subject_request_error: privacy_hash_secret_invalid\n");
    exit(1);
}

$log = new Logger();
try {
    $pdo = new PDO($db['dsn'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if ($action === 'export') {
        $result = SubjectRequest::exportJson($pdo, $email, $secret);
        $count = count(json_decode($result, true, 512, JSON_THROW_ON_ERROR));
    } elseif (!$confirm) {
        $p = SubjectRequest::preview($pdo, $email, $secret);
        echo "dry-run quotes={$p['quotes']} consents={$p['consents']} (nothing deleted; repeat with --yes to delete)\n";
        exit(3);
    } else {
        $count = SubjectRequest::delete($pdo, $email, $secret);
        $result = null;
    }
    $logId = (int) $pdo->lastInsertId(); // last insert on this connection is the privacy_log row
} catch (Throwable) {
    $log->event('subject_request_failed');
    fwrite(STDERR, "subject_request_error: failed\n");
    exit(1);
}

$log->event('subject_request_' . $action);
if ($result !== null) {
    echo $result . "\n";
    fwrite(STDERR, "export quotes=$count privacy_log_id=$logId\n");
} else {
    echo "deleted rows=$count privacy_log_id=$logId\n";
}
