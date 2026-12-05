<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use Guardia\Api\Http\IpKey;
use PHPUnit\Framework\TestCase;

final class IpKeyTest extends TestCase
{
    public function testKeys(): void
    {
        $this->assertSame('203.0.113.9', IpKey::of('203.0.113.9'));
        $this->assertSame('203.0.113.9', IpKey::of('::ffff:203.0.113.9'));
        $this->assertSame(IpKey::of('2001:db8:1:2::1'), IpKey::of('2001:db8:1:2:ffff:ffff:ffff:ffff'));
        $this->assertNotSame(IpKey::of('2001:db8:1:2::1'), IpKey::of('2001:db8:1:3::1'));
        $this->assertSame('20010db800010002/64', IpKey::of('2001:db8:1:2::1'));
        $this->assertSame('not-an-ip', IpKey::of('not-an-ip'));
    }
}
