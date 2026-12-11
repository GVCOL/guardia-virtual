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
use Guardia\Api\Tests\Support\ArraySessionStore;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\QuoteFixtures;

/** Request-level tests of the owners view router (what public/admin/index.php runs). */
final class AdminAppTest extends DbTestCase
{
    private const PASS = 'correct horse battery';
    private const IP = '203.0.113.9';
    private DateTimeImmutable $now;
    private ArraySessionStore $session;
    /** @var list<string> */
    private array $log = [];
    private string $quoteId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = new DateTimeImmutable('2026-12-05 10:00:00', new DateTimeZone('UTC'));
        $this->session = new ArraySessionStore();
        Auth::createAdmin($this->pdo, 'owner@example.com', self::PASS, $this->now);
        $this->quoteId = QuoteFixtures::insert($this->pdo, [
            'name' => '<script>alert(1)</script>', 'email' => 'secret-client@example.com',
            'municipio' => '"><img src=x onerror=alert(1)>', 'estimate_cop' => 1234567,
        ]);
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
            new \Guardia\Api\Pricing\PriceRepository($this->pdo),
            10,
        );
    }

    private function get(array $q = []): Response
    {
        return $this->app()->handle('GET', $q, [], self::IP);
    }

    private function post(array $q, array $p): Response
    {
        return $this->app()->handle('POST', $q, $p, self::IP);
    }

    private function csrf(): string
    {
        $this->get(['a' => 'login']);
        return (string) $this->session->get('csrf');
    }

    private function login(string $password = self::PASS): Response
    {
        return $this->post(['a' => 'login'], ['csrf' => $this->csrf(), 'email' => 'owner@example.com', 'password' => $password]);
    }

    private function assertSecurityHeaders(Response $r): void
    {
        $this->assertSame('noindex, nofollow', $r->headers['X-Robots-Tag']);
        $this->assertSame('no-store', $r->headers['Cache-Control']);
        $this->assertSame('no-referrer', $r->headers['Referrer-Policy']);
        $this->assertSame('DENY', $r->headers['X-Frame-Options']);
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers['Content-Security-Policy']);
        $this->assertStringNotContainsString('unsafe-inline', $r->headers['Content-Security-Policy']);
    }

    private function assertNoData(Response $r): void
    {
        foreach (['secret-client', 'alert(1)', $this->quoteId, '1.234.567', 'owner@example.com'] as $needle) {
            $this->assertStringNotContainsString($needle, $r->body);
        }
    }

    public function testWithoutSessionEveryDataRouteRedirectsToLoginWithEmptyBody(): void
    {
        foreach ([[], ['a' => 'list'], ['a' => 'detail', 'id' => $this->quoteId], ['a' => 'export'], ['a' => 'export', 'q' => 'secret'], ['a' => 'nope']] as $q) {
            $r = $this->get($q);
            $this->assertSame(303, $r->status, json_encode($q));
            $this->assertSame('./?a=login', $r->headers['Location']);
            $this->assertSame('', $r->body);
            $this->assertSecurityHeaders($r);
        }
        $this->assertNotContains('guardia: admin.export_csv', $this->log);
    }

    public function testLoginPageHasCsrfTokenAndNoData(): void
    {
        $r = $this->get(['a' => 'login']);
        $this->assertSame(200, $r->status);
        $this->assertSecurityHeaders($r);
        $this->assertMatchesRegularExpression('/name="csrf" value="[0-9a-f]{64}"/', $r->body);
        $this->assertStringNotContainsString('<script', $r->body);
        $this->assertStringNotContainsString('style=', $r->body);
        $this->assertNoData($r);
    }

    public function testWrongCredentialsGive401WithoutSession(): void
    {
        $r = $this->login('wrong password!!');
        $this->assertSame(401, $r->status);
        $this->assertSecurityHeaders($r);
        $this->assertNull($this->session->get('admin_id'));
        $this->assertSame(303, $this->get()->status);
        $this->assertNoData($r);
    }

    public function testLoginWithoutOrWithWrongCsrfIsRefusedBeforeCheckingCredentials(): void
    {
        $this->csrf();
        foreach ([[], ['csrf' => 'x'], ['csrf' => str_repeat('0', 64)], ['csrf' => ['array']]] as $extra) {
            $r = $this->post(['a' => 'login'], $extra + ['email' => 'owner@example.com', 'password' => self::PASS]);
            $this->assertSame(403, $r->status);
            $this->assertNull($this->session->get('admin_id'));
        }
        $this->assertSame(0, $this->rows('admin_login_attempts'));
        $this->assertSame([], $this->log);
    }

    public function testBlockedLoginGives429EvenWithCorrectPassword(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(401, $this->login('wrong password!!')->status);
        }
        $r = $this->login();
        $this->assertSame(429, $r->status);
        $this->assertSame('900', $r->headers['Retry-After']);
        $this->assertNull($this->session->get('admin_id'));
        $this->assertSame(303, $this->get()->status);
        $this->assertSame($this->login('wrong password!!')->body, $r->body, 'blocked page is identical for right and wrong passwords');
    }

    public function testSuccessfulLoginRegeneratesIdRotatesCsrfAndShowsEscapedList(): void
    {
        $before = $this->csrf();
        $id = $this->session->id;
        $r = $this->login();
        $this->assertSame(303, $r->status);
        $this->assertSame('./', $r->headers['Location']);
        $this->assertNotSame($id, $this->session->id);
        $this->assertNotSame($before, $this->session->get('csrf'));

        $list = $this->get();
        $this->assertSame(200, $list->status);
        $this->assertSecurityHeaders($list);
        $this->assertStringContainsString('secret-client@example.com', $list->body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $list->body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $list->body);
        $this->assertStringNotContainsString('<img src=x', $list->body);
        $this->assertStringContainsString('&lt;img src=x', $list->body);
        $this->assertStringContainsString('1.234.567', $list->body);

        $detail = $this->get(['a' => 'detail', 'id' => $this->quoteId]);
        $this->assertSame(200, $detail->status);
        $this->assertStringContainsString('&lt;script&gt;', $detail->body);
        $this->assertStringNotContainsString('<script>', $detail->body);
        $this->assertStringNotContainsString('<img src=x', $detail->body);
        $this->assertSame(404, $this->get(['a' => 'detail', 'id' => 'nope'])->status);
        $this->assertContains('guardia: admin.login_success', $this->log);
    }

    public function testExportRequiresSessionCoversSearchAndIsLogged(): void
    {
        QuoteFixtures::insert($this->pdo, ['name' => 'Otra persona', 'email' => 'otra@example.com']);
        $this->login();
        $r = $this->get(['a' => 'export', 'q' => 'otra@']);
        $this->assertSame(200, $r->status);
        $this->assertSecurityHeaders($r);
        $this->assertSame('text/csv; charset=utf-8', $r->headers['Content-Type']);
        $this->assertStringContainsString('attachment', $r->headers['Content-Disposition']);
        $this->assertStringContainsString('otra@example.com', $r->body);
        $this->assertStringNotContainsString('secret-client', $r->body);
        $this->assertSame(2, substr_count($r->body, "\r\n"));
        $this->assertContains('guardia: admin.export_csv', $this->log);
        foreach ($this->log as $l) {
            $this->assertDoesNotMatchRegularExpression('/@|203\.0\.113/', $l);
        }
    }

    public function testIdleAndAbsoluteTimeouts(): void
    {
        $this->login();
        $this->now = $this->now->modify('+29 minutes');
        $this->assertSame(200, $this->get()->status);
        $this->now = $this->now->modify('+31 minutes');
        $r = $this->get();
        $this->assertSame(303, $r->status);
        $this->assertNull($this->session->get('admin_id'));

        $this->login();
        for ($i = 0; $i < 17; $i++) { // keep it active every 29 minutes: 17 * 29 = 493 min > 8 h
            $this->now = $this->now->modify('+29 minutes');
            $last = $this->get();
        }
        $this->assertSame(303, $last->status);
        $this->assertNoData($last);
    }

    public function testDeletedAdminLosesSession(): void
    {
        $this->login();
        $this->pdo->exec('DELETE FROM admins');
        $this->assertSame(303, $this->get()->status);
    }

    public function testLogoutRequiresPostAndCsrf(): void
    {
        $this->login();
        $this->assertSame(405, $this->get(['a' => 'logout'])->status);
        $this->assertSame(403, $this->post(['a' => 'logout'], ['csrf' => 'bad'])->status);
        $this->assertSame(200, $this->get()->status);
        $r = $this->post(['a' => 'logout'], ['csrf' => (string) $this->session->get('csrf')]);
        $this->assertSame(303, $r->status);
        $this->assertSame('./?a=login', $r->headers['Location']);
        $this->assertSame(303, $this->get()->status);
    }

    public function testDataRoutesRejectNonGet(): void
    {
        $this->login();
        $r = $this->post([], ['csrf' => (string) $this->session->get('csrf')]);
        $this->assertSame(405, $r->status);
        $this->assertSame('', $r->body);
    }

    public function testAdminTemplatesOnlyOutputThroughEscapeHelper(): void
    {
        $files = glob(__DIR__ . '/../../templates/admin/*.php');
        $this->assertCount(11, $files);
        foreach ($files as $f) {
            $src = (string) file_get_contents($f);
            $this->assertDoesNotMatchRegularExpression('/\becho\b|\bprint\b|<script|style=/i', $src, $f);
            preg_match_all('/<\?=\s*(.*?)\s*\?>/s', $src, $m);
            $this->assertNotEmpty($m[1], $f);
            foreach ($m[1] as $expr) {
                $this->assertMatchesRegularExpression('/^\$e\(.*\)$/s', $expr, $f . ': ' . $expr);
            }
        }
    }
}
