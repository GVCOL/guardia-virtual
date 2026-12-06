<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Http\PricesController;
use Guardia\Api\Pricing\PriceBook;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\PriceFixtures;

final class PricesControllerTest extends DbTestCase
{
    private function controller(string $now = '2026-12-05 10:30:00'): PricesController
    {
        return new PricesController(
            new PriceBook(new PriceRepository($this->pdo), 3),
            fn () => new DateTimeImmutable($now, new DateTimeZone('UTC')),
        );
    }

    public function testReturnsOnlyPublicUnitPrices(): void
    {
        $id = PriceFixtures::seed($this->pdo);
        $r = $this->controller()->handle('GET');
        $this->assertSame(200, $r['status']);
        $this->assertSame(['ok', 'snapshotId', 'publishedAt', 'items'], array_keys($r['body']));
        $this->assertSame($id, $r['body']['snapshotId']);
        $this->assertSame('2026-12-05T09:00:00Z', $r['body']['publishedAt']);
        $this->assertSame(PriceFixtures::units(), $r['body']['items']);
        $this->assertSame('no-store', $r['headers']['Cache-Control']);
        $json = (string) json_encode($r['body']);
        foreach (['cost', 'discount', 'source', 'reference'] as $word) {
            $this->assertStringNotContainsString($word, $json);
        }
    }

    public function testUnavailableWithoutSnapshot(): void
    {
        $r = $this->controller()->handle('GET');
        $this->assertSame(503, $r['status']);
        $this->assertSame(['ok' => false, 'error' => 'prices_unavailable'], $r['body']);
    }

    public function testUnavailableWhenStale(): void
    {
        PriceFixtures::seed($this->pdo, '2026-12-01 09:00:00');
        $this->assertSame(503, $this->controller()->handle('GET')['status']);
    }

    public function testOnlyGetIsAllowed(): void
    {
        PriceFixtures::seed($this->pdo);
        $r = $this->controller()->handle('POST');
        $this->assertSame(405, $r['status']);
        $this->assertSame('GET', $r['headers']['Allow']);
    }
}
