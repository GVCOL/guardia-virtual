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
    public const SCHEMA_DDL = 'CREATE TABLE IF NOT EXISTS schema_migrations ('
        . 'filename VARCHAR(190) NOT NULL, '
        . 'checksum CHAR(64) NOT NULL, '
        . 'applied_at DATETIME NOT NULL, '
        . 'PRIMARY KEY (filename)'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    /**
     * Throws unless the SQL holds exactly one statement. Ignores semicolons inside
     * string literals, quoted identifiers and comments; allows one trailing ';'.
     */
    public static function assertSingleStatement(string $sql, string $name): void
    {
        $len = strlen($sql);
        $semis = 0;
        $content = false; // real content seen after the last ';'
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            $n = $sql[$i + 1] ?? '';
            if ($c === '-' && $n === '-' && (($sql[$i + 2] ?? ' ') === ' ' || ($sql[$i + 2] ?? '') === "\n" || ($sql[$i + 2] ?? '') === "\t")
                || $c === '#') {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $len : $end;
            } elseif ($c === '/' && $n === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $len : $end + 1;
            } elseif ($c === "'" || $c === '"' || $c === '`') {
                if ($semis > 0) {
                    $content = true;
                }
                for ($i++; $i < $len; $i++) {
                    if ($sql[$i] === '\\' && $c !== '`') {
                        $i++;
                    } elseif ($sql[$i] === $c) {
                        if (($sql[$i + 1] ?? '') === $c) {
                            $i++;
                        } else {
                            break;
                        }
                    }
                }
            } elseif ($c === ';') {
                $semis++;
            } elseif (!ctype_space($c) && $semis > 0) {
                $content = true;
            }
        }
        if ($semis > 1 || ($semis === 1 && $content)) {
            throw new RuntimeException(
                "Migration $name has more than one statement; use one statement per file."
            );
        }
    }

    public static function run(PDO $pdo, string $dir): int
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec(self::SCHEMA_DDL);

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
                self::assertSingleStatement($sql, $name);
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
