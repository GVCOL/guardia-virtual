<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

use PDO;

/** Inserts quote rows directly (with their consent) for the admin tests. */
final class QuoteFixtures
{
    private static int $n = 0;

    /** @param array<string, mixed> $over */
    public static function insert(PDO $pdo, array $over = []): string
    {
        $pdo->exec("INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES ('2026-12-01 00:00:00', '2026-12', '" . str_repeat('a', 64) . "', '" . str_repeat('b', 64) . "')");
        $consent = (int) $pdo->lastInsertId();
        self::$n++;
        $row = $over + [
            'public_id' => substr('Q' . str_pad((string) self::$n, 11, '0', STR_PAD_LEFT), 0, 12),
            'created_at' => sprintf('2026-12-01 %02d:%02d:00', intdiv(self::$n % 1440, 60), self::$n % 60),
            'kind' => 'cameras', 'property' => 'casa', 'zones' => 'patio', 'cameras' => 2, 'level' => 'estandar',
            'estimate_cop' => 1000000, 'rules_version' => 'v1', 'municipio' => 'Medellín', 'name' => 'Cliente',
            'email' => 'cliente@example.com', 'phone' => '3001234567', 'status' => 'notified', 'purge_after' => '2027-12-01',
        ];
        $row['consent_id'] = $consent;
        $cols = array_keys($row);
        $stmt = $pdo->prepare('INSERT INTO quotes (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');
        $stmt->execute(array_values($row));
        return (string) $row['public_id'];
    }
}
