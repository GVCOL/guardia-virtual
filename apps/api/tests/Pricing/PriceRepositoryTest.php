<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pricing;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Pricing\PriceBook;
use Guardia\Api\Pricing\PriceItems;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\DbTestCase;
use Throwable;

final class PriceRepositoryTest extends DbTestCase
{
    public static function at(string $s): DateTimeImmutable
    {
        return new DateTimeImmutable($s, new DateTimeZone('UTC'));
    }

    /** @return array<string, array> items in the shape PriceValidator::validate returns */
    public static function items(int $unit = 99000): array
    {
        $out = [];
        foreach (PriceItems::KEYS as $k) {
            $out[$k] = [
                'refs' => [['priceCop' => 100000, 'source' => 'https://a.example'], ['priceCop' => 110000, 'source' => 'Tienda B'], ['priceCop' => 120000, 'source' => '']],
                'costCop' => 70000, 'discountPct' => 10, 'referenceCop' => 110000, 'unitCop' => $unit, 'floorApplied' => false,
            ];
        }
        return $out;
    }

    public function testPublishAndLatest(): void
    {
        $repo = new PriceRepository($this->pdo);
        $this->assertNull($repo->latest());
        $first = $repo->publish(self::items(99000), null, self::at('2026-12-01 14:00:00'), null);
        $second = $repo->publish(self::items(101000), null, self::at('2026-12-02 14:00:00'), 'nota');
        $latest = $repo->latest();
        $this->assertSame($second, $latest['id']);
        $this->assertSame(101000, $latest['units']['camara_basico']);
        $this->assertCount(6, $latest['units']);
        $this->assertSame('2026-12-02 14:00:00', $latest['publishedAt']->format('Y-m-d H:i:s'));
        $this->assertSame(99000, $repo->find($first)['units']['grabador_premium']);
        $this->assertNull($repo->find(9999));
        $this->assertSame($second, $repo->nextAfter($first)['id']);
        $this->assertNull($repo->nextAfter($second));
    }

    public function testPublishIsAtomic(): void
    {
        $repo = new PriceRepository($this->pdo);
        $items = self::items();
        $items['camara_basico']['refs'][2]['source'] = str_repeat('x', 300); // too long: insert fails mid-way
        try {
            $repo->publish($items, null, self::at('2026-12-01 14:00:00'), null);
            $this->fail('expected failure');
        } catch (Throwable) {
        }
        foreach (['price_snapshots', 'price_items', 'price_references'] as $t) {
            $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn(), $t);
        }
    }

    public function testHistoryAndDetail(): void
    {
        $repo = new PriceRepository($this->pdo);
        $id = $repo->publish(self::items(), null, self::at('2026-12-01 14:00:00'), 'hola');
        $h = $repo->history(30);
        $this->assertCount(1, $h);
        $this->assertSame($id, $h[0]['id']);
        $this->assertSame('hola', $h[0]['note']);
        $d = $repo->detail($id);
        $this->assertSame(70000, $d['items']['camara_basico']['costCop']);
        $this->assertCount(3, $d['items']['camara_basico']['refs']);
        $this->assertSame('Tienda B', $d['items']['camara_basico']['refs'][1]['source']);
        $this->assertNull($repo->detail(9999));
    }

    public function testPriceBookResolution(): void
    {
        $repo = new PriceRepository($this->pdo);
        $book = new PriceBook($repo, 3);
        $now = self::at('2026-12-10 12:00:00');
        $this->assertSame(['status' => 'unavailable'], $book->forQuote(null, $now));

        $old = $repo->publish(self::items(90000), null, self::at('2026-12-05 12:00:00'), null); // 5 days: stale
        $this->assertSame(['status' => 'unavailable'], $book->forQuote(null, $now));
        $this->assertNull($book->current($now));

        $cur = $repo->publish(self::items(95000), null, self::at('2026-12-10 10:00:00'), null); // 2 h ago
        $this->assertSame($cur, $book->current($now)['id']);
        $r = $book->forQuote(null, $now);
        $this->assertSame('ok', $r['status']);
        $this->assertSame($cur, $r['snapshot']['id']);
        $this->assertSame('ok', $book->forQuote($cur, $now)['status']);

        // client saw $old, which was replaced 2 h ago: still honoured
        $r = $book->forQuote($old, $now);
        $this->assertSame('ok', $r['status']);
        $this->assertSame($old, $r['snapshot']['id']);

        // replaced 30 h ago: changed, with the current prices
        $later = self::at('2026-12-11 16:00:00');
        $r = (new PriceBook($repo, 3))->forQuote($old, $later);
        $this->assertSame('changed', $r['status']);
        $this->assertSame($cur, $r['snapshot']['id']);

        // unknown id
        $r = $book->forQuote(424242, $now);
        $this->assertSame('changed', $r['status']);
    }
}
