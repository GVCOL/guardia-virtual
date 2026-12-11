<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Admin\AdminApp;
use Guardia\Api\Admin\Auth;
use Guardia\Api\Admin\StatsCharts;
use Guardia\Api\Admin\StatsQuery;
use Guardia\Api\Admin\View;
use Guardia\Api\Log\Logger;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\ArraySessionStore;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\QuoteFixtures;

final class StatsTest extends DbTestCase
{
    private DateTimeImmutable $now;
    private ArraySessionStore $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = new DateTimeImmutable('2026-12-10 12:00:00', new DateTimeZone('UTC'));
        $this->session = new ArraySessionStore();
        Auth::createAdmin($this->pdo, 'owner@example.com', 'correct horse battery', $this->now);
    }

    private function hit(string $day, string $event, string $path, string $visitor, string $ref = ''): void
    {
        $this->pdo->prepare('INSERT INTO page_hits (day, event, path, referrer, visitor) VALUES (?, ?, ?, ?, ?)')->execute([$day, $event, $path, $ref, $visitor]);
    }

    private function app(bool $withStats = true): AdminApp
    {
        $clock = fn (): DateTimeImmutable => $this->now;
        $logger = new Logger(static function (string $l): void {});
        return new AdminApp(
            new Auth($this->pdo, '0123456789abcdef0123456789abcdef', $clock, $logger, 0),
            new \Guardia\Api\Admin\QuoteListQuery($this->pdo),
            new View(__DIR__ . '/../../templates/admin'),
            $this->session, $clock, $logger, new PriceRepository($this->pdo), 10, null, null,
            $withStats ? new StatsQuery($this->pdo) : null,
        );
    }

    private function login(): void
    {
        $this->app()->handle('GET', ['a' => 'login'], [], '203.0.113.9');
        $this->app()->handle('POST', ['a' => 'login'], ['csrf' => (string) $this->session->get('csrf'), 'email' => 'owner@example.com', 'password' => 'correct horse battery'], '203.0.113.9');
    }

    public function testAggregatesByDayZeroFilledAndFunnel(): void
    {
        $this->hit('2026-12-09', 'view', '/', 'v1', 'google.com');
        $this->hit('2026-12-09', 'view', '/productos/', 'v1');
        $this->hit('2026-12-09', 'view', '/', 'v2');
        $this->hit('2026-12-09', 'cotizador_paso_2', '/cotizar/', 'v1');
        $this->hit('2026-12-09', 'cotizador_paso_4', '/cotizar/', 'v1');
        $this->hit('2026-12-10', 'view', '/', 'v1');
        QuoteFixtures::insert($this->pdo, ['created_at' => '2026-12-09 20:00:00', 'municipio' => 'Bello', 'level' => 'premium', 'estimate_cop' => 2000000]);
        QuoteFixtures::insert($this->pdo, ['created_at' => '2026-12-10 03:00:00', 'municipio' => 'Bello', 'estimate_cop' => 1000000]);
        $q = new StatsQuery($this->pdo);

        $v = $q->visitsByDay('2026-12-07', '2026-12-10');
        $this->assertSame(['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10'], array_keys($v));
        $this->assertSame(['views' => 3, 'visits' => 2], $v['2026-12-09']);
        $this->assertSame(['views' => 0, 'visits' => 0], $v['2026-12-07']);
        $this->assertSame(['visits' => 3, 'step2' => 1, 'step4' => 1, 'sent' => 2], $q->funnel('2026-12-07', '2026-12-10'));
        // 03:00 UTC on the 10th is still the 9th in Colombia.
        $this->assertSame(2, $q->quotesByDay('2026-12-07', '2026-12-10')['2026-12-09']['quotes']);
        $this->assertSame(['quotes' => 2, 'cop' => 3000000], $q->quoteTotals('2026-12-07', '2026-12-10'));
        $this->assertSame([['label' => '/', 'value' => 3], ['label' => '/productos/', 'value' => 1]], $q->topPages('2026-12-07', '2026-12-10'));
        $this->assertSame([['label' => 'google.com', 'value' => 1]], $q->referrers('2026-12-07', '2026-12-10'));
        $this->assertSame([['label' => 'Bello', 'value' => 2]], $q->quotesByMunicipio('2026-12-07', '2026-12-10'));
        $this->assertSame(0, $q->funnel('2026-11-01', '2026-11-02')['visits']);
    }

    public function testChartGeometry(): void
    {
        $this->assertSame(4, StatsCharts::niceMax(0));
        $this->assertSame(4, StatsCharts::niceMax(4));
        $this->assertSame(8, StatsCharts::niceMax(7));
        $this->assertSame(80, StatsCharts::niceMax(41));
        $this->assertSame(20, StatsCharts::niceMax(11));
        $this->assertSame(1000, StatsCharts::niceMax(1000));
        $days = ['2026-12-01', '2026-12-02', '2026-12-03'];
        $c = StatsCharts::lines($days, ['A' => [0, 5, 10], 'B' => [1, 1, 1]]);
        $this->assertSame(20, $c['max']);
        $this->assertCount(2, $c['lines']);
        $this->assertCount(5, $c['yTicks']);
        $this->assertSame('48,212 418,162 788,112', preg_replace('/\.0(?=[ ,]|$)/', '', $c['lines'][0]['points']));
        $cols = StatsCharts::columns($days, [0, 0, 0]);
        $this->assertCount(3, $cols['cols']);
        $this->assertSame(0.0, $cols['cols'][0]['h']);
        $this->assertSame(100.0, StatsCharts::bars([['label' => 'a', 'value' => 4], ['label' => 'b', 'value' => 1]])[0]['pct']);
        $this->assertSame([], StatsCharts::bars([]));
        $f = StatsCharts::funnel(['visits' => 200, 'step2' => 50, 'step4' => 25, 'sent' => 10]);
        $this->assertSame(25.0, $f[1]['pct']);
        $this->assertSame('50,0 %', $f[2]['ofPrev']);
        $this->assertSame('', StatsCharts::funnel(['visits' => 100, 'step2' => 10, 'step4' => 5, 'sent' => 9])[3]['ofPrev'], 'a rate over 100 % is hidden');
        $this->assertSame(0.0, StatsCharts::funnel(['visits' => 0, 'step2' => 0, 'step4' => 0, 'sent' => 3])[3]['pct']);
    }

    public function testPageRequiresSessionAndRendersSvgChartsWithEscapedLabels(): void
    {
        $this->assertSame(303, $this->app()->handle('GET', ['a' => 'stats'], [], '203.0.113.9')->status);
        $this->hit('2026-12-10', 'view', '/', 'v1', 'evil.example');
        QuoteFixtures::insert($this->pdo, ['created_at' => '2026-12-10 15:00:00', 'municipio' => '<b>Bello</b>', 'estimate_cop' => 1500000]);
        $this->login();
        $r = $this->app()->handle('GET', ['a' => 'stats', 'd' => '7'], [], '203.0.113.9');
        $this->assertSame(200, $r->status);
        $this->assertStringContainsString('<polyline', $r->body);
        $this->assertStringContainsString('<rect class="col"', $r->body);
        $this->assertStringContainsString('&lt;b&gt;Bello&lt;/b&gt;', $r->body);
        $this->assertStringNotContainsString('<b>Bello', $r->body);
        $this->assertStringContainsString('$1.500.000', $r->body);
        $this->assertStringContainsString('2026-12-04 a 2026-12-10', $r->body);
        $this->assertStringNotContainsString('<script', $r->body);
        // unknown range falls back to 30 days
        $this->assertStringContainsString('2026-11-11 a 2026-12-10', $this->app()->handle('GET', ['a' => 'stats', 'd' => '9999'], [], '203.0.113.9')->body);
        $this->assertSame(405, $this->app()->handle('POST', ['a' => 'stats'], ['csrf' => (string) $this->session->get('csrf')], '203.0.113.9')->status);
    }

    public function testEmptyStateAndRouteDisabledWithoutStats(): void
    {
        $this->login();
        $this->assertStringContainsString('Todavía no hay visitas', $this->app()->handle('GET', ['a' => 'stats'], [], '203.0.113.9')->body);
        $this->assertSame(404, $this->app(false)->handle('GET', ['a' => 'stats'], [], '203.0.113.9')->status);
    }
}
