<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Admin\AdminApp;
use Guardia\Api\Admin\Auth;
use Guardia\Api\Admin\QuoteFollowUp;
use Guardia\Api\Admin\QuoteListQuery;
use Guardia\Api\Admin\View;
use Guardia\Api\Log\Logger;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\ArraySessionStore;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\QuoteFixtures;

final class QuoteFollowUpTest extends DbTestCase
{
    private const PASS = 'correct horse battery';
    private DateTimeImmutable $now;
    private ArraySessionStore $session;
    /** @var list<string> */
    private array $log = [];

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
        $logger = new Logger(function (string $l): void { $this->log[] = $l; });
        return new AdminApp(
            new Auth($this->pdo, '0123456789abcdef0123456789abcdef', $clock, $logger, 0),
            new QuoteListQuery($this->pdo),
            new View(__DIR__ . '/../../templates/admin'),
            $this->session,
            $clock,
            $logger,
            new PriceRepository($this->pdo),
            10,
            null,
            new QuoteFollowUp($this->pdo),
        );
    }

    private function login(): void
    {
        $this->app()->handle('GET', ['a' => 'login'], [], '203.0.113.9');
        $this->app()->handle('POST', ['a' => 'login'], [
            'csrf' => (string) $this->session->get('csrf'), 'email' => 'owner@example.com', 'password' => self::PASS,
        ], '203.0.113.9');
    }

    /** @param array<string, string> $p */
    private function update(array $p): \Guardia\Api\Admin\Response
    {
        return $this->app()->handle('POST', ['a' => 'quote_update'], $p + ['csrf' => (string) $this->session->get('csrf')], '203.0.113.9');
    }

    public function testNewQuotesDefaultToNewWithEmptyNote(): void
    {
        $id = QuoteFixtures::insert($this->pdo);
        $row = (new QuoteListQuery($this->pdo))->find($id);
        $this->assertSame('new', $row['follow_up']);
        $this->assertSame('', $row['admin_note']);
    }

    public function testUpdateStoresStateAndTrimmedCappedNote(): void
    {
        $id = QuoteFixtures::insert($this->pdo);
        $f = new QuoteFollowUp($this->pdo);
        $this->assertTrue($f->update($id, 'contacted', '  Llamar mañana  '));
        $row = (new QuoteListQuery($this->pdo))->find($id);
        $this->assertSame('contacted', $row['follow_up']);
        $this->assertSame('Llamar mañana', $row['admin_note']);
        $this->assertTrue($f->update($id, 'contacted', str_repeat('ñ', 900)));
        $this->assertSame(500, mb_strlen((string) (new QuoteListQuery($this->pdo))->find($id)['admin_note'], 'UTF-8'));
        $this->assertTrue($f->update($id, 'contacted', str_repeat('ñ', 900)), 'unchanged values still count as found');
    }

    public function testUpdateRejectsBadStateAndUnknownQuote(): void
    {
        $id = QuoteFixtures::insert($this->pdo);
        $f = new QuoteFollowUp($this->pdo);
        $this->assertFalse($f->update($id, 'won', 'x'));
        $this->assertFalse($f->update('NoExiste0001', 'closed', 'x'));
        $this->assertFalse($f->update("a' OR '1'='1", 'closed', 'x'));
        $this->assertSame('new', (new QuoteListQuery($this->pdo))->find($id)['follow_up']);
    }

    public function testFilterCombinesWithSearch(): void
    {
        $a = QuoteFixtures::insert($this->pdo, ['name' => 'Ana', 'email' => 'ana@example.com']);
        QuoteFixtures::insert($this->pdo, ['name' => 'Ana Dos', 'email' => 'ana2@example.com']);
        QuoteFixtures::insert($this->pdo, ['name' => 'Beto', 'email' => 'beto@example.com']);
        (new QuoteFollowUp($this->pdo))->update($a, 'closed', '');
        $q = new QuoteListQuery($this->pdo);
        $this->assertSame(1, $q->page(1, null, 'closed')['total']);
        $this->assertSame(2, $q->page(1, null, 'new')['total']);
        $this->assertSame(1, $q->page(1, 'ana', 'new')['total'], 'search OR clauses must not bypass the filter');
        $this->assertSame(3, $q->page(1, null, 'bogus')['total'], 'unknown filter is ignored');
        $this->assertCount(1, $q->forExport('ana', 100, 'closed'));
    }

    public function testRouteRequiresSessionPostAndCsrf(): void
    {
        $id = QuoteFixtures::insert($this->pdo);
        $r = $this->app()->handle('POST', ['a' => 'quote_update'], ['csrf' => 'x', 'id' => $id, 'follow_up' => 'closed'], '203.0.113.9');
        $this->assertSame(303, $r->status, 'no session redirects to login');
        $this->login();
        $this->assertSame(405, $this->app()->handle('GET', ['a' => 'quote_update'], [], '203.0.113.9')->status);
        $this->assertSame(403, $this->update(['id' => $id, 'follow_up' => 'closed', 'csrf' => 'bad'])->status);
        $this->assertSame(404, $this->update(['id' => 'NoExiste0001', 'follow_up' => 'closed'])->status);
        $this->assertSame('new', (new QuoteListQuery($this->pdo))->find($id)['follow_up']);
        $ok = $this->update(['id' => $id, 'follow_up' => 'closed', 'note' => 'Cliente <b>pidió</b> llamada']);
        $this->assertSame(303, $ok->status);
        $this->assertSame('./?a=detail&id=' . $id . '&saved=1', $ok->headers['Location']);
        $this->assertContains('guardia: admin.quote_update id=' . $id, $this->log);
        foreach ($this->log as $line) {
            $this->assertStringNotContainsString('llamada', $line, 'notes are personal data and never logged');
        }
    }

    public function testDetailShowsFormContactLinksAndEscapesNote(): void
    {
        $id = QuoteFixtures::insert($this->pdo, ['phone' => '+57 300 123 4567']);
        (new QuoteFollowUp($this->pdo))->update($id, 'contacted', '<script>alert(1)</script>');
        $this->login();
        $r = $this->app()->handle('GET', ['a' => 'detail', 'id' => $id, 'saved' => '1'], [], '203.0.113.9');
        $this->assertSame(200, $r->status);
        $this->assertStringContainsString('href="tel:+573001234567"', $r->body);
        $this->assertStringContainsString('https://wa.me/573001234567', $r->body);
        $this->assertStringContainsString('href="mailto:cliente%40example.com"', $r->body);
        $this->assertStringContainsString('Cambios guardados.', $r->body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $r->body);
        $this->assertStringNotContainsString('<script>alert(1)', $r->body);
        $this->assertMatchesRegularExpression('/<option value="contacted" selected>/', $r->body);
    }

    public function testListFilterAndCsvColumns(): void
    {
        $a = QuoteFixtures::insert($this->pdo, ['name' => 'Cerrada Uno']);
        QuoteFixtures::insert($this->pdo, ['name' => 'Pendiente Dos']);
        (new QuoteFollowUp($this->pdo))->update($a, 'closed', 'ok');
        $this->login();
        $r = $this->app()->handle('GET', ['f' => 'closed'], [], '203.0.113.9');
        $this->assertStringContainsString('Cerrada Uno', $r->body);
        $this->assertStringNotContainsString('Pendiente Dos', $r->body);
        $csv = $this->app()->handle('GET', ['a' => 'export', 'f' => 'closed'], [], '203.0.113.9');
        $this->assertStringContainsString('Cerrada Uno', $csv->body);
        $this->assertStringNotContainsString('Pendiente Dos', $csv->body);
        $this->assertStringContainsString('Seguimiento', $csv->body);
    }
}
