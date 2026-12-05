<?php

declare(strict_types=1);

// Creates an owner account for the quotes view. CLI only; config via GUARDIA_CONFIG.
// Usage: php bin/create-admin.php <email> [--stdin]
// The password is read from the terminal without echo and asked twice. It never goes in argv,
// is never printed nor logged. --stdin reads ONE line from standard input instead (no echo
// handling, no confirmation), for non-interactive use; without it a non-TTY stdin is refused.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require __DIR__ . '/../vendor/autoload.php';

use Guardia\Api\Admin\Auth;

$args = array_slice($argv, 1);
$useStdin = in_array('--stdin', $args, true);
$rest = array_values(array_filter($args, static fn (string $a): bool => $a !== '--stdin'));
if (count($rest) !== 1 || str_starts_with($rest[0], '-')) {
    fwrite(STDERR, "Uso: php bin/create-admin.php <correo> [--stdin]\n");
    exit(2);
}
$email = $rest[0];

$configPath = getenv('GUARDIA_CONFIG') ?: (rtrim((string) getenv('HOME'), '/') . '/guardia-config/config.php');
if (!is_file($configPath)) {
    fwrite(STDERR, "create_admin_error: config_not_found\n");
    exit(1);
}
$config = require $configPath;
$db = is_array($config) ? ($config['db'] ?? null) : null;
if (!is_array($db) || !isset($db['dsn'], $db['user'], $db['pass'])) {
    fwrite(STDERR, "create_admin_error: config_invalid\n");
    exit(1);
}

function guardia_read_line(): string
{
    $line = fgets(STDIN);
    return $line === false ? '' : rtrim($line, "\r\n");
}

function guardia_read_hidden(string $prompt): string
{
    fwrite(STDERR, $prompt);
    $state = trim((string) shell_exec('stty -g 2>/dev/null'));
    if ($state === '' || preg_match('/^[0-9a-fA-F:]+$/D', $state) !== 1) {
        fwrite(STDERR, "\ncreate_admin_error: cannot_disable_echo\n");
        exit(1);
    }
    shell_exec('stty -echo 2>/dev/null');
    try {
        $line = guardia_read_line();
    } finally {
        shell_exec('stty ' . escapeshellarg($state) . ' 2>/dev/null');
        fwrite(STDERR, "\n");
    }
    return $line;
}

if ($useStdin) {
    $password = guardia_read_line();
} else {
    $tty = function_exists('posix_isatty') ? posix_isatty(STDIN) : stream_isatty(STDIN);
    if (!$tty) {
        fwrite(STDERR, "create_admin_error: stdin_not_a_tty (use --stdin to read one line)\n");
        exit(1);
    }
    $password = guardia_read_hidden('Contraseña (mínimo ' . Auth::MIN_PASSWORD_LENGTH . " caracteres): ");
    if (!hash_equals($password, guardia_read_hidden('Repita la contraseña: '))) {
        fwrite(STDERR, "create_admin_error: passwords_do_not_match\n");
        exit(1);
    }
}

try {
    $pdo = new PDO($db['dsn'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    Auth::createAdmin($pdo, $email, $password, new DateTimeImmutable('now', new DateTimeZone('UTC')));
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, 'create_admin_error: ' . $e->getMessage() . "\n");
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, "create_admin_error: failed\n");
    exit(1);
} finally {
    $password = '';
}
echo "admin created\n";
