<?php

declare(strict_types=1);

namespace Guardia\Api\Repo;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use RuntimeException;

final class QuoteRepository
{
    private const MAX_ID_ATTEMPTS = 4;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Retention date: same calendar day one year later. PHP's '+1 year' overflows
     * Feb 29 into Mar 1 (a day later than 12 months); we clamp to Feb 28 so data
     * is never kept longer than the policy states.
     */
    public static function purgeAfter(DateTimeImmutable $created): string
    {
        $d = $created->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0);
        $p = $d->modify('+1 year');
        if ($p->format('m') !== $d->format('m')) {
            $p = $p->modify('last day of previous month');
        }
        return $p->format('Y-m-d');
    }

    /**
     * Inserts consent + quote atomically.
     *
     * @param array{policyVersion: string, policySha256: string, ipHash: string} $consent
     * @param array<string, mixed> $q kind, property, zones(list), cameras, level, estimateCop, rulesVersion, municipio, name, email, phone
     * @param Closure(): string $newId
     * @return string public_id
     */
    public function create(array $consent, array $q, ?int $snapshotId, DateTimeImmutable $now, Closure $newId): string
    {
        $createdAt = $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES (?, ?, ?, ?)'
            )->execute([$createdAt, $consent['policyVersion'], $consent['policySha256'], $consent['ipHash']]);
            $consentId = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                "INSERT INTO quotes (public_id, created_at, kind, property, zones, cameras, level, estimate_cop,
                    rules_version, municipio, name, email, phone, consent_id, status, purge_after, snapshot_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'received', ?, ?)"
            );
            for ($attempt = 1;; $attempt++) {
                $publicId = $newId();
                try {
                    $stmt->execute([
                        $publicId, $createdAt, $q['kind'], $q['property'], implode(',', $q['zones']), $q['cameras'],
                        $q['level'], $q['estimateCop'], $q['rulesVersion'], $q['municipio'], $q['name'],
                        $q['email'], $q['phone'], $consentId, self::purgeAfter($now), $snapshotId,
                    ]);
                    break;
                } catch (PDOException $e) {
                    $dup = ($e->errorInfo[1] ?? 0) === 1062;
                    if (!$dup || $attempt >= self::MAX_ID_ATTEMPTS) {
                        throw $e;
                    }
                }
            }
            $this->pdo->commit();
            return $publicId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // Drop the driver message: it may contain row values (personal data).
            throw new RuntimeException('quote_store_failed');
        }
    }

    /** Guarded: only a freshly received quote can move to notified/mail_failed. */
    public function markMailStatus(string $publicId, bool $notified): bool
    {
        $stmt = $this->pdo->prepare("UPDATE quotes SET status = ? WHERE public_id = ? AND status = 'received'");
        $stmt->execute([$notified ? 'notified' : 'mail_failed', $publicId]);
        return $stmt->rowCount() === 1;
    }
}
