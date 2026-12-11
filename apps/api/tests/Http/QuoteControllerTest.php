<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Http\PublicIdGenerator;
use Guardia\Api\Http\QuoteController;
use Guardia\Api\Http\RateLimiter;
use Guardia\Api\Log\Logger;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\PriceBook;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Tests\Support\PriceFixtures;
use Guardia\Api\Pricing\Rules;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\FakeTurnstile;
use Guardia\Api\Tests\Support\Paths;
use PDO;
use PDOException;

/** PDO double that fails when the quotes INSERT is prepared. */
final class FailingQuotesPdo extends PDO
{
    public static bool $fail = false;

    public function prepare(string $query, array $options = []): \PDOStatement|false
    {
        if (self::$fail && str_contains($query, 'INSERT INTO quotes')) {
            throw new PDOException('forced failure');
        }
        return parent::prepare($query, $options);
    }
}

final class QuoteControllerTest extends DbTestCase
{
    private const SHA = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const SECRET = 'test-secret-test-secret-test-secret-123';

    private FakeTurnstile $turnstile;
    private DateTimeImmutable $now;
    /** @var list<string> */
    private array $logs = [];
    private array $rules;
    private int $snapshotId;

    protected function connect(string $dsn, string $user, string $pass, array $opts): PDO
    {
        FailingQuotesPdo::$fail = false;
        return new FailingQuotesPdo($dsn, $user, $pass, $opts);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->turnstile = new FakeTurnstile();
        $this->now = new DateTimeImmutable('2026-12-05 10:30:00', new DateTimeZone('UTC'));
        $this->logs = [];
        $this->rules = Rules::load(Paths::RULES);
        $this->snapshotId = PriceFixtures::seed($this->pdo);
    }

    private function controller(?callable $ids = null, int $purgeOneIn = 50): QuoteController
    {
        $n = 0;
        return new QuoteController(
            pdo: $this->pdo,
            estimator: CameraEstimator::estimate(...),
            rules: $this->rules,
            priceBook: new PriceBook(new PriceRepository($this->pdo), 3),
            municipios: json_decode((string) file_get_contents(Paths::MUNICIPIOS), true, 512, JSON_THROW_ON_ERROR),
            turnstile: $this->turnstile,
            rateLimiter: new RateLimiter($this->pdo, 5, $purgeOneIn),
            clock: fn () => $this->now,
            idGenerator: $ids !== null ? \Closure::fromCallable($ids) : static function () use (&$n): string {
                return 'ID' . str_pad((string) ++$n, 10, 'x', STR_PAD_LEFT);
            },
            policyVersions: ['2026-12' => self::SHA],
            ipHashSecret: self::SECRET,
            logger: new Logger(function (string $l): void {
                $this->logs[] = $l;
            }),
        );
    }

    private function body(array $over = []): array
    {
        $contact = ['name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '300 123 4567'];
        foreach (['name', 'email', 'phone'] as $k) {
            if (array_key_exists($k, $over)) {
                $contact[$k] = $over[$k];
                unset($over[$k]);
            }
        }
        return array_replace([
            'kind' => 'cameras',
            'details' => ['property' => 'casa', 'zones' => ['patio', 'entrada'], 'cameras' => 3, 'level' => 'estandar'],
            'municipio' => 'Medellín',
            'contact' => $contact,
            'consent' => ['accepted' => true, 'policyVersion' => '2026-12'],
            'turnstileToken' => 'tok',
            'website' => '',
        ], $over);
    }

    public function testValidRequestStoresQuoteAndConsent(): void
    {
        $r = $this->controller()->handle($this->body(), '203.0.113.9');
        $expected = CameraEstimator::estimate(['property' => 'casa', 'zones' => ['patio', 'entrada'], 'cameras' => 3, 'level' => 'estandar'], $this->rules, PriceFixtures::units());
        $this->assertSame(201, $r['status']);
        $this->assertTrue($r['body']['ok']);
        $this->assertFalse($r['body']['notified']);
        $this->assertSame($expected['totalCop'], $r['body']['estimate']['totalCop']);
        $this->assertSame(1, $this->rows('quotes'));
        $this->assertSame(1, $this->rows('consents'));
        $q = $this->pdo->query('SELECT * FROM quotes')->fetch(PDO::FETCH_ASSOC);
        $this->assertSame($r['body']['quoteId'], $q['public_id']);
        $this->assertSame('entrada,patio', $q['zones']);
        $this->assertSame('3001234567', $q['phone']);
        $this->assertSame($expected['totalCop'], (int) $q['estimate_cop']);
        $this->assertSame($expected['rulesVersion'], $q['rules_version']);
        $this->assertSame('2027-12-05', $q['purge_after']);
        $this->assertSame('2026-12-05 10:30:00', $q['created_at']);
        $this->assertSame('received', $q['status']);
        $c = $this->pdo->query('SELECT * FROM consents')->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(self::SHA, $c['policy_sha256']);
        $this->assertSame('2026-12', $c['policy_version']);
        $this->assertSame(hash_hmac('sha256', '203.0.113.9', self::SECRET), $c['ip_hash']);
        $this->assertSame((int) $c['id'], (int) $q['consent_id']);
    }

    public function testIpIsNeverStoredOrLogged(): void
    {
        $this->controller()->handle($this->body(['website' => 'x']), '203.0.113.9');
        $this->controller()->handle($this->body(), '203.0.113.9');
        $dump = json_encode([
            $this->pdo->query('SELECT * FROM consents')->fetchAll(PDO::FETCH_ASSOC),
            $this->pdo->query('SELECT * FROM rate_limits')->fetchAll(PDO::FETCH_ASSOC),
            $this->pdo->query('SELECT * FROM quotes')->fetchAll(PDO::FETCH_ASSOC),
            $this->logs,
        ]);
        $this->assertStringNotContainsString('203.0.113.9', $dump);
    }

    public function testClientEstimateIsIgnored(): void
    {
        $r = $this->controller()->handle($this->body(['estimate' => ['totalCop' => 1000]]), '203.0.113.9');
        $this->assertSame(201, $r['status']);
        $this->assertNotSame(1000, $r['body']['estimate']['totalCop']);
        $this->assertNotSame(1000, (int) $this->pdo->query('SELECT estimate_cop FROM quotes')->fetchColumn());
    }

    public function testUnknownTopLevelKeyIs422WithoutEchoingValue(): void
    {
        $r = $this->controller()->handle($this->body(['role' => 'secret-value-xyz']), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertArrayHasKey('body', $r['body']['errors']);
        $this->assertStringContainsString('role', $r['body']['errors']['body']);
        $this->assertStringNotContainsString('secret-value-xyz', json_encode($r['body']));
        $this->assertSame(0, $this->rows('quotes'));
    }

    public function testMunicipioOutsideAntioquiaIs422(): void
    {
        $r = $this->controller()->handle($this->body(['municipio' => 'Bogotá']), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertArrayHasKey('municipio', $r['body']['errors']);
        $this->assertSame(0, $this->rows('quotes'));
    }

    public function testMunicipioIsExactMatchAfterTrim(): void
    {
        $this->assertSame(201, $this->controller()->handle($this->body(['municipio' => '  Medellín ']), '1.1.1.1')['status']);
        $this->assertSame(422, $this->controller()->handle($this->body(['municipio' => 'medellín']), '1.1.1.2')['status']);
        $this->assertSame(422, $this->controller()->handle($this->body(['municipio' => 'Medellin']), '1.1.1.3')['status']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('consentCases')]
    public function testBadConsentIs422AndStoresNothing(mixed $consent, string $field): void
    {
        $r = $this->controller()->handle($this->body(['consent' => $consent]), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertArrayHasKey($field, $r['body']['errors']);
        $this->assertSame(0, $this->rows('quotes'));
        $this->assertSame(0, $this->rows('consents'));
        $this->assertSame(0, $this->turnstile->calls);
    }

    public static function consentCases(): array
    {
        return [
            'false' => [['accepted' => false, 'policyVersion' => '2026-12'], 'consent'],
            'string true' => [['accepted' => 'true', 'policyVersion' => '2026-12'], 'consent'],
            'int 1' => [['accepted' => 1, 'policyVersion' => '2026-12'], 'consent'],
            'missing' => [null, 'consent'],
            'unknown version' => [['accepted' => true, 'policyVersion' => '1999-01'], 'policyVersion'],
            'non-string version' => [['accepted' => true, 'policyVersion' => 5], 'policyVersion'],
        ];
    }

    public function testFieldErrorsAreReportedPerField(): void
    {
        $r = $this->controller()->handle($this->body([
            'email' => 'no-es-correo', 'phone' => '30012abc67', 'name' => '',
        ]), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertSame(['email', 'name', 'phone'], $this->sortedKeys($r['body']['errors']));
        $this->assertSame(0, $this->rows('quotes'));
    }

    public function testDetailErrorsAreMappedToFields(): void
    {
        $r = $this->controller()->handle($this->body(['details' => [
            'property' => 'castillo', 'zones' => ['nada'], 'cameras' => '3', 'level' => 'oro',
        ]]), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertSame(['cameras', 'level', 'property', 'zones'], $this->sortedKeys($r['body']['errors']));
    }

    public function testPlanShapeGets201AndOldFlatShapeIsRejected(): void
    {
        $this->assertSame(201, $this->controller()->handle($this->body(), '203.0.113.9')['status']);
        $flat = $this->body();
        unset($flat['contact']);
        $flat += ['name' => 'Ana', 'email' => 'a@b.co', 'phone' => '3001234567'];
        $r = $this->controller()->handle($flat, '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertArrayHasKey('body', $r['body']['errors']);
        $this->assertArrayHasKey('contact', $r['body']['errors']);
        $this->assertSame(1, $this->rows('quotes'));
    }

    public function testInternetKindIsRejectedOnKind(): void
    {
        $r = $this->controller()->handle($this->body(['kind' => 'internet']), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertSame('Internet aun no esta disponible', $r['body']['errors']['kind']);
    }

    public function testHoneypotIsSilentAndWritesNothing(): void
    {
        $r = $this->controller()->handle($this->body(['website' => 'http://spam']), '203.0.113.9');
        $this->assertSame(200, $r['status']);
        $this->assertSame(['ok' => true], $r['body']);
        $this->assertSame(0, $this->rows('quotes'));
        $this->assertSame(0, $this->rows('consents'));
        $this->assertSame(0, $this->turnstile->calls);
    }

    public function testSixthRequestIsRateLimitedNotTheFifth(): void
    {
        $c = $this->controller();
        for ($i = 1; $i <= 5; $i++) {
            $this->assertSame(201, $c->handle($this->body(), '203.0.113.9')['status'], "request $i");
        }
        $r = $c->handle($this->body(), '203.0.113.9');
        $this->assertSame(429, $r['status']);
        $this->assertSame(['ok' => false, 'error' => 'rate_limited'], $r['body']);
        $this->assertSame(5, $this->rows('quotes'));
        $this->assertSame(5, $this->rows('consents'));
        // Another IP is unaffected.
        $this->assertSame(201, $c->handle($this->body(), '203.0.113.10')['status']);
    }

    public function testIpv6AddressesInSameSlash64ShareTheLimit(): void
    {
        $c = $this->controller();
        for ($i = 1; $i <= 5; $i++) {
            $c->handle($this->body(), "2001:db8:1:2::$i");
        }
        $this->assertSame(429, $c->handle($this->body(), '2001:db8:1:2:aaaa::1')['status']);
        $this->assertSame(201, $c->handle($this->body(), '2001:db8:1:3::1')['status']);
    }

    public function testBadRequestsAndHoneypotCountTowardTheLimit(): void
    {
        $c = $this->controller();
        for ($i = 0; $i < 3; $i++) {
            $c->handle($this->body(['name' => '']), '203.0.113.9');
        }
        for ($i = 0; $i < 2; $i++) {
            $c->handle($this->body(['website' => 'x']), '203.0.113.9');
        }
        $this->assertSame(429, $c->handle($this->body(), '203.0.113.9')['status']);
    }

    public function testLimitResetsInNextHourWindow(): void
    {
        $c = $this->controller();
        for ($i = 0; $i < 6; $i++) {
            $c->handle($this->body(), '203.0.113.9');
        }
        $this->now = $this->now->modify('+1 hour');
        $this->assertSame(201, $c->handle($this->body(), '203.0.113.9')['status']);
    }

    public function testRateLimitedRequestWritesNothingAndSkipsTurnstile(): void
    {
        $c = $this->controller();
        for ($i = 0; $i < 5; $i++) {
            $c->handle($this->body(), '203.0.113.9');
        }
        $calls = $this->turnstile->calls;
        $c->handle($this->body(), '203.0.113.9');
        $this->assertSame($calls, $this->turnstile->calls);
        $this->assertSame(5, $this->rows('quotes'));
    }

    public function testOldRateLimitWindowsArePurged(): void
    {
        $old = '2026-12-01 00:00:00';
        $this->pdo->prepare('INSERT INTO rate_limits (key_hash, window_start, hits) VALUES (?, ?, 1)')->execute([str_repeat('a', 64), $old]);
        $this->controller(null, 1)->handle($this->body(), '203.0.113.9');
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM rate_limits WHERE window_start = '$old'")->fetchColumn());
    }

    public function testInvalidTurnstileIs422OnTokenAndStoresNothing(): void
    {
        $this->turnstile->result = false;
        $r = $this->controller()->handle($this->body(), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertSame(['turnstileToken'], array_keys($r['body']['errors']));
        $this->assertSame('No pudimos verificar que es una persona, inténtelo de nuevo', $r['body']['errors']['turnstileToken']);
        $this->assertSame(0, $this->rows('quotes'));
        $this->assertSame(0, $this->rows('consents'));
    }

    public function testSqlInjectionInNameIsStoredAsInertText(): void
    {
        $name = "'; DROP TABLE quotes;--";
        $r = $this->controller()->handle($this->body(['name' => $name]), '203.0.113.9');
        $this->assertSame(201, $r['status']);
        $this->assertSame($name, $this->pdo->query('SELECT name FROM quotes')->fetchColumn());
        $this->assertSame(1, $this->rows('quotes'));
    }

    public function testFailedQuoteInsertRollsBackConsent(): void
    {
        FailingQuotesPdo::$fail = true;
        $r = $this->controller()->handle($this->body(), '203.0.113.9');
        FailingQuotesPdo::$fail = false;
        $this->assertSame(500, $r['status']);
        $this->assertSame(['ok' => false, 'error' => 'server_error'], $r['body']);
        $this->assertSame(0, $this->rows('consents'));
        $this->assertSame(0, $this->rows('quotes'));
        $this->assertSame(['guardia: quote_store_failed'], $this->logs);
    }

    public function testPublicIdCollisionIsRetried(): void
    {
        $ids = ['AAAAAAAAAAAA', 'AAAAAAAAAAAA', 'BBBBBBBBBBBB'];
        $c = $this->controller(function () use (&$ids): string {
            return array_shift($ids);
        });
        $this->assertSame('AAAAAAAAAAAA', $c->handle($this->body(), '1.1.1.1')['body']['quoteId']);
        $this->assertSame('BBBBBBBBBBBB', $c->handle($this->body(), '1.1.1.2')['body']['quoteId']);
        $this->assertSame(2, $this->rows('quotes'));
        $this->assertSame(2, $this->rows('consents'));
    }

    public function testRealIdGeneratorUsesUnambiguousAlphabet(): void
    {
        $gen = new PublicIdGenerator();
        for ($i = 0; $i < 200; $i++) {
            $this->assertMatchesRegularExpression('/^[A-HJ-NP-Za-km-z2-9]{12}$/D', $gen());
        }
    }

    public function testInjectedClockDrivesPurgeAfter(): void
    {
        $this->now = new DateTimeImmutable('2028-02-29 23:59:59', new DateTimeZone('UTC'));
        PriceFixtures::seed($this->pdo, '2028-02-29 12:00:00');
        $this->controller()->handle($this->body(), '203.0.113.9');
        $this->assertSame('2029-02-28', $this->pdo->query('SELECT purge_after FROM quotes')->fetchColumn());
    }

    private function sortedKeys(array $a): array
    {
        $k = array_keys($a);
        sort($k);
        return $k;
    }

    public function testQuoteStoresTheSnapshotAndReturnsIt(): void
    {
        $r = $this->controller()->handle($this->body(), '203.0.113.9');
        $this->assertSame(201, $r['status']);
        $this->assertSame($this->snapshotId, $r['body']['snapshotId']);
        $q = $this->pdo->query('SELECT snapshot_id FROM quotes')->fetch(PDO::FETCH_ASSOC);
        $this->assertSame($this->snapshotId, (int) $q['snapshot_id']);
    }

    public function testNoSnapshotMeansNoQuote(): void
    {
        $this->pdo->exec('DELETE FROM price_references');
        $this->pdo->exec('DELETE FROM price_items');
        $this->pdo->exec('DELETE FROM price_snapshots');
        $r = $this->controller()->handle($this->body(), '203.0.113.9');
        $this->assertSame(503, $r['status']);
        $this->assertSame(['ok' => false, 'error' => 'prices_unavailable'], $r['body']);
        $this->assertSame(0, $this->rows('quotes'));
        $this->assertSame(0, $this->rows('consents'));
        $this->assertSame(0, $this->turnstile->calls ?? 0, 'the Turnstile token must not be spent');
    }

    public function testStaleSnapshotMeansNoQuote(): void
    {
        $this->now = new DateTimeImmutable('2026-12-20 10:30:00', new DateTimeZone('UTC'));
        $this->assertSame(503, $this->controller()->handle($this->body(), '203.0.113.9')['status']);
        $this->assertSame(0, $this->rows('quotes'));
    }

    public function testOldSnapshotIdGetsPriceChangedWithNewPrices(): void
    {
        $units = PriceFixtures::units();
        $units['camara_basico'] += 5000;
        $new = PriceFixtures::seed($this->pdo, '2026-12-04 08:00:00', $units); // published "after" in id order, 26 h before now
        $r = $this->controller()->handle($this->body(['snapshotId' => $this->snapshotId]), '203.0.113.9');
        $this->assertSame(409, $r['status']);
        $this->assertSame('prices_changed', $r['body']['error']);
        $this->assertSame($new, $r['body']['snapshotId']);
        $this->assertSame($units, $r['body']['items']);
        $this->assertSame(0, $this->rows('quotes'));
    }

    public function testRecentlyReplacedSnapshotIsStillHonoured(): void
    {
        $units = PriceFixtures::units();
        $units['camara_estandar'] += 9000;
        PriceFixtures::seed($this->pdo, '2026-12-05 10:00:00', $units); // replaced 30 minutes ago
        $r = $this->controller()->handle($this->body(['snapshotId' => $this->snapshotId]), '203.0.113.9');
        $expected = CameraEstimator::estimate(['property' => 'casa', 'zones' => ['patio', 'entrada'], 'cameras' => 3, 'level' => 'estandar'], $this->rules, PriceFixtures::units());
        $this->assertSame(201, $r['status']);
        $this->assertSame($expected['totalCop'], $r['body']['estimate']['totalCop']);
        $this->assertSame($this->snapshotId, $r['body']['snapshotId']);
    }

    /** @return array<string, array{0: mixed}> */
    public static function badSnapshotIds(): array
    {
        return ['text' => ['abc'], 'negative' => [-1], 'zero' => [0], 'float' => [1.5], 'array' => [[1]], 'bool' => [true]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badSnapshotIds')]
    public function testBadSnapshotIdIsA422(mixed $bad): void
    {
        $r = $this->controller()->handle($this->body(['snapshotId' => $bad]), '203.0.113.9');
        $this->assertSame(422, $r['status']);
        $this->assertArrayHasKey('snapshotId', $r['body']['errors']);
        $this->assertSame(0, $this->rows('quotes'));
    }

    public function testUnknownSnapshotIdGetsPriceChanged(): void
    {
        $r = $this->controller()->handle($this->body(['snapshotId' => 424242]), '203.0.113.9');
        $this->assertSame(409, $r['status']);
        $this->assertSame($this->snapshotId, $r['body']['snapshotId']);
    }
}
