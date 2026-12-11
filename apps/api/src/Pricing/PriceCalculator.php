<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use InvalidArgumentException;

/** Precio unitario al cliente: promedio de mercado menos descuento, nunca bajo costo más margen. Solo enteros. */
final class PriceCalculator
{
    /**
     * @param list<int> $marketCops
     * @return array{referenceCop:int, unitCop:int, floorApplied:bool}
     */
    public static function unitPrice(array $marketCops, int $costCop, int $discountPct, int $minMarginPct): array
    {
        $n = count($marketCops);
        if ($n === 0) {
            throw new InvalidArgumentException('no_market_prices');
        }
        $reference = intdiv(2 * array_sum($marketCops) + $n, 2 * $n);
        $discounted = intdiv($reference * (100 - $discountPct), 100);
        $floor = intdiv($costCop * (100 + $minMarginPct) + 99, 100);
        return [
            'referenceCop' => $reference,
            'unitCop' => max($discounted, $floor),
            'floorApplied' => $floor > $discounted,
        ];
    }

    /** @param list<int> $values */
    public static function median(array $values): int
    {
        $n = count($values);
        if ($n === 0) {
            throw new InvalidArgumentException('no_values');
        }
        sort($values);
        $mid = intdiv($n, 2);
        return $n % 2 === 1 ? $values[$mid] : intdiv($values[$mid - 1] + $values[$mid] + 1, 2);
    }
}
