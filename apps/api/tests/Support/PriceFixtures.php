<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Pricing\PriceItems;
use Guardia\Api\Pricing\PriceRepository;
use PDO;

/** Seeds a snapshot whose unit prices equal packages/pricing/fixtures/cameras-prices.json. */
final class PriceFixtures
{
    public const FILE = __DIR__ . '/../../../../packages/pricing/fixtures/cameras-prices.json';

    /** @return array<string,int> */
    public static function units(): array
    {
        return json_decode((string) file_get_contents(self::FILE), true, 8, JSON_THROW_ON_ERROR);
    }

    public static function seed(PDO $pdo, string $at = '2026-12-05 09:00:00', ?array $units = null): int
    {
        $units ??= self::units();
        $items = [];
        foreach (PriceItems::KEYS as $k) {
            $items[$k] = [
                'refs' => [['priceCop' => $units[$k], 'source' => 'fixture']],
                'costCop' => 1, 'discountPct' => 0, 'referenceCop' => $units[$k], 'unitCop' => $units[$k], 'floorApplied' => false,
            ];
        }
        return (new PriceRepository($pdo))->publish($items, null, new DateTimeImmutable($at, new DateTimeZone('UTC')), null);
    }
}
