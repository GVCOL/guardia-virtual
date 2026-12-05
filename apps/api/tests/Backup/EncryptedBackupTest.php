<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Backup;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Backup\EncryptedBackup;
use Guardia\Api\Backup\SealedStream;
use Guardia\Api\Backup\SqlDumper;
use Guardia\Api\Tests\Support\DbTestCase;
use PDO;
use RuntimeException;

final class EncryptedBackupTest extends DbTestCase
{
    private const MARKER = 'plaintext-marker-ana@example.com';
    private string $dir = '';
    private string $pub = '';
    private string $pair = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/guardia-bk-' . bin2hex(random_bytes(4));
        $this->pair = sodium_crypto_box_keypair(); // test-only keypair
        $this->pub = sodium_crypto_box_publickey($this->pair);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{,.}*', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
        parent::tearDown();
    }

    private function seed(int $quotes): void
    {
        for ($i = 0; $i < $quotes; $i++) {
            $this->pdo->exec("INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES ('2026-01-01 00:00:00', '2026-12', '" . str_repeat('a', 64) . "', '" . str_repeat('b', 64) . "')");
            $cid = (int) $this->pdo->lastInsertId();
            $stmt = $this->pdo->prepare(
                "INSERT INTO quotes (public_id, created_at, kind, property, zones, cameras, level, estimate_cop, rules_version, municipio, name, email, phone, consent_id, purge_after)"
                . " VALUES (?, '2026-01-01 00:00:00', 'cameras', 'casa', 'patio', 2, 'estandar', 1000, 'v1', 'Medellin', ?, ?, '3000000000', ?, '2027-01-01')"
            );
            $stmt->execute([sprintf('q%011d', $i), "Ana O'Neil \\ \"x\" \u{00f1}\n;--", self::MARKER, $cid]);
        }
        $this->pdo->exec("INSERT INTO rate_limits (key_hash, window_start, hits) VALUES ('" . str_repeat('d', 64) . "', '2026-12-04 10:00:00', 3)");
    }

    private function now(string $t = '2026-12-05 03:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($t, new DateTimeZone('UTC'));
    }

    private function decryptToString(string $file, ?string $pair = null): string
    {
        $in = fopen($file, 'rb');
        $out = fopen('php://memory', 'w+b');
        SealedStream::decrypt($in, $out, $pair ?? $this->pair);
        rewind($out);
        return (string) stream_get_contents($out);
    }

    /** @return array<string, string> */
    private function checksums(PDO $pdo): array
    {
        $out = [];
        foreach (['consents' => 'id,created_at,policy_sha256,ip_hash', 'quotes' => 'id,public_id,name,email,consent_id,purge_after', 'rate_limits' => 'key_hash,window_start,hits'] as $t => $cols) {
            $n = (int) $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
            $sum = $pdo->query("SELECT MD5(IFNULL(GROUP_CONCAT(CONCAT_WS('|',$cols) ORDER BY 1 SEPARATOR ';'),'')) FROM $t")->fetchColumn();
            $out[$t] = "$n:$sum";
        }
        return $out;
    }

    public function testRoundTripRestoresIntoEmptyDatabaseWithSameCountsAndChecksums(): void
    {
        $this->seed(3);
        $file = EncryptedBackup::create($this->pdo, $this->dir, $this->pub, $this->now());
        self::assertSame('guardia-20261205T030000Z.sql.gvbk', basename($file));

        $sql = $this->decryptToString($file);
        $name = 'guardia_test_restore_' . bin2hex(random_bytes(4));
        $dsn = (string) getenv('TEST_DB_DSN');
        $serverDsn = preg_replace('/;?dbname=[^;]*/', '', $dsn);
        $admin = new PDO($serverDsn, (string) getenv('TEST_DB_USER'), (string) getenv('TEST_DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $admin->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        try {
            $restored = new PDO("$serverDsn;dbname=$name", (string) getenv('TEST_DB_USER'), (string) getenv('TEST_DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]);
            $restored->exec($sql);
            self::assertSame($this->checksums($this->pdo), $this->checksums($restored));
            self::assertSame(3, (int) $restored->query('SELECT COUNT(*) FROM quotes')->fetchColumn());
            self::assertSame("Ana O'Neil \\ \"x\" \u{00f1}\n;--", $restored->query('SELECT name FROM quotes LIMIT 1')->fetchColumn());
        } finally {
            $admin->exec("DROP DATABASE IF EXISTS `$name`");
        }
    }

    public function testPlaintextNeverTouchesDiskAndPermissionsAreStrict(): void
    {
        $this->seed(2);
        $file = EncryptedBackup::create($this->pdo, $this->dir, $this->pub, $this->now());
        self::assertStringNotContainsString(self::MARKER, (string) file_get_contents($file));
        self::assertStringNotContainsString('INSERT INTO', (string) file_get_contents($file));
        self::assertSame('GVBK1', substr((string) file_get_contents($file), 0, 5));
        self::assertSame([basename($file)], array_values(array_diff(scandir($this->dir) ?: [], ['.', '..'])), 'no leftover .part files');
        self::assertSame(0600, fileperms($file) & 0777);
        self::assertSame(0700, fileperms($this->dir) & 0777);
    }

    public function testMultiChunkDumpRoundTrips(): void
    {
        $this->seed(400); // well over one 64 KiB chunk
        $file = EncryptedBackup::create($this->pdo, $this->dir, $this->pub, $this->now());
        self::assertGreaterThan(SealedStream::CHUNK, strlen($this->decryptToString($file)));
        self::assertSame(400, substr_count($this->decryptToString($file), self::MARKER));
    }

    public function testWrongKeyTruncationAndTamperingAreRejected(): void
    {
        $this->seed(300);
        $file = EncryptedBackup::create($this->pdo, $this->dir, $this->pub, $this->now());
        $bytes = (string) file_get_contents($file);

        try {
            $this->decryptToString($file, sodium_crypto_box_keypair());
            self::fail('wrong key accepted');
        } catch (RuntimeException $e) {
            self::assertSame('Wrong private key', $e->getMessage());
        }

        $cut = $this->dir . '/cut.bin';
        file_put_contents($cut, substr($bytes, 0, intdiv(strlen($bytes), 2)));
        $this->expectOutcome(fn () => $this->decryptToString($cut));

        $bad = $this->dir . '/bad.bin';
        $flipped = $bytes;
        $flipped[strlen($flipped) - 40] = $flipped[strlen($flipped) - 40] ^ "\x01";
        file_put_contents($bad, $flipped);
        $this->expectOutcome(fn () => $this->decryptToString($bad));
        unlink($cut);
        unlink($bad);
    }

    public function testTrailingBytesAfterFinalChunkAreRejectedAndVerifyWritesNothing(): void
    {
        $this->seed(1);
        $file = EncryptedBackup::create($this->pdo, $this->dir, $this->pub, $this->now());
        $in = fopen($file, 'rb');
        self::assertGreaterThan(0, SealedStream::decrypt($in, null, $this->pair));
        $extra = $this->dir . '/extra.bin';
        file_put_contents($extra, (string) file_get_contents($file) . 'x');
        $this->expectOutcome(fn () => SealedStream::decrypt(fopen($extra, 'rb'), null, $this->pair));
        unlink($extra);
    }

    private function expectOutcome(callable $fn): void
    {
        try {
            $fn();
        } catch (RuntimeException) {
            self::assertTrue(true);
            return;
        }
        self::fail('corrupt backup accepted');
    }

    public function testRotationKeepsNewestByNameAndIgnoresOtherFiles(): void
    {
        $this->seed(1);
        mkdir($this->dir, 0700);
        foreach (['20261201', '20261202', '20261203'] as $d) {
            touch("{$this->dir}/guardia-{$d}T030000Z.sql.gvbk");
        }
        touch("{$this->dir}/notes.txt");
        touch("{$this->dir}/guardia-20261201T030000Z.sql.gvbk.bak");
        touch("{$this->dir}/guardia-20261201T030000Z.sql.gvbk", 4102444800); // newest mtime but oldest name
        EncryptedBackup::create($this->pdo, $this->dir, $this->pub, $this->now('2026-12-05 03:00:00'), 2);
        $left = array_values(array_diff(scandir($this->dir) ?: [], ['.', '..']));
        self::assertSame([
            'guardia-20261201T030000Z.sql.gvbk.bak',
            'guardia-20261203T030000Z.sql.gvbk',
            'guardia-20261205T030000Z.sql.gvbk',
            'notes.txt',
        ], $left);
    }

    public function testFailedDumpLeavesNoPartialFile(): void
    {
        $this->seed(1);
        try {
            // A PDO that fails right away: use a closed-over invalid connection.
            $broken = new PDO('sqlite::memory:');
            EncryptedBackup::create($broken, $this->dir, $this->pub, $this->now());
            self::fail('expected failure');
        } catch (\Throwable) {
            self::assertSame([], array_values(array_diff(scandir($this->dir) ?: [], ['.', '..'])));
        }
    }
}
