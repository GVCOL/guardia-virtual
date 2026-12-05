<?php

declare(strict_types=1);

namespace Guardia\Api\Backup;

use RuntimeException;

/**
 * Streaming encryption for backups with PHP's libsodium (no extra binaries).
 *
 * File format "GVBK1" (all integers big-endian):
 *   5 bytes   magic "GVBK1"
 *   2 bytes   N = length of the sealed key
 *   N bytes   sodium_crypto_box_seal(secretstream key, owner PUBLIC key)
 *   24 bytes  secretstream header
 *   repeated: 4 bytes L, then L bytes = secretstream chunk (plaintext up to 64 KiB + 17 bytes)
 * The last chunk carries TAG_FINAL; a file without it is truncated and is rejected.
 * Only the owner's private key can open the sealed key; the server holds the public key only.
 */
final class SealedStream
{
    public const MAGIC = 'GVBK1';
    public const CHUNK = 65536;

    /** @var resource */
    private $out;
    private string $state;
    private string $buffer = '';
    private bool $closed = false;

    /** @param resource $out */
    private function __construct($out, string $state)
    {
        $this->out = $out;
        $this->state = $state;
    }

    /** @param resource $out stream to write ciphertext to */
    public static function open($out, string $publicKey): self
    {
        if (strlen($publicKey) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
            throw new RuntimeException('Invalid public key');
        }
        $key = sodium_crypto_secretstream_xchacha20poly1305_keygen();
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
        $sealed = sodium_crypto_box_seal($key, $publicKey);
        sodium_memzero($key);
        self::write($out, self::MAGIC . pack('n', strlen($sealed)) . $sealed . $header);
        return new self($out, $state);
    }

    public function push(string $plain): void
    {
        $this->buffer .= $plain;
        while (strlen($this->buffer) > self::CHUNK) {
            $this->chunk(substr($this->buffer, 0, self::CHUNK), SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            $this->buffer = substr($this->buffer, self::CHUNK);
        }
    }

    public function finish(): void
    {
        if ($this->closed) {
            return;
        }
        $this->chunk($this->buffer, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
        $this->buffer = '';
        $this->closed = true;
    }

    private function chunk(string $plain, int $tag): void
    {
        $c = sodium_crypto_secretstream_xchacha20poly1305_push($this->state, $plain, '', $tag);
        self::write($this->out, pack('N', strlen($c)) . $c);
    }

    /** @param resource $out */
    private static function write($out, string $data): void
    {
        $len = strlen($data);
        for ($done = 0; $done < $len;) {
            $n = fwrite($out, substr($data, $done));
            if ($n === false || $n === 0) {
                throw new RuntimeException('Write failed');
            }
            $done += $n;
        }
    }

    /**
     * @param resource $in
     * @param resource|null $out null = verify only (authenticate the whole stream, write nothing)
     * @return int plaintext bytes
     */
    public static function decrypt($in, $out, string $keypair): int
    {
        $head = self::readExact($in, strlen(self::MAGIC) + 2);
        if (substr($head, 0, 5) !== self::MAGIC) {
            throw new RuntimeException('Not a GVBK1 backup');
        }
        $n = unpack('n', substr($head, 5, 2))[1];
        $sealed = self::readExact($in, $n);
        $header = self::readExact($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
        $key = sodium_crypto_box_seal_open($sealed, $keypair);
        if ($key === false) {
            throw new RuntimeException('Wrong private key');
        }
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
        sodium_memzero($key);
        $total = 0;
        while (true) {
            $len = unpack('N', self::readExact($in, 4))[1];
            if ($len > self::CHUNK + 64) {
                throw new RuntimeException('Corrupt backup');
            }
            $r = sodium_crypto_secretstream_xchacha20poly1305_pull($state, self::readExact($in, $len));
            if ($r === false) {
                throw new RuntimeException('Corrupt or tampered backup');
            }
            [$plain, $tag] = $r;
            if ($out !== null) {
                self::write($out, $plain);
            }
            $total += strlen($plain);
            if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                $extra = fread($in, 1);
                if ($extra !== '' && $extra !== false) {
                    throw new RuntimeException('Trailing data after the final chunk');
                }
                return $total;
            }
        }
    }

    /** @param resource $in */
    private static function readExact($in, int $len): string
    {
        $buf = '';
        while (strlen($buf) < $len) {
            $d = fread($in, $len - strlen($buf));
            if ($d === false || $d === '') {
                throw new RuntimeException('Truncated backup');
            }
            $buf .= $d;
        }
        return $buf;
    }
}
