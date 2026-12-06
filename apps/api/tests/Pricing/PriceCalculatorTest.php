<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pricing;

use Guardia\Api\Pricing\PriceCalculator;
use Guardia\Api\Pricing\PriceItems;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    public function testDiscountedPriceWhenAboveTheFloor(): void
    {
        $r = PriceCalculator::unitPrice([100000, 120000, 110000], 70000, 10, 10);
        $this->assertSame(['referenceCop' => 110000, 'unitCop' => 99000, 'floorApplied' => false], $r);
    }

    public function testFloorWinsWhenMarketIsNearCost(): void
    {
        $r = PriceCalculator::unitPrice([100000, 100000, 100000], 95000, 10, 10);
        $this->assertSame(['referenceCop' => 100000, 'unitCop' => 104500, 'floorApplied' => true], $r);
    }

    public function testAverageRoundsToNearestHalfUp(): void
    {
        $this->assertSame(2, PriceCalculator::unitPrice([1, 2], 1, 0, 0)['referenceCop']);
        $this->assertSame(3, PriceCalculator::unitPrice([2, 3, 4, 3], 1, 0, 0)['referenceCop']);
    }

    public function testFloorRoundsUp(): void
    {
        // 1001 * 110 / 100 = 1101.1 -> 1102
        $this->assertSame(1102, PriceCalculator::unitPrice([10, 10, 10], 1001, 0, 10)['unitCop']);
    }

    public function testMedian(): void
    {
        $this->assertSame(7, PriceCalculator::median([1, 5, 9, 100]));
        $this->assertSame(5, PriceCalculator::median([9, 1, 5]));
    }

    public function testEmptyListIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PriceCalculator::unitPrice([], 1000, 10, 10);
    }

    public function testItemKeysAndLabels(): void
    {
        $this->assertSame(
            ['camara_basico', 'camara_estandar', 'camara_premium', 'grabador_basico', 'grabador_estandar', 'grabador_premium'],
            PriceItems::KEYS,
        );
        $this->assertSame(PriceItems::KEYS, array_keys(PriceItems::labels()));
    }
}
