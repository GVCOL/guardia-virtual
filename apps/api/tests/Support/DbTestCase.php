<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

use Guardia\Api\Db\Migrator;
use PDO;
use PHPUnit\Framework\TestCase;

/** Creates a throwaway guardia_test_* database with all migrations applied. */
abstract class DbTestCase extends TestCase
{
    protected PDO $pdo;
    private ?PDO $admin = null;
    private string $dbName = '';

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
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false];
        $this->admin = new PDO($serverDsn, $user, $pass, $opts);
        $this->dbName = 'guardia_test_' . bin2hex(random_bytes(6));
        $this->admin->exec("CREATE DATABASE `{$this->dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->pdo = $this->connect($serverDsn . ';dbname=' . $this->dbName, $user, $pass, $opts);
        Migrator::run($this->pdo, __DIR__ . '/../../migrations');
    }

    /** Subclasses may return a PDO subclass (doubles). */
    protected function connect(string $dsn, string $user, string $pass, array $opts): PDO
    {
        return new PDO($dsn, $user, $pass, $opts);
    }

    protected function tearDown(): void
    {
        if ($this->admin !== null && $this->dbName !== '') {
            $this->admin->exec("DROP DATABASE IF EXISTS `{$this->dbName}`");
        }
    }

    protected function rows(string $table): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }
}
