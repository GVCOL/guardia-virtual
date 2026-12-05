<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Retention;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Retention\Purger;
use Guardia\Api\Tests\Support\DbTestCase;
use PDO;
use PDOStatement;
use RuntimeException;

final class PurgerTest extends DbTestCase
{
    protected function connect(string $dsn, string $user, string $pass, array $opts): PDO
    {
        return new class ($dsn, $user, $pass, $opts) extends PDO {
            public bool $failOnConsents = false;

            public function prepare(string $query, array $options = []): PDOStatement|false
            {
                if ($this->failOnConsents && str_contains($query, 'DELETE FROM consents')) {
                    throw new RuntimeException('boom');
                }
                return parent::prepare($query, $options);
            }
        };
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-05', new DateTimeZone('UTC'));
    }

    private function consent(): int
    {
        $this->pdo->exec("INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES ('2026-01-01 00:00:00', '2026-12', '" . str_repeat('a', 64) . "', '" . str_repeat('b', 64) . "')");
        return (int) $this->pdo->lastInsertId();
    }

    private function quote(int $consentId, string $purgeAfter, ?string $publicId = null): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO quotes (public_id, created_at, kind, property, zones, cameras, level, estimate_cop, rules_version, municipio, name, email, phone, consent_id, purge_after)"
            . " VALUES (?, '2026-01-01 00:00:00', 'cameras', 'casa', 'patio', 2, 'estandar', 1000, 'v1', 'Medellin', 'Test', 't@example.com', '3000000000', ?, ?)"
        );
        $stmt->execute([$publicId ?? bin2hex(random_bytes(6)), $consentId, $purgeAfter]);
    }

    /** @return list<string> */
    private function purgeDates(): array
    {
        return $this->pdo->query('SELECT purge_after FROM quotes ORDER BY purge_after')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function testDeletesOnlyStrictlyExpiredQuotesAndTheirOrphanConsents(): void
    {
        $this->quote($this->consent(), '2026-12-04');
        $this->quote($this->consent(), '2026-12-05');
        $this->quote($this->consent(), '2026-12-06');

        self::assertSame(2, Purger::run($this->pdo, $this->today())); // 1 quote + its consent
        self::assertSame(['2026-12-05', '2026-12-06'], $this->purgeDates());
        self::assertSame(2, $this->rows('consents'));
    }

    public function testDeletesConsentWithoutQuotes(): void
    {
        $this->consent();
        self::assertSame(1, Purger::run($this->pdo, $this->today()));
        self::assertSame(0, $this->rows('consents'));
    }

    public function testNeverDeletesConsentReferencedByLiveQuote(): void
    {
        $shared = $this->consent();
        $this->quote($shared, '2026-12-04'); // expired
        $this->quote($shared, '2027-01-01'); // live, same consent
        self::assertSame(1, Purger::run($this->pdo, $this->today()));
        self::assertSame(1, $this->rows('quotes'));
        self::assertSame(1, $this->rows('consents'));
    }

    public function testBatchingHandlesMoreRowsThanTheBatchSize(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->quote($this->consent(), '2026-01-01');
        }
        $this->quote($this->consent(), '2027-01-01');
        self::assertSame(14, Purger::run($this->pdo, $this->today(), 3));
        self::assertSame(1, $this->rows('quotes'));
        self::assertSame(1, $this->rows('consents'));
    }

    public function testRollsBackEverythingWhenAStepFails(): void
    {
        $this->quote($this->consent(), '2026-12-04');
        $failing = $this->pdo;
        $failing->failOnConsents = true;
        try {
            Purger::run($failing, $this->today());
            self::fail('Expected exception');
        } catch (RuntimeException $e) {
            self::assertSame('boom', $e->getMessage());
        }
        self::assertSame(1, $this->rows('quotes'));
        self::assertSame(1, $this->rows('consents'));
    }

    public function testSecondRunIsIdempotent(): void
    {
        $this->quote($this->consent(), '2026-12-04');
        self::assertSame(2, Purger::run($this->pdo, $this->today()));
        self::assertSame(0, Purger::run($this->pdo, $this->today()));
    }

    public function testPurgesOnlyOldRateLimitWindows(): void
    {
        $this->pdo->exec("INSERT INTO rate_limits (key_hash, window_start, hits) VALUES ('" . str_repeat('c', 64) . "', '2026-12-02 10:00:00', 1), ('" . str_repeat('c', 64) . "', '2026-12-04 10:00:00', 1)");
        $now = new DateTimeImmutable('2026-12-05 12:00:00', new DateTimeZone('UTC'));
        self::assertSame(1, Purger::purgeRateLimits($this->pdo, $now));
        self::assertSame(1, $this->rows('rate_limits'));
    }
}
