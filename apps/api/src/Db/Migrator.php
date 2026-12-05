<?php

declare(strict_types=1);

namespace Guardia\Api\Db;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Forward-only SQL migration runner.
 *
 * MySQL/MariaDB DDL auto-commits, so a file cannot be rolled back as a unit:
 * a migration is recorded in schema_migrations only after it ran fully.
 * Keep each file to a single statement (or idempotent statements).
 */
final class Migrator
{
    public static function run(PDO $pdo, string $dir): int
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations ('
            . 'filename VARCHAR(190) NOT NULL, '
            . 'checksum CHAR(64) NOT NULL, '
            . 'applied_at DATETIME NOT NULL, '
            . 'PRIMARY KEY (filename)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $applied = [];
        foreach ($pdo->query('SELECT filename, checksum FROM schema_migrations') as $row) {
            $applied[$row['filename']] = $row['checksum'];
        }

        $files = glob(rtrim($dir, '/') . '/*.sql');
        if ($files === false) {
            throw new RuntimeException("Cannot read migrations directory: $dir");
        }
        sort($files, SORT_STRING);

        $count = 0;
        foreach ($files as $file) {
            $name = basename($file);
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException("Cannot read migration: $name");
            }
            $checksum = hash('sha256', $sql);

            if (isset($applied[$name])) {
                if ($applied[$name] !== $checksum) {
                    throw new RuntimeException(
                        "Migration $name was modified after being applied (checksum mismatch). "
                        . 'Never edit applied migrations; add a new one instead.'
                    );
                }
                continue;
            }

            try {
                $pdo->exec($sql);
            } catch (Throwable $e) {
                throw new RuntimeException(
                    "Migration $name failed and was not recorded: " . $e->getMessage(),
                    0,
                    $e
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO schema_migrations (filename, checksum, applied_at) VALUES (?, ?, UTC_TIMESTAMP())'
            );
            $stmt->execute([$name, $checksum]);
            $count++;
        }

        return $count;
    }
}
