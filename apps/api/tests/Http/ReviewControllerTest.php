<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Http\RateLimiter;
use Guardia\Api\Http\ReviewController;
use Guardia\Api\Log\Logger;
use Guardia\Api\Repo\ReviewRepository;
use Guardia\Api\Retention\Purger;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\FakeTurnstile;

final class ReviewControllerTest extends DbTestCase
{
    private const SHA = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private FakeTurnstile $turnstile;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->turnstile = new FakeTurnstile();
        $this->now = new DateTimeImmutable('2026-12-05 10:30:00', new DateTimeZone('UTC'));
    }

    private function controller(int $limit = 3): ReviewController
    {
        $n = 0;
        return new ReviewController(
            repo: new ReviewRepository($this->pdo),
            turnstile: $this->turnstile,
            rateLimiter: new RateLimiter($this->pdo, $limit, 0),
            clock: fn () => $this->now,
            idGenerator: static function () use (&$n): string {
                return 'R' . str_pad((string) ++$n, 11, 'x', STR_PAD_LEFT);
            },
            policyVersions: ['2026-12' => self::SHA],
            ipHashSecret: 'test-secret-test-secret-test-secret-123',
            logger: new Logger(static function (string $l): void {
            }),
        );
    }

    private function body(array $over = []): array
    {
        return array_replace([
            'author' => 'Ana Pérez', 'detail' => 'Barrio El Poblado', 'category' => 'hogar', 'rating' => 5,
            'text' => 'Instalaron todo en un día y quedó muy bien.',
            'consent' => ['accepted' => true, 'policyVersion' => '2026-12'],
            'turnstileToken' => 'tok', 'website' => '',
        ], $over);
    }

    private function tableRows(string $table): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }

    public function testValidReviewIsStoredAsPendingWithConsent(): void
    {
        $r = $this->controller()->handle($this->body(), '203.0.113.5');
        self::assertSame(201, $r['status']);
        self::assertSame(1, $this->tableRows('reviews'));
        self::assertSame(1, $this->tableRows('consents'));
        $row = $this->pdo->query('SELECT status, purge_after, rating FROM reviews')->fetch();
        self::assertSame('pending', $row['status']);
        self::assertSame('2027-12-05', $row['purge_after']);
        self::assertSame(5, (int) $row['rating']);
    }

    public function testInvalidFieldsAreReportedAndNothingIsStored(): void
    {
        $r = $this->controller()->handle($this->body(['rating' => 6, 'text' => 'corto', 'category' => 'x', 'consent' => ['accepted' => false]]), '203.0.113.5');
        self::assertSame(422, $r['status']);
        self::assertEqualsCanonicalizing(['rating', 'text', 'category', 'consent'], array_keys($r['body']['errors']));
        self::assertSame(0, $this->tableRows('reviews'));
        self::assertSame(0, $this->turnstile->calls);
    }

    public function testRatingMustBeAnIntegerNotAString(): void
    {
        $r = $this->controller()->handle($this->body(['rating' => '5']), '203.0.113.5');
        self::assertSame(422, $r['status']);
        self::assertArrayHasKey('rating', $r['body']['errors']);
    }

    public function testFailedTurnstileStoresNothing(): void
    {
        $this->turnstile->result = false;
        $r = $this->controller()->handle($this->body(), '203.0.113.5');
        self::assertSame(422, $r['status']);
        self::assertArrayHasKey('turnstileToken', $r['body']['errors']);
        self::assertSame(0, $this->tableRows('reviews'));
    }

    public function testHoneypotLooksLikeSuccessButStoresNothing(): void
    {
        $r = $this->controller()->handle($this->body(['website' => 'http://spam']), '203.0.113.5');
        self::assertSame(200, $r['status']);
        self::assertSame(0, $this->tableRows('reviews'));
    }

    public function testFourthReviewInAnHourIsRateLimited(): void
    {
        $c = $this->controller();
        foreach ([201, 201, 201, 429] as $expected) {
            self::assertSame($expected, $c->handle($this->body(), '203.0.113.5')['status']);
        }
    }

    public function testModerationPublishesOnlyPendingAndKeepsPublishedOutOfThePurge(): void
    {
        $c = $this->controller();
        $id1 = $c->handle($this->body(), '203.0.113.5')['body']['reviewId'];
        $id2 = $c->handle($this->body(['author' => 'Luis']), '203.0.113.6')['body']['reviewId'];
        $repo = new ReviewRepository($this->pdo);
        self::assertTrue($repo->moderate($id1, true, $this->now));
        self::assertFalse($repo->moderate($id1, false, $this->now), 'only pending reviews can be moderated');
        self::assertTrue($repo->moderate($id2, false, $this->now));
        self::assertSame(['Ana Pérez'], array_column($repo->list('published'), 'author'));

        // A year and a day later: the rejected one and its consent are gone, the published one stays.
        $later = new DateTimeImmutable('2027-12-06', new DateTimeZone('UTC'));
        Purger::run($this->pdo, $later);
        self::assertSame(1, $this->tableRows('reviews'));
        self::assertSame(1, $this->tableRows('consents'));
        self::assertSame('published', $this->pdo->query('SELECT status FROM reviews')->fetchColumn());
    }
}
