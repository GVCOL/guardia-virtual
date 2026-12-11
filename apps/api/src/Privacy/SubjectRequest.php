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
 * Matching also relies on the column collation utf8mb4_unicode_ci, which is case- and accent-insensitive
 * (so "josé@x.com" also matches "jose@x.com"); the Validator currently accepts only ASCII emails.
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

    /** @return array{quotes: int, consents: int} what delete() would remove; read-only, no log row */
    public static function preview(PDO $pdo, string $email, string $hashSecret): array
    {
        self::checkSecret($hashSecret);
        $norm = self::normalize($email);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $q = $pdo->prepare('SELECT COUNT(*) FROM quotes WHERE email = ?');
        $q->execute([$norm]);
        $c = $pdo->prepare(
            'SELECT COUNT(DISTINCT q.consent_id) FROM quotes q WHERE q.email = ?'
            . ' AND NOT EXISTS (SELECT 1 FROM quotes o WHERE o.consent_id = q.consent_id AND o.email <> ?)'
        );
        $c->execute([$norm, $norm]);
        return ['quotes' => (int) $q->fetchColumn(), 'consents' => (int) $c->fetchColumn()];
    }

    /**
     * Same as export() but returns the JSON text; the log row is written only after encoding succeeded.
     * $depth exists so tests can force an encoding failure.
     */
    public static function exportJson(PDO $pdo, string $email, string $hashSecret, int $depth = 512): string
    {
        return self::doExport($pdo, $email, $hashSecret, $depth)[1];
    }

    /** @return list<array<string, mixed>> every quote of that email, with its consent date and policy version */
    public static function export(PDO $pdo, string $email, string $hashSecret): array
    {
        return self::doExport($pdo, $email, $hashSecret, 512)[0];
    }

    /** @return array{0: list<array<string, mixed>>, 1: string} */
    private static function doExport(PDO $pdo, string $email, string $hashSecret, int $depth): array
    {
        $hash = self::hash($email, $hashSecret);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt = $pdo->prepare(
            'SELECT q.public_id, q.created_at, q.kind, q.property, q.zones, q.cameras, q.level, q.estimate_cop,'
            . ' q.municipio, q.name, q.email, q.phone, q.status, q.follow_up, q.admin_note, q.purge_after,'
            . ' c.created_at AS consent_created_at, c.policy_version AS consent_policy_version'
            . ' FROM quotes q JOIN consents c ON c.id = q.consent_id WHERE q.email = ? ORDER BY q.id'
        );
        $stmt->execute([self::normalize($email)]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR, $depth);
        self::log($pdo, 'export', $hash, count($rows));
        return [$rows, $json];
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
