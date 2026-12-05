<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use Guardia\Api\Http\Validator;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\Rules;
use Guardia\Api\Repo\QuoteRepository;
use Guardia\Api\Tests\Support\Paths;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    #[DataProvider('phones')]
    public function testPhoneNormalization(mixed $in, ?string $out): void
    {
        $this->assertSame($out, Validator::normalizePhone($in));
    }

    public static function phones(): array
    {
        return [
            ['3001234567', '3001234567'],
            ['300 123 4567', '3001234567'],
            ['300-123-4567', '3001234567'],
            ['+57 300 123 4567', '3001234567'],
            ['573001234567', '3001234567'],
            ['+573001234567', '3001234567'],
            ['  3101234567 ', '3101234567'],
            ['2001234567', null],
            ['300123456', null],
            ['30012345678', null],
            ['30012a4567', null],
            ['+58 300 123 4567', null],
            ['(300) 123 4567', null],
            ["3001234567\n", "3001234567"],
            ["3001234567\n3001234567", null],
            [3001234567, null],
            [null, null],
            ['', null],
        ];
    }

    #[DataProvider('purgeCases')]
    public function testPurgeAfterIsSameDayNextYear(string $created, string $expected): void
    {
        $this->assertSame($expected, QuoteRepository::purgeAfter(new \DateTimeImmutable($created, new \DateTimeZone('UTC'))));
    }

    public static function purgeCases(): array
    {
        return [
            ['2026-12-05 10:30:00', '2027-12-05'],
            ['2026-02-28 23:59:59', '2027-02-28'],
            ['2027-08-31 00:00:00', '2028-08-31'],
            ['2026-12-31 23:00:00', '2027-12-31'],
            // PHP '+1 year' would give 2029-03-01 here; we clamp to the last day of February.
            ['2028-02-29 12:00:00', '2029-02-28'],
        ];
    }

    public function testPurgeAfterUsesUtcDate(): void
    {
        $d = new \DateTimeImmutable('2026-12-05 22:00:00', new \DateTimeZone('America/Bogota')); // 2026-12-06 03:00 UTC
        $this->assertSame('2027-12-06', QuoteRepository::purgeAfter($d));
    }

    private function validator(): Validator
    {
        return new Validator(
            Rules::load(Paths::RULES),
            ['Medellín'],
            ['2026-12' => str_repeat('a', 64)],
            CameraEstimator::estimate(...),
        );
    }

    private function valid(array $over = []): array
    {
        $contact = ['name' => 'Ana', 'email' => 'a@b.co', 'phone' => '3001234567'];
        foreach (['name', 'email', 'phone'] as $k) {
            if (array_key_exists($k, $over)) {
                $contact[$k] = $over[$k];
                unset($over[$k]);
            }
        }
        return array_replace([
            'kind' => 'cameras',
            'details' => ['property' => 'casa', 'zones' => ['patio'], 'cameras' => 2, 'level' => 'basico'],
            'municipio' => 'Medellín', 'contact' => $contact,
            'consent' => ['accepted' => true, 'policyVersion' => '2026-12'], 'turnstileToken' => 't',
        ], $over);
    }

    public function testValidBodyHasNoErrors(): void
    {
        $this->assertSame([], $this->validator()->validate($this->valid())['errors']);
    }

    #[DataProvider('badFields')]
    public function testBadFields(array $over, string $field): void
    {
        $this->assertArrayHasKey($field, $this->validator()->validate($this->valid($over))['errors']);
    }

    public static function badFields(): array
    {
        $d = ['property' => 'casa', 'zones' => ['patio'], 'cameras' => 2, 'level' => 'basico'];
        return [
            'name 1 char' => [['name' => 'A'], 'name'],
            'name 121 chars' => [['name' => str_repeat('a', 121)], 'name'],
            'name control char' => [['name' => "Ana\x00"], 'name'],
            'name newline' => [['name' => "Ana\nPerez"], 'name'],
            'name bidi override' => [['name' => "Ana\u{202E}x"], 'name'],
            'name invalid utf8' => [['name' => "Ana\xC3\x28"], 'name'],
            'name not string' => [['name' => ['a']], 'name'],
            'email newline' => [['email' => "a@b.co\nBcc: x@y.z"], 'email'],
            'email too long' => [['email' => str_repeat('a', 185) . '@b.com'], 'email'],
            'email not string' => [['email' => 5], 'email'],
            'cameras float' => [['details' => ['cameras' => 2.0] + $d], 'cameras'],
            'cameras string' => [['details' => ['cameras' => '2'] + $d], 'cameras'],
            'cameras zero' => [['details' => ['cameras' => 0] + $d], 'cameras'],
            'cameras 17' => [['details' => ['cameras' => 17] + $d], 'cameras'],
            'zones duplicate' => [['details' => ['zones' => ['patio', 'patio']] + $d], 'zones'],
            'zones empty' => [['details' => ['zones' => []] + $d], 'zones'],
            'zones string' => [['details' => ['zones' => 'patio'] + $d], 'zones'],
            'details extra key' => [['details' => $d + ['x' => 1]], 'details'],
            'details missing' => [['details' => null], 'details'],
            'details list' => [['details' => [1, 2]], 'details'],
            'contact missing' => [['contact' => null], 'contact'],
            'contact list' => [['contact' => ['a', 'b']], 'contact'],
            'contact extra key' => [['contact' => ['name' => 'Ana', 'email' => 'a@b.co', 'phone' => '3001234567', 'x' => 1]], 'contact'],
            'kind missing' => [['kind' => null], 'kind'],
            'token empty' => [['turnstileToken' => ''], 'turnstileToken'],
            'token huge' => [['turnstileToken' => str_repeat('a', 2049)], 'turnstileToken'],
            'consent extra key' => [['consent' => ['accepted' => true, 'policyVersion' => '2026-12', 'x' => 1]], 'consent'],
        ];
    }
}
