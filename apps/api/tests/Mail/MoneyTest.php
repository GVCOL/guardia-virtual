<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Mail;

use Guardia\Api\Mail\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testFormatsCopWithDotThousands(): void
    {
        $this->assertSame('$0', Money::cop(0));
        $this->assertSame('$999', Money::cop(999));
        $this->assertSame('$1.000', Money::cop(1_000));
        $this->assertSame('$1.850.000', Money::cop(1_850_000));
    }
}
