<?php

declare(strict_types=1);

namespace Guardia\Api\Retention;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Retention purge. Deletes expired quotes and non-published reviews (purge_after strictly before
 * today), then consents left without any quote or review, in bounded batches inside ONE
 * transaction: any failure rolls everything back.
 */
final class Purger
{
    public const BATCH = 500;
    public const RATE_LIMIT_DAYS = 2;

    /** @return int quotes + reviews + consents deleted */
    public static function run(PDO $pdo, DateTimeImmutable $today, int $batch = self::BATCH): int
    {
        if ($batch < 1) {
            throw new InvalidArgumentException('Batch size must be positive');
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $quotes = $pdo->prepare('DELETE FROM quotes WHERE purge_after < ? LIMIT ' . $batch);
        $reviews = $pdo->prepare('DELETE FROM reviews WHERE purge_after IS NOT NULL AND purge_after < ? LIMIT ' . $batch);
        $consents = $pdo->prepare(
            'DELETE FROM consents WHERE NOT EXISTS (SELECT 1 FROM quotes q WHERE q.consent_id = consents.id)'
            . ' AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.consent_id = consents.id) LIMIT ' . $batch
        );
        $total = 0;
        $pdo->beginTransaction();
        try {
            do { // quotes first: consents are referenced by quotes (FK)
                $quotes->execute([$today->format('Y-m-d')]);
                $n = $quotes->rowCount();
                $total += $n;
            } while ($n >= $batch);
            do {
                $reviews->execute([$today->format('Y-m-d')]);
                $n = $reviews->rowCount();
                $total += $n;
            } while ($n >= $batch);
            do {
                $consents->execute();
                $n = $consents->rowCount();
                $total += $n;
            } while ($n >= $batch);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $total;
    }

    /** Deletes rate_limits windows older than RATE_LIMIT_DAYS days; returns rows deleted. */
    public static function purgeRateLimits(PDO $pdo, DateTimeImmutable $now, int $batch = self::BATCH): int
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $cutoff = $now->setTimezone(new DateTimeZone('UTC'))->modify('-' . self::RATE_LIMIT_DAYS . ' days')->format('Y-m-d H:i:s');
        $stmt = $pdo->prepare('DELETE FROM rate_limits WHERE window_start < ? LIMIT ' . $batch);
        $total = 0;
        do {
            $stmt->execute([$cutoff]);
            $n = $stmt->rowCount();
            $total += $n;
        } while ($n >= $batch);
        return $total;
    }
}
