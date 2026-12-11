<?php

declare(strict_types=1);

namespace Guardia\Api\Repo;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Customer reviews. Pending and rejected rows carry purge_after (one year / next purge run); a
 * published row has purge_after NULL and stays until its author asks for deletion.
 */
final class ReviewRepository
{
    private const MAX_ID_ATTEMPTS = 4;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Inserts consent + review atomically.
     *
     * @param array{policyVersion: string, policySha256: string, ipHash: string} $consent
     * @param array{author: string, detail: ?string, category: string, rating: int, text: string} $r
     * @param Closure(): string $newId
     * @return string public_id
     */
    public function create(array $consent, array $r, DateTimeImmutable $now, Closure $newId): string
    {
        $createdAt = $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES (?, ?, ?, ?)'
            )->execute([$createdAt, $consent['policyVersion'], $consent['policySha256'], $consent['ipHash']]);
            $consentId = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                "INSERT INTO reviews (public_id, created_at, author, detail, category, rating, body, consent_id, status, purge_after)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
            );
            for ($attempt = 1;; $attempt++) {
                $publicId = $newId();
                try {
                    $stmt->execute([
                        $publicId, $createdAt, $r['author'], $r['detail'], $r['category'], $r['rating'], $r['text'],
                        $consentId, QuoteRepository::purgeAfter($now),
                    ]);
                    break;
                } catch (PDOException $e) {
                    if (($e->errorInfo[1] ?? 0) !== 1062 || $attempt >= self::MAX_ID_ATTEMPTS) {
                        throw $e;
                    }
                }
            }
            $this->pdo->commit();
            return $publicId;
        } catch (\Throwable) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // Drop the driver message: it may contain row values (personal data).
            throw new RuntimeException('review_store_failed');
        }
    }

    /**
     * Newest first.
     *
     * @return list<array{public_id: string, created_at: string, author: string, detail: ?string, category: string, rating: int, body: string, status: string}>
     */
    public function list(string $status, int $limit = 200): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT public_id, created_at, author, detail, category, rating, body, status FROM reviews
             WHERE status = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute([$status]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['rating'] = (int) $row['rating'];
        }
        return $rows;
    }

    /** Moves a PENDING review to published or rejected. False when it was not pending. */
    public function moderate(string $publicId, bool $publish, DateTimeImmutable $now): bool
    {
        $purge = $publish ? null : $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
        $stmt = $this->pdo->prepare(
            "UPDATE reviews SET status = ?, purge_after = ? WHERE public_id = ? AND status = 'pending'"
        );
        $stmt->execute([$publish ? 'published' : 'rejected', $purge, $publicId]);
        return $stmt->rowCount() === 1;
    }
}
