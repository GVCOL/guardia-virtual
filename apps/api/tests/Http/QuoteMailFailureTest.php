<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Http\QuoteController;
use Guardia\Api\Http\RateLimiter;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\MailQuoteNotifier;
use Guardia\Api\Mail\QuoteMailBuilder;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\PriceBook;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\PriceFixtures;
use Guardia\Api\Pricing\Rules;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\FakeMailer;
use Guardia\Api\Tests\Support\FakeTurnstile;
use Guardia\Api\Tests\Support\Paths;

final class QuoteMailFailureTest extends DbTestCase
{
    private const SHA = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    /** @var list<string> */
    private array $logs = [];

    private function dispatch(FakeMailer $mailer, ?\Closure $clock = null, ?\Closure $pdf = null): array
    {
        $this->logs = [];
        $logger = new Logger(function (string $l): void {
            $this->logs[] = $l;
        });
        $builder = new QuoteMailBuilder('https://example.com', 'Guardia Virtual', null,
            ['owner@example.com'], 'owner@example.com', __DIR__ . '/../../templates');
        PriceFixtures::seed($this->pdo);
        $controller = new QuoteController(
            pdo: $this->pdo,
            estimator: CameraEstimator::estimate(...),
            rules: Rules::load(Paths::RULES),
            priceBook: new PriceBook(new PriceRepository($this->pdo), 3),
            municipios: json_decode((string) file_get_contents(Paths::MUNICIPIOS), true, 512, JSON_THROW_ON_ERROR),
            turnstile: new FakeTurnstile(),
            rateLimiter: new RateLimiter($this->pdo, 5),
            clock: fn () => new DateTimeImmutable('2026-12-05 10:30:00', new DateTimeZone('UTC')),
            idGenerator: static fn (): string => 'ABCDEFGH2345',
            policyVersions: ['2026-12' => self::SHA],
            ipHashSecret: 'test-secret-test-secret-test-secret-123',
            logger: $logger,
            notifier: new MailQuoteNotifier($mailer, $builder, $logger, $clock, $pdf),
        );
        return $controller->handle([
            'kind' => 'cameras',
            'details' => ['property' => 'casa', 'zones' => ['patio', 'entrada'], 'cameras' => 3, 'level' => 'estandar'],
            'municipio' => 'Medellín',
            'contact' => ['name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '300 123 4567'],
            'consent' => ['accepted' => true, 'policyVersion' => '2026-12'],
            'turnstileToken' => 'tok',
            'website' => '',
        ], '203.0.113.9');
    }

    private function quoteStatus(): string
    {
        return (string) $this->pdo->query('SELECT status FROM quotes')->fetchColumn();
    }

    private function assertLogsClean(): void
    {
        $dump = implode("\n", $this->logs);
        foreach (['ana@example.com', 'owner@example.com', '3001234567', 'Ana', 'Pérez', '300 123'] as $pii) {
            $this->assertStringNotContainsString($pii, $dump);
        }
    }

    public function testPdfRenderFailureStillStoresQuoteAnd201AndSendsMailWithoutAttachment(): void
    {
        $mailer = new FakeMailer([true]);
        $r = $this->dispatch($mailer, null, static function (): string {
            throw new \RuntimeException('render failed for ana@example.com');
        });
        $this->assertSame(201, $r['status']);
        $this->assertTrue($r['body']['ok']);
        $this->assertSame('notified', $this->quoteStatus());
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn());
        $this->assertNotEmpty($mailer->sent);
        foreach ($mailer->sent as $m) {
            $this->assertSame([], $m->attachments);
        }
        $this->assertStringContainsString('pdf_render_failed id=ABCDEFGH2345', implode("\n", $this->logs));
        $this->assertLogsClean();
    }

    public function testBothSentMarksNotified(): void
    {
        $mailer = new FakeMailer([true]);
        $r = $this->dispatch($mailer);
        $this->assertSame(201, $r['status']);
        $this->assertTrue($r['body']['notified']);
        $this->assertSame('notified', $this->quoteStatus());
        $this->assertCount(2, $mailer->sent);
        $this->assertSame(['owner@example.com'], $mailer->sent[0]->to);
        $this->assertSame(['ana@example.com'], $mailer->sent[1]->to);
        $this->assertSame(1, $mailer->closed);
    }

    public function testAllFailMarksMailFailedAndLogsOnlyCodes(): void
    {
        $mailer = new FakeMailer([false]);
        $r = $this->dispatch($mailer);
        $this->assertSame(201, $r['status']);
        $this->assertFalse($r['body']['notified']);
        $this->assertSame('mail_failed', $this->quoteStatus());
        $this->assertCount(2, $mailer->sent);
        $this->assertSame(['guardia: mail_owner_failed id=ABCDEFGH2345', 'guardia: mail_client_failed id=ABCDEFGH2345'], $this->logs);
        $this->assertLogsClean();
    }

    public function testOwnerFailureStillAttemptsBothAndMarksFailed(): void
    {
        $mailer = new FakeMailer([false, true]);
        $r = $this->dispatch($mailer);
        $this->assertFalse($r['body']['notified']);
        $this->assertSame('mail_failed', $this->quoteStatus());
        $this->assertCount(2, $mailer->sent);
        $this->assertSame(['guardia: mail_owner_failed id=ABCDEFGH2345'], $this->logs);
        $this->assertLogsClean();
    }

    public function testClientFailureAfterOwnersSentMarksFailed(): void
    {
        $mailer = new FakeMailer([true, false]);
        $r = $this->dispatch($mailer);
        $this->assertFalse($r['body']['notified']);
        $this->assertCount(2, $mailer->sent);
        $this->assertSame('mail_failed', $this->quoteStatus());
    }

    public function testConnectionFailureSkipsSecondAttempt(): void
    {
        $mailer = new FakeMailer([false]);
        $mailer->connectionFailure = true;
        $r = $this->dispatch($mailer);
        $this->assertSame(201, $r['status']);
        $this->assertFalse($r['body']['notified']);
        $this->assertSame('mail_failed', $this->quoteStatus());
        $this->assertCount(1, $mailer->sent);
        $this->assertContains('guardia: mail_deadline_exceeded id=ABCDEFGH2345', $this->logs);
        $this->assertContains('guardia: mail_client_failed id=ABCDEFGH2345', $this->logs);
        $this->assertLogsClean();
    }

    public function testSlowFirstFailureSkipsSecondAttempt(): void
    {
        $t = [0.0, 13.0];
        $mailer = new FakeMailer([false]);
        $r = $this->dispatch($mailer, static function () use (&$t): float {
            return count($t) > 1 ? array_shift($t) : $t[0];
        });
        $this->assertFalse($r['body']['notified']);
        $this->assertCount(1, $mailer->sent);
        $this->assertContains('guardia: mail_deadline_exceeded id=ABCDEFGH2345', $this->logs);
    }

    public function testFastRejectionStillAttemptsBothMails(): void
    {
        $mailer = new FakeMailer([false, true]);
        $this->dispatch($mailer, static fn (): float => 1.0);
        $this->assertCount(2, $mailer->sent);
    }

    public function testMailerExceptionIs201NotAnd500(): void
    {
        $mailer = new FakeMailer([true], true);
        $r = $this->dispatch($mailer);
        $this->assertSame(201, $r['status']);
        $this->assertFalse($r['body']['notified']);
        $this->assertSame('mail_failed', $this->quoteStatus());
        $this->assertCount(2, $mailer->sent);
        $this->assertLogsClean();
    }
}
