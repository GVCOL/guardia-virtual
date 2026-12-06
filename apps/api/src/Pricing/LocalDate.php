<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use DateTimeImmutable;
use DateTimeZone;

/** Customer-facing dates use the Bogotá calendar day, never UTC (a 20:00 quote must not say tomorrow). */
final class LocalDate
{
    private const TZ = 'America/Bogota';

    public static function format(DateTimeImmutable $d, int $addDays = 0): string
    {
        $local = $d->setTimezone(new DateTimeZone(self::TZ));
        if ($addDays !== 0) {
            $local = $local->modify('+' . $addDays . ' days');
        }
        return $local->format('d/m/Y');
    }
}
