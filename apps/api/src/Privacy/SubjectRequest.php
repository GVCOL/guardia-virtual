<?php

declare(strict_types=1);

namespace Guardia\Api\Privacy;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Data subject rights (access/export and deletion) by email.
 *
 * Every call leaves one privacy_log row holding only HMAC-SHA256(normalized email,
 * privacy_hash_secret), never the email. Rotating privacy_hash_secret makes old log rows
 * impossible to match against an email (the log stays valid as a count, not as a lookup).
 * Emails are compared by equality after trim + lowercase (never LIKE, so % and _ are literal).
 */
final class SubjectRequest
{
    public const MIN_SECRET = 32;

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public static function hash(string $email, string $secret): string
    {
        self::checkSecret($secret);
        return hash_hmac('sha256', self::normalize($email), $secret);
    }

    /** @return list<array<string, mixed>> every quote of that email, with its consent date and policy version */
    public static function export(PDO $pdo, string $email, string $hashSecret): array
    {
        $hash = self::hash($email, $hashSecret);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $pdo->prepare(
            'SELECT q.public_id, q.created_at, q.kind, q.property, q.zones, q.cameras, q.level, q.estimate_cop,'
            . ' q.municipio, q.name, q.email, q.phone, q.status, q.purge_after,'
            . ' c.created_at AS consent_created_at, c.policy_version AS consent_policy_version'
            . ' FROM quotes q JOIN consents c ON c.id = q.consent_id WHERE q.email = ? ORDER BY q.id'
        );
        $stmt->execute([self::normalize($email)]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        self::log($pdo, 'export', $hash, count($rows));
        return $rows;
    }

    /** @return int quotes deleted + consents deleted (all in one transaction with the log row) */
    public static function delete(PDO $pdo, string $email, string $hashSecret): int
    {
        $hash = self::hash($email, $hashSecret);
        $norm = self::normalize($email);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();
        try {
            $sel = $pdo->prepare('SELECT DISTINCT consent_id FROM quotes WHERE email = ? FOR UPDATE');
            $sel->execute([$norm]);
            $consentIds = array_map('intval', $sel->fetchAll(PDO::FETCH_COLUMN));
            $del = $pdo->prepare('DELETE FROM quotes WHERE email = ?');
            $del->execute([$norm]);
            $total = $del->rowCount();
            // Scoped to the consents of the deleted quotes (not "all orphans"): a subject request
            // must not silently do the retention job's work on unrelated rows. Consents still
            // referenced by another quote are kept by the NOT EXISTS guard.
            if ($consentIds !== []) {
                $in = implode(',', array_fill(0, count($consentIds), '?'));
                $cd = $pdo->prepare(
                    "DELETE FROM consents WHERE id IN ($in)"
                    . ' AND NOT EXISTS (SELECT 1 FROM quotes q WHERE q.consent_id = consents.id)'
                );
                $cd->execute($consentIds);
                $total += $cd->rowCount();
            }
            self::log($pdo, 'delete', $hash, $total);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $total;
    }

    private static function log(PDO $pdo, string $action, string $hash, int $rows): void
    {
        $pdo->prepare('INSERT INTO privacy_log (created_at, action, email_hash, rows_affected) VALUES (?, ?, ?, ?)')
            ->execute([(new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'), $action, $hash, $rows]);
    }

    private static function checkSecret(string $secret): void
    {
        if (strlen($secret) < self::MIN_SECRET) {
            throw new InvalidArgumentException('privacy_hash_secret too short');
        }
    }
}
