<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Admin\AdminApp;
use Guardia\Api\Admin\Auth;
use Guardia\Api\Admin\QuoteListQuery;
use Guardia\Api\Admin\Response;
use Guardia\Api\Admin\View;
use Guardia\Api\Log\Logger;
use Guardia\Api\Pricing\PriceItems;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\ArraySessionStore;
use Guardia\Api\Tests\Support\DbTestCase;

final class AdminPricesTest extends DbTestCase
{
    private const PASS = 'correct horse battery';
    private DateTimeImmutable $now;
    private ArraySessionStore $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = new DateTimeImmutable('2026-12-05 10:00:00', new DateTimeZone('UTC'));
        $this->session = new ArraySessionStore();
        Auth::createAdmin($this->pdo, 'owner@example.com', self::PASS, $this->now);
    }

    private function app(): AdminApp
    {
        $clock = fn (): DateTimeImmutable => $this->now;
        $logger = new Logger(static function (string $l): void {});
        return new AdminApp(
            new Auth($this->pdo, '0123456789abcdef0123456789abcdef', $clock, $logger, 0),
            new QuoteListQuery($this->pdo),
            new View(__DIR__ . '/../../templates/admin'),
            $this->session,
            $clock,
            $logger,
            new PriceRepository($this->pdo),
            10,
        );
    }

    private function get(array $q): Response
    {
        return $this->app()->handle('GET', $q, [], '203.0.113.9');
    }

    private function post(array $q, array $p): Response
    {
        return $this->app()->handle('POST', $q, $p, '203.0.113.9');
    }

    private function login(): void
    {
        $this->get(['a' => 'login']);
        $r = $this->post(['a' => 'login'], ['csrf' => (string) $this->session->get('csrf'), 'email' => 'owner@example.com', 'password' => self::PASS]);
        $this->assertSame(303, $r->status);
    }

    /** @param list<string> $prices */
    private function form(array $over = [], array $prices = ['100000', '110000', '120000']): array
    {
        $post = ['csrf' => (string) $this->session->get('csrf'), 'cost' => [], 'discount' => [], 'ref' => []];
        foreach (PriceItems::KEYS as $k) {
            $post['cost'][$k] = '70000';
            $post['discount'][$k] = '10';
            foreach ($prices as $i => $p) {
                $post['ref'][$k][$i] = ['price' => $p, 'source' => "https://tienda.example/$i"];
            }
        }
        return array_replace_recursive($post, $over);
    }

    private function tableRows(string $table): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }

    public function testWithoutSessionEverythingRedirectsAndSavesNothing(): void
    {
        foreach ([['a' => 'prices'], ['a' => 'prices_history'], ['a' => 'price_detail', 'id' => '1']] as $q) {
            $r = $this->get($q);
            $this->assertSame(303, $r->status);
            $this->assertSame('./?a=login', $r->headers['Location']);
            $this->assertSame('', $r->body);
        }
        $r = $this->post(['a' => 'prices_publish'], $this->form());
        $this->assertSame(303, $r->status);
        $this->assertSame('', $r->body);
        $this->assertSame(0, $this->tableRows('price_snapshots'));
    }

    public function testPostWithoutCsrfIsRejected(): void
    {
        $this->login();
        $form = $this->form();
        unset($form['csrf']);
        $this->assertSame(403, $this->post(['a' => 'prices'], $form)->status);
        $this->assertSame(403, $this->post(['a' => 'prices_publish'], $form + ['csrf' => 'wrong'])->status);
        $this->assertSame(0, $this->tableRows('price_snapshots'));
    }

    public function testFormListsSixItemsWithFiveSlotsAndCsrf(): void
    {
        $this->login();
        $r = $this->get(['a' => 'prices']);
        $this->assertSame(200, $r->status);
        $this->assertSame(6, substr_count($r->body, 'name="cost['));
        $this->assertSame(30, substr_count($r->body, '[price]"'));
        $this->assertStringContainsString('name="csrf"', $r->body);
        $this->assertStringContainsString('Cámara básica', $r->body);
    }

    public function testPreviewShowsAverageAndPriceAndSavesNothing(): void
    {
        $this->login();
        $r = $this->post(['a' => 'prices'], $this->form());
        $this->assertSame(200, $r->status);
        $this->assertStringContainsString('$110.000', $r->body); // average
        $this->assertStringContainsString('$99.000', $r->body);  // unit price
        $this->assertStringContainsString('prices_publish', $r->body);
        $this->assertSame(0, $this->tableRows('price_snapshots'));
    }

    public function testPublishSavesOneSnapshotWithTheAdmin(): void
    {
        $this->login();
        $r = $this->post(['a' => 'prices_publish'], $this->form());
        $this->assertSame(303, $r->status);
        $this->assertSame(1, $this->tableRows('price_snapshots'));
        $this->assertSame(6, $this->tableRows('price_items'));
        $this->assertSame(18, $this->tableRows('price_references'));
        $adminId = (int) $this->pdo->query("SELECT id FROM admins WHERE email = 'owner@example.com'")->fetchColumn();
        $this->assertSame($adminId, (int) $this->pdo->query('SELECT admin_id FROM price_snapshots')->fetchColumn());
        $this->assertSame('2026-12-05 10:00:00', $this->pdo->query('SELECT created_at FROM price_snapshots')->fetchColumn());
    }

    public function testWarningsNeedConfirmation(): void
    {
        $this->login();
        $form = $this->form(['ref' => ['camara_basico' => [2 => ['price' => '500000']]]]);
        $r = $this->post(['a' => 'prices_publish'], $form);
        $this->assertSame(200, $r->status);
        $this->assertStringContainsString('name="confirm"', $r->body);
        $this->assertSame(0, $this->tableRows('price_snapshots'));
        $r = $this->post(['a' => 'prices_publish'], $form + ['confirm' => '1']);
        $this->assertSame(303, $r->status);
        $this->assertSame(1, $this->tableRows('price_snapshots'));
    }

    public function testColombianFormatAcceptedBadFormatRejectedPerCell(): void
    {
        $this->login();
        $ok = $this->post(['a' => 'prices_publish'], $this->form([], ['1.100.000', '1.200.000', '$ 1.300.000']));
        $this->assertSame(303, $ok->status);
        $bad = $this->post(['a' => 'prices_publish'], $this->form(['ref' => ['camara_basico' => [0 => ['price' => '1,5']]]]));
        $this->assertSame(422, $bad->status);
        $this->assertStringContainsString('ejemplo 1.200.000', $bad->body);
        $this->assertStringContainsString('value="1,5"', $bad->body, 'the typed value is kept');
        $this->assertSame(1, $this->tableRows('price_snapshots'));
    }

    public function testHostileSourceIsEscapedEverywhereAndNoScriptEverAppears(): void
    {
        $this->login();
        $evil = '<script>alert(1)</script>';
        $form = $this->form(['ref' => ['camara_basico' => [0 => ['source' => $evil]]]]);
        $preview = $this->post(['a' => 'prices'], $form);
        $this->post(['a' => 'prices_publish'], $form);
        $id = (int) $this->pdo->query('SELECT id FROM price_snapshots')->fetchColumn();
        $pages = [$preview, $this->get(['a' => 'prices']), $this->get(['a' => 'prices_history']), $this->get(['a' => 'price_detail', 'id' => (string) $id])];
        foreach ($pages as $p) {
            $this->assertStringNotContainsString('<script', $p->body);
            $this->assertStringNotContainsString('javascript:', strtolower($p->body));
        }
        $this->assertStringContainsString('&lt;script&gt;', $pages[3]->body);
        $js = $this->post(['a' => 'prices'], $this->form(['ref' => ['camara_basico' => [0 => ['source' => 'javascript:alert(1)']]]]));
        $this->assertSame(422, $js->status);
    }

    public function testFloorIsExplainedInThePreview(): void
    {
        $this->login();
        $r = $this->post(['a' => 'prices'], $this->form(['cost' => ['camara_basico' => '95000']], ['100000', '100000', '100000']));
        $this->assertStringContainsString('piso', strtolower($r->body));
        $this->assertStringContainsString('$104.500', $r->body);
    }

    public function testHistoryAndDetail(): void
    {
        $this->login();
        $this->post(['a' => 'prices_publish'], $this->form());
        $id = (string) $this->pdo->query('SELECT id FROM price_snapshots')->fetchColumn();
        $h = $this->get(['a' => 'prices_history']);
        $this->assertSame(200, $h->status);
        $this->assertStringContainsString('owner@example.com', $h->body);
        $d = $this->get(['a' => 'price_detail', 'id' => $id]);
        $this->assertSame(200, $d->status);
        $this->assertStringContainsString('https://tienda.example/1', $d->body);
        $this->assertStringContainsString('$70.000', $d->body);
        $this->assertSame(404, $this->get(['a' => 'price_detail', 'id' => '99999'])->status);
        $this->assertSame(404, $this->get(['a' => 'price_detail', 'id' => 'abc'])->status);
    }

    public function testFormIsPrefilledWithTheLastCostsButNotTheReferences(): void
    {
        $this->login();
        $this->post(['a' => 'prices_publish'], $this->form(['cost' => ['camara_premium' => '123456']]) + ['confirm' => '1']);
        $r = $this->get(['a' => 'prices']);
        $this->assertStringContainsString('value="123456"', $r->body);
        $this->assertStringNotContainsString('value="110000"', $r->body);
    }

    public function testOtherMethodsAreRejected(): void
    {
        $this->login();
        $this->assertSame(405, $this->app()->handle('PUT', ['a' => 'prices'], [], '203.0.113.9')->status);
        $this->assertSame(405, $this->get(['a' => 'prices_publish'])->status);
        $this->assertSame(405, $this->post(['a' => 'prices_history'], [])->status);
    }
}
