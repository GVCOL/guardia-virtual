<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Backup;

use Guardia\Api\Backup\SealedStream;
use PHPUnit\Framework\TestCase;

/** Drives ops/backup/decrypt-dump.php as a subprocess with a test-only keypair. */
final class DecryptDumpCliTest extends TestCase
{
    private const SCRIPT = __DIR__ . '/../../../../ops/backup/decrypt-dump.php';
    private string $dir = '';
    private string $keyFile = '';
    private string $good = '';
    private string $plain = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/guardia-cli-' . bin2hex(random_bytes(4));
        mkdir($this->dir, 0700);
        $pair = sodium_crypto_box_keypair();
        $this->keyFile = $this->dir . '/secret.key';
        file_put_contents($this->keyFile, base64_encode(sodium_crypto_box_secretkey($pair)));
        $this->plain = str_repeat("INSERT INTO t VALUES ('a');\n", 6000); // several chunks
        $this->good = $this->dir . '/good.gvbk';
        $out = fopen($this->good, 'wb');
        $s = SealedStream::open($out, sodium_crypto_box_publickey($pair));
        $s->push($this->plain);
        $s->finish();
        fclose($out);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,.}*', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        rmdir($this->dir);
    }

    /** @return array{int, string, string} exit code, stdout, stderr */
    private function cli(string ...$args): array
    {
        $cmd = array_merge([PHP_BINARY, self::SCRIPT], $args);
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['GVBK_SECRET_KEY_FILE' => $this->keyFile]);
        self::assertIsResource($p);
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        return [proc_close($p), $out, $err];
    }

    /** @return list<string> */
    private function files(): array
    {
        return array_values(array_diff(scandir($this->dir) ?: [], ['.', '..']));
    }

    /** @return array<string, string> label => path of a broken variant */
    private function broken(): array
    {
        $b = (string) file_get_contents($this->good);
        $flip = $b;
        $flip[strlen($flip) - 40] = $flip[strlen($flip) - 40] ^ "\x01";
        $variants = ['truncated' => substr($b, 0, -30), 'tampered' => $flip, 'trailing' => $b . 'x'];
        $paths = [];
        foreach ($variants as $k => $bytes) {
            $paths[$k] = "{$this->dir}/$k.gvbk";
            file_put_contents($paths[$k], $bytes);
        }
        return $paths;
    }

    public function testBrokenFilesEmitNothingToStdoutAndLeaveNoOutputFile(): void
    {
        foreach ($this->broken() as $label => $path) {
            [$code, $out] = $this->cli('decrypt', $path);
            self::assertNotSame(0, $code, $label);
            self::assertSame('', $out, "$label: stdout must stay empty");

            $dest = "{$this->dir}/$label.sql";
            [$code] = $this->cli('decrypt', $path, $dest);
            self::assertNotSame(0, $code, $label);
            self::assertFileDoesNotExist($dest);
            self::assertFileDoesNotExist($dest . '.part');
        }
    }

    public function testVerifyReportsSizeWritesNothingAndRejectsBrokenFiles(): void
    {
        $before = $this->files();
        [$code, , $err] = $this->cli('--verify', $this->good);
        self::assertSame(0, $code);
        self::assertStringContainsString('OK: ' . strlen($this->plain) . ' bytes', $err);
        self::assertSame($before, $this->files());

        foreach ($this->broken() as $label => $path) {
            [$code, $out] = $this->cli('--verify', $path);
            self::assertNotSame(0, $code, $label);
            self::assertSame('', $out);
        }
    }

    public function testRefusesToOverwriteExistingDestination(): void
    {
        $dest = $this->dir . '/existing.sql';
        file_put_contents($dest, 'keep me');
        [$code] = $this->cli('decrypt', $this->good, $dest);
        self::assertNotSame(0, $code);
        self::assertSame('keep me', file_get_contents($dest));
        self::assertFileDoesNotExist($dest . '.part');
    }

    public function testGoodFileRoundTripsExactlyWithMode0600(): void
    {
        $dest = $this->dir . '/out.sql';
        [$code] = $this->cli('decrypt', $this->good, $dest);
        self::assertSame(0, $code);
        self::assertSame($this->plain, file_get_contents($dest));
        self::assertSame(0600, fileperms($dest) & 0777);
        self::assertFileDoesNotExist($dest . '.part');

        [$code, $out] = $this->cli('decrypt', $this->good);
        self::assertSame(0, $code);
        self::assertSame($this->plain, $out);
    }
}
