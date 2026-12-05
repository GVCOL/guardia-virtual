<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use Guardia\Api\Http\HttpGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpGuardTest extends TestCase
{
    private const ORIGIN = 'https://guardiavirtual.example';

    private function guard(bool $allowMissing = false): HttpGuard
    {
        return new HttpGuard(self::ORIGIN, $allowMissing);
    }

    public function testValidRequestPasses(): void
    {
        $this->assertNull($this->guard()->check('POST', self::ORIGIN, null, 'application/json; charset=utf-8', 100));
    }

    #[DataProvider('badMethods')]
    public function testNonPostIs405WithAllowHeader(string $method): void
    {
        $r = $this->guard()->check($method, null, null, null, null);
        $this->assertSame(405, $r['status']);
        $this->assertSame(['Allow' => 'POST'], $r['headers']);
        $this->assertArrayNotHasKey('Access-Control-Allow-Origin', $r['headers']);
    }

    public static function badMethods(): array
    {
        return [['GET'], ['OPTIONS'], ['PUT'], ['DELETE'], ['HEAD'], ['post']];
    }

    public function testForeignOrNullOriginIs403(): void
    {
        $this->assertSame(403, $this->guard()->check('POST', 'https://evil.example', null, 'application/json', 1)['status']);
        $this->assertSame(403, $this->guard()->check('POST', 'null', null, 'application/json', 1)['status']);
        $this->assertSame(403, $this->guard()->check('POST', self::ORIGIN . '/', null, 'application/json', 1)['status']);
        $this->assertSame(403, $this->guard(true)->check('POST', 'https://evil.example', null, 'application/json', 1)['status']);
    }

    public function testOriginSchemeAndHostAreCaseInsensitiveButPortIsExact(): void
    {
        $this->assertNull($this->guard()->check('POST', 'HTTPS://GuardiaVirtual.Example', null, 'application/json', 1));
        $g = new HttpGuard('http://127.0.0.1:8080');
        $this->assertNull($g->check('POST', 'http://127.0.0.1:8080', null, 'application/json', 1));
        $this->assertSame(403, $g->check('POST', 'http://127.0.0.1:8081', null, 'application/json', 1)['status']);
        $this->assertSame(403, $g->check('POST', 'http://127.0.0.1', null, 'application/json', 1)['status']);
        $this->assertSame(403, $this->guard()->check('POST', 'http://guardiavirtual.example', null, 'application/json', 1)['status']);
    }

    public function testMissingOriginAndFetchSiteOnlyAllowedByConfig(): void
    {
        $this->assertSame(403, $this->guard(false)->check('POST', null, null, 'application/json', 1)['status']);
        $this->assertNull($this->guard(true)->check('POST', null, null, 'application/json', 1));
    }

    public function testSecFetchSiteWithoutOrigin(): void
    {
        $this->assertNull($this->guard()->check('POST', null, 'same-origin', 'application/json', 1));
        $this->assertSame(403, $this->guard()->check('POST', null, 'cross-site', 'application/json', 1)['status']);
        $this->assertSame(403, $this->guard(true)->check('POST', null, 'same-site', 'application/json', 1)['status']);
    }

    #[DataProvider('badTypes')]
    public function testContentTypeMustBeJson(?string $ct): void
    {
        $this->assertSame(415, $this->guard()->check('POST', self::ORIGIN, null, $ct, 1)['status']);
    }

    public static function badTypes(): array
    {
        return [[null], ['text/plain'], ['application/x-www-form-urlencoded'], ['application/jsonp'], ['multipart/form-data; boundary=x']];
    }

    public function testBodySizeCap(): void
    {
        $this->assertNull($this->guard()->check('POST', self::ORIGIN, null, 'application/json', 16384));
        $this->assertSame(413, $this->guard()->check('POST', self::ORIGIN, null, 'application/json', 16385)['status']);
        $this->assertFalse(HttpGuard::tooLarge(str_repeat('a', 16384)));
        $this->assertTrue(HttpGuard::tooLarge(str_repeat('a', 16385)));
    }
}
