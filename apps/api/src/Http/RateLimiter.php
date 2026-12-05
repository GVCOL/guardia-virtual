<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

/** Fixed-window limiter (UTC hour) backed by the rate_limits table. */
final class RateLimiter
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly int $limit = 5,
        private readonly int $purgeOneIn = 50,
    ) {
    }

    /** Registers one hit and returns true while the key is within the limit. */
    public function hit(string $keyHash, DateTimeImmutable $now): bool
    {
        $utc = $now->setTimezone(new DateTimeZone('UTC'));
        $window = $utc->format('Y-m-d H:00:00');
        // hits is SMALLINT: saturate instead of overflowing.
        $up = $this->pdo->prepare(
            'INSERT INTO rate_limits (key_hash, window_start, hits) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE hits = LEAST(hits + 1, 60000)'
        );
        $up->execute([$keyHash, $window]);
        $sel = $this->pdo->prepare('SELECT hits FROM rate_limits WHERE key_hash = ? AND window_start = ?');
        $sel->execute([$keyHash, $window]);
        $hits = (int) $sel->fetchColumn();

        if ($this->purgeOneIn > 0 && random_int(1, $this->purgeOneIn) === 1) {
            $del = $this->pdo->prepare('DELETE FROM rate_limits WHERE window_start < ? LIMIT 100');
            $del->execute([$utc->modify('-2 days')->format('Y-m-d H:i:s')]);
        }
        return $hits <= $this->limit;
    }
}
