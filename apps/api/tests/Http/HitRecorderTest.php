<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Http\HitRecorder;
use Guardia\Api\Tests\Support\DbTestCase;

final class HitRecorderTest extends DbTestCase
{
    private const UA = 'Mozilla/5.0 (X11; Linux x86_64) Firefox/160.0';

    private function rec(string $now = '2026-12-10 12:00:00', int $purge = 0): HitRecorder
    {
        return new HitRecorder($this->pdo, 'guardiavirtual.co', fn () => new DateTimeImmutable($now, new DateTimeZone('UTC')), $purge);
    }

    /** @return list<array<string, mixed>> */
    private function hits(): array
    {
        return $this->pdo->query('SELECT * FROM page_hits ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function testStoresViewWithNormalizedPathAndReferrerHost(): void
    {
        $this->assertTrue($this->rec()->record(['e' => 'view', 'p' => '/productos', 'r' => 'https://www.Google.com/search?q=secret+name'], '203.0.113.9', self::UA));
        $row = $this->hits()[0];
        $this->assertSame('view', $row['event']);
        $this->assertSame('/productos/', $row['path']);
        $this->assertSame('google.com', $row['referrer']);
        $this->assertSame(16, strlen((string) $row['visitor']));
    }

    public function testDayIsTheBogotaDay(): void
    {
        $this->rec('2026-12-10 03:30:00')->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $this->assertSame('2026-12-09', $this->hits()[0]['day']);
    }

    public function testVisitorTokenIsStableWithinADayAndChangesAcrossDaysAndDevices(): void
    {
        $a = $this->rec('2026-12-10 15:00:00');
        $a->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $a->record(['e' => 'view', 'p' => '/nosotros/'], '203.0.113.9', self::UA);
        $a->record(['e' => 'view', 'p' => '/'], '203.0.113.10', self::UA);
        $this->rec('2026-12-11 15:00:00')->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $t = array_column($this->hits(), 'visitor');
        $this->assertSame($t[0], $t[1]);
        $this->assertNotSame($t[0], $t[2]);
        $this->assertNotSame($t[0], $t[3]);
        $this->assertStringNotContainsString('203.0.113', implode('', $t));
    }

    public function testRejectsBadInputAndBots(): void
    {
        $r = $this->rec();
        $this->assertFalse($r->record(['e' => 'purchase', 'p' => '/'], '203.0.113.9', self::UA));
        $this->assertFalse($r->record(['e' => 'view', 'p' => '/?email=a@b.co'], '203.0.113.9', self::UA));
        $this->assertFalse($r->record(['e' => 'view', 'p' => '//evil.test'], '203.0.113.9', self::UA));
        $this->assertFalse($r->record(['e' => 'view', 'p' => '/' . str_repeat('a', 200)], '203.0.113.9', self::UA));
        $this->assertFalse($r->record(['e' => 'view', 'p' => ['/']], '203.0.113.9', self::UA));
        $this->assertFalse($r->record(['e' => 'view', 'p' => '/'], '203.0.113.9', 'Googlebot/2.1'));
        $this->assertFalse($r->record(['e' => 'view', 'p' => '/'], '203.0.113.9', null));
        $this->assertSame([], $this->hits());
    }

    public function testReferrerOwnSiteDirectAndGarbageAreEmpty(): void
    {
        foreach (['', 'https://guardiavirtual.co/productos/', 'https://www.guardiavirtual.co/', 'not a url', 'javascript:alert(1)', 123] as $ref) {
            $this->assertSame('', HitRecorder::referrerHost($ref, 'guardiavirtual.co'), var_export($ref, true));
        }
        $this->assertSame('instagram.com', HitRecorder::referrerHost('https://l.instagram.com/x', 'guardiavirtual.co') === 'l.instagram.com' ? 'instagram.com' : '');
    }

    public function testStepEventsDoNotStoreReferrer(): void
    {
        $this->rec()->record(['e' => 'cotizador_paso_2', 'p' => '/cotizar/', 'r' => 'https://google.com/'], '203.0.113.9', self::UA);
        $this->assertSame('', $this->hits()[0]['referrer']);
    }

    public function testOldRowsArePurgedOpportunistically(): void
    {
        $this->pdo->exec("INSERT INTO page_hits (day, event, path, visitor) VALUES ('2026-01-01', 'view', '/', 'aaaaaaaaaaaaaaaa'), ('2026-12-01', 'view', '/', 'bbbbbbbbbbbbbbbb')");
        $this->rec('2026-12-10 12:00:00', 1)->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $days = array_column($this->hits(), 'day');
        $this->assertNotContains('2026-01-01', $days);
        $this->assertContains('2026-12-01', $days);
    }

    public function testOnlyTodaysSaltSurvivesSoOlderTokensCannotBeRecomputed(): void
    {
        $this->rec('2026-12-09 15:00:00')->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $this->assertSame(['2026-12-09'], $this->pdo->query('SELECT day FROM hit_salts')->fetchAll(\PDO::FETCH_COLUMN));
        $first = $this->hits()[0]['visitor'];
        $this->rec('2026-12-10 15:00:00')->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $this->assertSame(['2026-12-10'], $this->pdo->query('SELECT day FROM hit_salts')->fetchAll(\PDO::FETCH_COLUMN), 'yesterday salt is gone');
        $this->assertNotSame($first, $this->hits()[1]['visitor']);
        $this->assertSame(1, \Guardia\Api\Http\HitRecorder::dropOldSalts($this->pdo, '2026-12-11'), 'the cron removes a salt left by a quiet day');
        $this->assertSame([], $this->pdo->query('SELECT day FROM hit_salts WHERE day = \'2026-12-10\'')->fetchAll());
    }

    public function testSameDeviceKeepsOneTokenAllDayUnderOneSalt(): void
    {
        $r = $this->rec('2026-12-10 15:00:00');
        $r->record(['e' => 'view', 'p' => '/'], '203.0.113.9', self::UA);
        $r->record(['e' => 'view', 'p' => '/nosotros/'], '203.0.113.9', self::UA);
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM hit_salts')->fetchColumn());
        $this->assertSame($this->hits()[0]['visitor'], $this->hits()[1]['visitor']);
    }
}
