<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pricing;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Pricing\LocalDate;
use PHPUnit\Framework\TestCase;

final class LocalDateTest extends TestCase
{
    public function testEveningInBogotaIsStillTheSameDay(): void
    {
        // 20:00 in Bogotá on 6 Dec is 01:00 UTC on 7 Dec.
        $d = new DateTimeImmutable('2026-12-07 01:00:00', new DateTimeZone('UTC'));
        $this->assertSame('06/12/2026', LocalDate::format($d));
    }

    public function testAddsDaysOnTheBogotaCalendar(): void
    {
        $d = new DateTimeImmutable('2026-12-07 01:00:00', new DateTimeZone('UTC'));
        $this->assertSame('09/12/2026', LocalDate::format($d, 3));
    }
}
