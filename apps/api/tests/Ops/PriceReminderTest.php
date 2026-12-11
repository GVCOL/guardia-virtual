<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Ops;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Ops\PriceReminder;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\FakeMailer;
use Guardia\Api\Tests\Support\PriceFixtures;

final class PriceReminderTest extends DbTestCase
{
    private const OWNERS = ['owner1@example.com', 'owner2@example.com'];
    private const URL = 'https://example.com/api/admin/?a=prices';

    private static function at(string $s): DateTimeImmutable
    {
        return new DateTimeImmutable($s, new DateTimeZone('UTC'));
    }

    private function remind(FakeMailer $mailer, string $now): bool
    {
        return PriceReminder::run(new PriceRepository($this->pdo), $mailer, self::OWNERS, self::URL, self::at($now));
    }

    public function testSendsWhenThereAreNoPricesAtAll(): void
    {
        $mailer = new FakeMailer();
        $this->assertTrue($this->remind($mailer, '2026-12-06 14:00:00'));
        $this->assertCount(1, $mailer->sent);
        $m = $mailer->sent[0];
        $this->assertSame(self::OWNERS, $m->to);
        $this->assertStringContainsString(self::URL, $m->text);
        $this->assertStringContainsString(self::URL, $m->html);
        $this->assertStringNotContainsString('<script', $m->html);
    }

    public function testDoesNotSendWhenPublishedToday(): void
    {
        PriceFixtures::seed($this->pdo, '2026-12-06 12:00:00');
        $mailer = new FakeMailer();
        $this->assertFalse($this->remind($mailer, '2026-12-06 14:00:00'));
        $this->assertSame([], $mailer->sent);
    }

    public function testSendsWhenOnlyYesterdaysPricesExist(): void
    {
        PriceFixtures::seed($this->pdo, '2026-12-05 12:00:00');
        $mailer = new FakeMailer();
        $this->assertTrue($this->remind($mailer, '2026-12-06 14:00:00'));
    }

    public function testTheDayIsTheBogotaDayNotTheUtcDay(): void
    {
        // 2026-12-06 04:30 UTC is 2026-12-05 23:30 in Bogotá.
        PriceFixtures::seed($this->pdo, '2026-12-06 04:30:00');
        $this->assertFalse($this->remind(new FakeMailer(), '2026-12-06 04:45:00'), 'same Bogotá day (23:45)');
        $this->assertTrue($this->remind(new FakeMailer(), '2026-12-06 13:00:00'), 'next Bogotá morning');
    }

    public function testMailFailureNeverThrows(): void
    {
        $this->assertFalse($this->remind(new FakeMailer([false]), '2026-12-06 14:00:00'));
        $this->assertFalse($this->remind(new FakeMailer([true], true), '2026-12-06 14:00:00'));
    }
}
