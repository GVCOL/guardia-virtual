<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pricing;

use Guardia\Api\Pricing\PriceItems;
use Guardia\Api\Pricing\PriceValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PriceValidatorTest extends TestCase
{
    /** @param list<string> $prices */
    private static function post(array $over = [], array $prices = ['100000', '110000', '120000']): array
    {
        $post = ['cost' => [], 'discount' => [], 'ref' => []];
        foreach (PriceItems::KEYS as $k) {
            $post['cost'][$k] = '70000';
            $post['discount'][$k] = '10';
            $post['ref'][$k] = [];
            foreach ($prices as $i => $p) {
                $post['ref'][$k][$i] = ['price' => $p, 'source' => "https://tienda.example/$i"];
            }
        }
        return array_replace_recursive($post, $over);
    }

    /** @return array<string, array{0:string, 1:?int}> */
    public static function copCases(): array
    {
        return [
            'dots' => ['1.200.000', 1200000],
            'plain' => ['1200000', 1200000],
            'dollar and spaces' => [' $ 1.200.000 ', 1200000],
            'comma decimal' => ['1,5', null],
            'negative' => ['-5', null],
            'zero' => ['0', null],
            'letters' => ['abc', null],
            'empty' => ['', null],
            'bad grouping' => ['12.34', null],
        ];
    }

    #[DataProvider('copCases')]
    public function testParseCop(string $raw, ?int $expected): void
    {
        $this->assertSame($expected, PriceValidator::parseCop($raw));
    }

    public function testValidInputProducesItems(): void
    {
        $r = PriceValidator::validate(self::post(), 10, null);
        $this->assertSame([], $r['errors']);
        $this->assertSame([], $r['warnings']);
        $this->assertCount(6, $r['items']);
        $this->assertSame(110000, $r['items']['camara_basico']['referenceCop']);
        $this->assertSame(99000, $r['items']['camara_basico']['unitCop']);
        $this->assertCount(3, $r['items']['camara_basico']['refs']);
    }

    public function testFewerThanThreeReferencesIsAnError(): void
    {
        $post = self::post(['ref' => ['camara_basico' => [2 => ['price' => '', 'source' => '']]]]);
        $r = PriceValidator::validate($post, 10, null);
        $this->assertArrayHasKey('ref.camara_basico', $r['errors']);
    }

    public function testPriceWithoutSourceOrSourceWithoutPriceIsAnError(): void
    {
        $r = PriceValidator::validate(self::post(['ref' => ['camara_basico' => [0 => ['source' => '']]]]), 10, null);
        $this->assertSame([], $r['errors'], 'a price with an empty source is allowed');
        $r = PriceValidator::validate(self::post(['ref' => ['camara_basico' => [3 => ['price' => '', 'source' => 'solo fuente']]]]), 10, null);
        $this->assertArrayHasKey('ref.camara_basico.3.price', $r['errors']);
    }

    /** @return array<string, array{0:string, 1:bool}> */
    public static function sources(): array
    {
        return [
            'https url' => ['https://tienda.example/x', true],
            'plain text' => ['Mercado Libre, vendedor X', true],
            'javascript' => ['javascript:alert(1)', false],
            'http url' => ['http://tienda.example/x', false],
            'data url' => ['data://text/html,x', false],
            'too long' => [str_repeat('a', 256), false],
            'control char' => ["abc\x00def", false],
            'html as text' => ['<script>alert(1)</script>', true],
        ];
    }

    #[DataProvider('sources')]
    public function testSources(string $source, bool $ok): void
    {
        $post = self::post(['ref' => ['camara_basico' => [0 => ['source' => $source]]]]);
        $r = PriceValidator::validate($post, 10, null);
        $this->assertSame($ok, !isset($r['errors']['ref.camara_basico.0.source']));
    }

    public function testDiscountAndCostBounds(): void
    {
        $r = PriceValidator::validate(self::post(['discount' => ['camara_basico' => '51'], 'cost' => ['grabador_basico' => '']]), 10, null);
        $this->assertArrayHasKey('discount.camara_basico', $r['errors']);
        $this->assertArrayHasKey('cost.grabador_basico', $r['errors']);
        $r = PriceValidator::validate(self::post(['discount' => ['camara_basico' => '0']]), 10, null);
        $this->assertArrayNotHasKey('discount.camara_basico', $r['errors']);
    }

    public function testMissingKeysOrNonStringValuesDoNotCrash(): void
    {
        $r = PriceValidator::validate([], 10, null);
        $this->assertNotSame([], $r['errors']);
        $r = PriceValidator::validate(['cost' => 'x', 'discount' => [['a']], 'ref' => 5], 10, null);
        $this->assertNotSame([], $r['errors']);
    }

    public function testOutlierWarning(): void
    {
        $r = PriceValidator::validate(self::post(['ref' => ['camara_basico' => [2 => ['price' => '500000']]]]), 10, null);
        $this->assertSame([], $r['errors']);
        $this->assertNotEmpty(array_filter($r['warnings'], static fn (string $w): bool => str_contains($w, 'Cámara básica')));
    }

    public function testBigChangeAgainstPreviousWarns(): void
    {
        $prev = array_fill_keys(PriceItems::KEYS, 99000);
        $prev['camara_basico'] = 80000; // 99000 vs 80000 = +23.75 %
        $r = PriceValidator::validate(self::post(), 10, $prev);
        $this->assertCount(1, $r['warnings']);
    }

    public function testFloorAppliedWarnsAndNeverGoesBelowTheFloor(): void
    {
        $r = PriceValidator::validate(self::post(['cost' => ['camara_basico' => '95000']], ['100000', '100000', '100000']), 10, null);
        $this->assertTrue($r['items']['camara_basico']['floorApplied']);
        $this->assertSame(104500, $r['items']['camara_basico']['unitCop']);
        $this->assertNotEmpty($r['warnings']);
    }
}
