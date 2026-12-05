<?php

declare(strict_types=1);

// Se ejecuta en la maquina del dueno (nunca en el hosting). Requiere PHP 8.x con libsodium.
//
//   php decrypt-dump.php keygen                     genera un par de claves (base64) en stdout
//   php decrypt-dump.php --verify ARCHIVO.sql.gvbk   autentica TODO el archivo; imprime OK: N bytes; no escribe texto plano
//   php decrypt-dump.php decrypt ARCHIVO.sql.gvbk [SALIDA.sql]
//
// La clave privada se lee del archivo indicado en GVBK_SECRET_KEY_FILE (base64, una linea),
// nunca por argumento. Sin SALIDA el SQL va a stdout: canalizarlo directo a mysql para que el
// texto plano no toque el disco.
require_once __DIR__ . '/../../apps/api/src/Backup/SealedStream.php';

use Guardia\Api\Backup\SealedStream;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$cmd = $argv[1] ?? '';
if ($cmd === 'keygen') {
    $pair = sodium_crypto_box_keypair();
    fwrite(STDOUT, 'PUBLIC_KEY=' . base64_encode(sodium_crypto_box_publickey($pair)) . "\n");
    fwrite(STDOUT, 'SECRET_KEY=' . base64_encode(sodium_crypto_box_secretkey($pair)) . "\n");
    fwrite(STDERR, "Guarde SECRET_KEY solo en su gestor de claves y offline. PUBLIC_KEY va en la config del hosting.\n");
    exit(0);
}
if (!in_array($cmd, ['decrypt', '--verify'], true) || !isset($argv[2])) {
    fwrite(STDERR, "Uso: php decrypt-dump.php keygen | --verify ARCHIVO | decrypt ARCHIVO.sql.gvbk [SALIDA.sql]\n");
    exit(2);
}
$keyFile = getenv('GVBK_SECRET_KEY_FILE');
if ($keyFile === false || !is_file($keyFile)) {
    fwrite(STDERR, "Defina GVBK_SECRET_KEY_FILE con la ruta del archivo de clave privada\n");
    exit(2);
}
$secret = base64_decode(trim((string) file_get_contents($keyFile)), true);
if ($secret === false || strlen($secret) !== SODIUM_CRYPTO_BOX_SECRETKEYBYTES) {
    fwrite(STDERR, "Clave privada invalida\n");
    exit(2);
}
$pair = sodium_crypto_box_keypair_from_secretkey_and_publickey($secret, sodium_crypto_scalarmult_base($secret));
$in = fopen($argv[2], 'rb');
if ($in === false) {
    fwrite(STDERR, "No se pudo abrir la entrada\n");
    exit(2);
}
try {
    // Primero se autentica el archivo completo (sin escribir nada): un archivo truncado,
    // alterado o con datos extra nunca emite ni un byte de SQL.
    $n = SealedStream::decrypt($in, null, $pair);
    if ($cmd === '--verify') {
        fwrite(STDERR, "OK: $n bytes\n");
        exit(0);
    }
    rewind($in);
    $dest = $argv[3] ?? null;
    $tmp = $dest === null ? null : $dest . '.part';
    if ($dest !== null && file_exists($dest)) {
        throw new RuntimeException('La salida ya existe; no se sobrescribe');
    }
    $old = umask(0077);
    $out = $tmp === null ? STDOUT : fopen($tmp, 'xb');
    umask($old);
    if ($out === false) {
        throw new RuntimeException('No se pudo abrir la salida');
    }
    try {
        SealedStream::decrypt($in, $out, $pair);
        if ($tmp !== null) {
            fclose($out);
            if (!rename($tmp, $dest)) {
                throw new RuntimeException('No se pudo finalizar la salida');
            }
        }
    } catch (Throwable $e) {
        if ($tmp !== null) {
            is_resource($out) && fclose($out);
            @unlink($tmp);
        }
        throw $e;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
fwrite(STDERR, "OK: $n bytes descifrados\n");
