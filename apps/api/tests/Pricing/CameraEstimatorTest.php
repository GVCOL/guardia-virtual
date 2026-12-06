<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pricing;

use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\Rules;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CameraEstimatorTest extends TestCase
{
    private const PRICING_DIR = __DIR__ . '/../../../../packages/pricing';

    private static function prices(): array
    {
        return json_decode(
            (string) file_get_contents(self::PRICING_DIR . '/fixtures/cameras-prices.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
    }

    private static function rules(): array
    {
        return Rules::load(self::PRICING_DIR . '/rules/cameras.json');
    }

    /** @return array<string, array{0: array, 1: int, 2: array}> */
    public static function fixtureCases(): array
    {
        $cases = json_decode(
            (string) file_get_contents(self::PRICING_DIR . '/fixtures/cameras-cases.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $out = [];
        foreach ($cases as $i => $c) {
            $out["#$i {$c['input']['property']}/{$c['input']['level']}/{$c['input']['cameras']}"] =
                [$c['input'], $c['expectedTotalCop'], $c['expectedBreakdown']];
        }
        return $out;
    }

    #[DataProvider('fixtureCases')]
    public function testFixtureCases(array $input, int $total, array $breakdown): void
    {
        $rules = self::rules();
        $e = CameraEstimator::estimate($input, $rules, self::prices());
        $this->assertSame($total, $e['totalCop']);
        $this->assertSame(0, $e['totalCop'] % 1000);
        $this->assertSame($breakdown, $e['breakdown']);
        $this->assertSame($total, array_sum(array_column($e['breakdown'], 'amountCop')));
        $this->assertSame($rules['meta']['version'], $e['rulesVersion']);
    }

    public function testHasRequiredCoverage(): void
    {
        $this->assertGreaterThanOrEqual(8, count(self::fixtureCases()));
    }

    /** @return array<string, array{0: array, 1: string}> */
    public static function errorCases(): array
    {
        $base = ['property' => 'casa', 'zones' => ['entrada'], 'cameras' => 2, 'level' => 'basico'];
        return [
            'cameras 0' => [['cameras' => 0] + $base, 'cameras_out_of_range'],
            'cameras 17' => [['cameras' => 17] + $base, 'cameras_out_of_range'],
            'cameras 1.5' => [['cameras' => 1.5] + $base, 'cameras_out_of_range'],
            'cameras string' => [['cameras' => '4'] + $base, 'cameras_out_of_range'],
            'cameras float 4.0' => [['cameras' => 4.0] + $base, 'cameras_out_of_range'],
            'cameras null' => [['cameras' => null] + $base, 'cameras_out_of_range'],
            'cameras bool' => [['cameras' => true] + $base, 'cameras_out_of_range'],
            'cameras missing' => [['property' => 'casa', 'zones' => ['entrada'], 'level' => 'basico'], 'cameras_out_of_range'],
            'zones empty' => [['zones' => []] + $base, 'zones_empty'],
            'zones not list' => [['zones' => ['a' => 'entrada']] + $base, 'zones_empty'],
            'zones string' => [['zones' => 'entrada'] + $base, 'zones_empty'],
            'unknown level' => [['level' => 'oro'] + $base, 'unknown_level'],
            'unknown property' => [['property' => 'castillo'] + $base, 'unknown_property'],
            'unknown zone' => [['zones' => ['techo']] + $base, 'unknown_zone'],
            'proto-ish property' => [['property' => 'constructor'] + $base, 'unknown_property'],
            'proto-ish level' => [['level' => '__proto__'] + $base, 'unknown_level'],
            'proto-ish zone' => [['zones' => ['toString']] + $base, 'unknown_zone'],
            'non-string property' => [['property' => 1] + $base, 'unknown_property'],
            'property checked first' => [['property' => 'x', 'level' => 'y', 'zones' => []], 'unknown_property'],
        ];
    }

    #[DataProvider('errorCases')]
    public function testRejectsInvalidInput(array $input, string $code): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($code);
        CameraEstimator::estimate($input, self::rules(), self::prices());
    }

    /** @return array<string, array{0: callable(array): array}> */
    public static function invalidRules(): array
    {
        return [
            'extra key' => [static fn (array $r): array => $r + ['extra' => 1]],
            'missing key' => [static function (array $r): array {
                unset($r['levels']['premium']['installPerCameraCop']);
                return $r;
            }],
            '3-decimal multiplier' => [static function (array $r): array {
                $r['propertyMultiplier']['casa'] = 1.005;
                return $r;
            }],
            'max < min' => [static function (array $r): array {
                $r['limits']['maxCameras'] = 0;
                return $r;
            }],
            'non-integer amount' => [static function (array $r): array {
                $r['levels']['basico']['installPerCameraCop'] = 1000.5;
                return $r;
            }],
        ];
    }

    #[DataProvider('invalidRules')]
    public function testRulesRejectInvalid(callable $mutate): void
    {
        $this->expectException(InvalidArgumentException::class);
        Rules::validate($mutate(self::rules()));
    }

    public function testValidationOrder(): void
    {
        $base = ['property' => 'casa', 'zones' => ['entrada'], 'cameras' => 2, 'level' => 'basico'];
        $cases = [
            [['level' => 'oro', 'zones' => []] + $base, 'unknown_level'],
            [['zones' => ['techo'], 'cameras' => 99] + $base, 'unknown_zone'],
            [['zones' => [], 'cameras' => 99] + $base, 'zones_empty'],
        ];
        foreach ($cases as [$input, $code]) {
            try {
                CameraEstimator::estimate($input, self::rules(), self::prices());
                $this->fail("expected $code");
            } catch (InvalidArgumentException $e) {
                $this->assertSame($code, $e->getMessage());
            }
        }
    }

    /** @return array<string, array{0: array}> */
    public static function badPrices(): array
    {
        $p = self::prices();
        $missing = $p;
        unset($missing['camara_basico']);
        return [
            'missing' => [$missing],
            'float' => [array_merge($p, ['grabador_premium' => 1000.5])],
            'zero' => [array_merge($p, ['camara_estandar' => 0])],
            'negative' => [array_merge($p, ['grabador_basico' => -5])],
        ];
    }

    #[DataProvider('badPrices')]
    public function testRejectsBadPrices(array $prices): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('prices_invalid');
        $input = ['property' => 'casa', 'zones' => ['entrada'], 'cameras' => 1, 'level' => 'basico'];
        CameraEstimator::estimate($input, self::rules(), $prices);
    }
}
