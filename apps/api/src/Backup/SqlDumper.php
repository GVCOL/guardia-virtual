<?php

declare(strict_types=1);

namespace Guardia\Api\Backup;

use Closure;
use PDO;

/**
 * Logical dump of ONE database (tables only) using PDO, for hosts without mysqldump.
 * Consistent snapshot (InnoDB), streamed to a sink: the plaintext is never accumulated
 * beyond one INSERT batch and never written to disk by this class.
 */
final class SqlDumper
{
    private const ROWS_PER_INSERT = 200;

    /** @param Closure(string): void $sink */
    public static function dump(PDO $pdo, Closure $sink): void
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
        sort($tables, SORT_STRING);
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        try {
            $sink("-- Guardia Virtual logical dump\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
            foreach ($tables as $table) {
                $q = '`' . str_replace('`', '``', (string) $table) . '`';
                $create = $pdo->query("SHOW CREATE TABLE $q")->fetch(PDO::FETCH_NUM);
                $sink("DROP TABLE IF EXISTS $q;\n" . $create[1] . ";\n\n");
                self::rows($pdo, $q, $sink);
            }
            $sink("SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            $pdo->exec('ROLLBACK');
        }
    }

    /** @param Closure(string): void $sink */
    private static function rows(PDO $pdo, string $q, Closure $sink): void
    {
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false); // stream rows, do not load the table in memory
        $all = $pdo->query("SELECT * FROM $q");
        $batch = [];
        while (($row = $all->fetch(PDO::FETCH_NUM)) !== false) {
            $vals = [];
            foreach ($row as $v) {
                $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
            }
            $batch[] = '(' . implode(',', $vals) . ')';
            if (count($batch) >= self::ROWS_PER_INSERT) {
                $sink("INSERT INTO $q VALUES " . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        $all->closeCursor();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        if ($batch !== []) {
            $sink("INSERT INTO $q VALUES " . implode(",\n", $batch) . ";\n");
        }
        $sink("\n");
    }
}
