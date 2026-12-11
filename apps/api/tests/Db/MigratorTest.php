<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Db;

use Guardia\Api\Db\Migrator;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigratorTest extends TestCase
{
    private const MIGRATIONS = __DIR__ . '/../../migrations';

    private ?PDO $admin = null;
    private ?PDO $pdo = null;
    private string $dbName = '';
    /** @var list<string> */
    private array $tmpDirs = [];

    protected function setUp(): void
    {
        $dsn = getenv('TEST_DB_DSN');
        $user = getenv('TEST_DB_USER');
        $pass = getenv('TEST_DB_PASS');
        if ($dsn === false || $dsn === '' || $user === false || $pass === false) {
            $this->markTestSkipped('DB tests skipped: TEST_DB_DSN, TEST_DB_USER and TEST_DB_PASS are not set (see apps/api/README.md, bin/test-db).');
        }
        if (preg_match('/dbname=([^;]*)/', $dsn, $m) === 1 && !str_starts_with($m[1], 'guardia_test_')) {
            $this->markTestSkipped('DB tests skipped: refusing DSN whose database name does not start with guardia_test_.');
        }
        $serverDsn = preg_replace('/;?dbname=[^;]*/', '', $dsn);
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        $this->admin = new PDO($serverDsn, $user, $pass, $opts);
        $this->dbName = 'guardia_test_' . bin2hex(random_bytes(6));
        $this->admin->exec("CREATE DATABASE `{$this->dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->pdo = new PDO($serverDsn . ';dbname=' . $this->dbName, $user, $pass, $opts);
    }

    protected function tearDown(): void
    {
        if ($this->admin !== null && str_starts_with($this->dbName, 'guardia_test_')) {
            $this->pdo = null;
            $this->admin->exec("DROP DATABASE IF EXISTS `{$this->dbName}`");
        }
        foreach ($this->tmpDirs as $dir) {
            foreach (glob("$dir/*") ?: [] as $f) {
                unlink($f);
            }
            rmdir($dir);
        }
    }

    private function tmpDir(): string
    {
        $dir = sys_get_temp_dir() . '/guardia-mig-' . bin2hex(random_bytes(4));
        mkdir($dir);
        $this->tmpDirs[] = $dir;
        return $dir;
    }

    private function seedConsent(): int
    {
        $this->pdo->exec(
            "INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES (NOW(), 'v1', '"
            . str_repeat('a', 64) . "', '" . str_repeat('b', 64) . "')"
        );
        return (int) $this->pdo->lastInsertId();
    }

    private function insertQuote(string $publicId, int $consentId): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO quotes (public_id, created_at, kind, property, zones, cameras, level, estimate_cop, rules_version, municipio, name, email, phone, consent_id, status, purge_after) "
            . "VALUES (?, NOW(), 'cameras', 'casa', 'patio', 4, 'basico', 1000000, 'r1', 'Medellin', 'Ana', 'a@b.co', '3000000000', ?, 'received', CURDATE())"
        );
        $stmt->execute([$publicId, $consentId]);
    }

    public function testFirstRunAppliesAllAndSecondRunZero(): void
    {
        $this->assertSame(12, Migrator::run($this->pdo, self::MIGRATIONS));
        $this->assertSame(0, Migrator::run($this->pdo, self::MIGRATIONS));
        $this->assertSame(12, (int) $this->pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn());
    }

    public function testPriceTablesHoldASnapshotAndProtectItFromDeletionWhenQuoted(): void
    {
        Migrator::run($this->pdo, self::MIGRATIONS);
        $this->pdo->exec("INSERT INTO price_snapshots (created_at) VALUES (NOW())");
        $snap = (int) $this->pdo->lastInsertId();
        $this->pdo->exec("INSERT INTO price_items (snapshot_id, item_key, reference_cop, cost_cop, discount_pct, unit_cop)
            VALUES ($snap, 'camara_basico', 110000, 70000, 10, 99000)");
        $this->pdo->exec("INSERT INTO price_references (snapshot_id, item_key, price_cop, source)
            VALUES ($snap, 'camara_basico', 110000, 'https://tienda.example/x')");
        $this->insertQuote('ABCDEFGHJKLM', $this->seedConsent());
        $this->pdo->exec("UPDATE quotes SET snapshot_id = $snap");
        try {
            $this->pdo->exec("DELETE FROM price_snapshots WHERE id = $snap");
            $this->fail('Expected a foreign key violation');
        } catch (PDOException $e) {
            $this->assertSame(1451, $e->errorInfo[1]);
        }
    }

    public function testQuotesRejectsUnknownConsent(): void
    {
        Migrator::run($this->pdo, self::MIGRATIONS);
        try {
            $this->insertQuote('ABCDEFGHJKLM', 999999);
            $this->fail('Expected a foreign key violation');
        } catch (PDOException $e) {
            $this->assertSame('23000', $e->getCode());
            $this->assertSame(1452, $e->errorInfo[1]);
        }
    }

    public function testPublicIdMustBeUnique(): void
    {
        Migrator::run($this->pdo, self::MIGRATIONS);
        $consent = $this->seedConsent();
        $this->insertQuote('ABCDEFGHJKLM', $consent);
        try {
            $this->insertQuote('ABCDEFGHJKLM', $consent);
            $this->fail('Expected a duplicate key violation');
        } catch (PDOException $e) {
            $this->assertSame(1062, $e->errorInfo[1]);
        }
    }

    public function testChecksumTamperingIsDetected(): void
    {
        $dir = $this->tmpDir();
        file_put_contents("$dir/001_a.sql", 'CREATE TABLE a (id INT) ENGINE=InnoDB');
        $this->assertSame(1, Migrator::run($this->pdo, $dir));
        file_put_contents("$dir/001_a.sql", 'CREATE TABLE a (id BIGINT) ENGINE=InnoDB');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('001_a.sql');
        Migrator::run($this->pdo, $dir);
    }

    public function testBrokenMigrationStopsAndIsNotRecorded(): void
    {
        $dir = $this->tmpDir();
        file_put_contents("$dir/001_ok.sql", 'CREATE TABLE ok (id INT) ENGINE=InnoDB');
        file_put_contents("$dir/002_bad.sql", 'CREATE TABEL nope (id INT)');
        file_put_contents("$dir/003_later.sql", 'CREATE TABLE later (id INT) ENGINE=InnoDB');
        try {
            Migrator::run($this->pdo, $dir);
            $this->fail('Expected failure');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('002_bad.sql', $e->getMessage());
        }
        $names = $this->pdo->query('SELECT filename FROM schema_migrations ORDER BY filename')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame(['001_ok.sql'], $names);
        $tables = $this->pdo->query("SHOW TABLES LIKE 'later'")->fetchAll();
        $this->assertCount(0, $tables);
    }

    public function testMultiStatementFileIsRejectedAndNotRecorded(): void
    {
        $dir = $this->tmpDir();
        file_put_contents("$dir/001_multi.sql", 'CREATE TABLE a (id INT) ENGINE=InnoDB; CREATE TABEL b (id INT);');
        try {
            Migrator::run($this->pdo, $dir);
            $this->fail('Expected rejection');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('more than one statement', $e->getMessage());
        }
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn());
        $this->assertCount(0, $this->pdo->query("SHOW TABLES LIKE 'a'")->fetchAll());
    }

    public function testSemicolonsInCommentsAndStringsAreAllowed(): void
    {
        Migrator::assertSingleStatement("-- a; b\nCREATE TABLE t (c VARCHAR(5) DEFAULT 'x;y') /* ; */;\n", 'x.sql');
        $this->addToAssertionCount(1);
    }

    public function testDumpSqlRegistersMigrations(): void
    {
        $sql = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../../bin/dump-sql.php'));
        $this->assertStringContainsString('schema_migrations', $sql);
        $this->pdo->exec($sql);
        $this->assertSame(0, Migrator::run($this->pdo, self::MIGRATIONS));
        $this->assertCount(1, $this->pdo->query("SHOW TABLES LIKE 'quotes'")->fetchAll());
    }

    public function testMigrationsAreForwardOnly(): void
    {
        $files = glob(self::MIGRATIONS . '/*.sql') ?: [];
        $this->assertCount(12, $files);
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/\b(DROP|TRUNCATE)\b/i',
                (string) file_get_contents($file),
                basename($file)
            );
        }
    }

    public function testMigrateScriptHasCliGuard(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../bin/migrate.php');
        $this->assertStringContainsString("guardia_is_cli(PHP_SAPI)", $src);
        $this->assertStringContainsString("return \$sapi === 'cli'", $src);
    }
}
