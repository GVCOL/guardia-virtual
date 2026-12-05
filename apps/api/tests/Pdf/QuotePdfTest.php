<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pdf;

use Guardia\Api\Pdf\QuotePdf;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\Rules;
use PHPUnit\Framework\TestCase;

final class QuotePdfTest extends TestCase
{
    private array $rules;

    protected function setUp(): void
    {
        $this->rules = Rules::load(__DIR__ . '/../../rules/cameras.json');
    }

    private function pdf(): QuotePdf
    {
        return new QuotePdf($this->rules, __DIR__ . '/../../templates');
    }

    private function quote(array $over = []): array
    {
        $base = [
            'public_id' => 'ABCDEFGH2345', 'created_at' => '2026-12-05 10:30:00',
            'name' => 'Ana Pérez', 'municipio' => 'Medellín', 'property' => 'casa',
            'zones' => 'entrada,patio', 'cameras' => 3, 'level' => 'estandar',
            'rules_version' => $this->rules['meta']['version'],
        ];
        $q = array_replace($base, $over);
        $q['estimate_cop'] ??= CameraEstimator::estimate([
            'property' => $q['property'], 'zones' => explode(',', $q['zones']),
            'cameras' => $q['cameras'], 'level' => $q['level'],
        ], $this->rules)['totalCop'];
        return $q;
    }

    /** Texto de los operadores Tj/TJ de los streams Flate; requiere PDF sin subconjunto de fuente (UTF-16BE). */
    private function text(string $pdf): string
    {
        $out = '';
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m);
        foreach ($m[1] as $s) {
            $raw = @gzuncompress($s);
            if ($raw === false) {
                continue;
            }
            preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*Tj|\[(.*?)\]\s*TJ/s', $raw, $t, PREG_SET_ORDER);
            foreach ($t as $x) {
                $lit = ($x[1] ?? '') !== '' ? [$x[1]] : [];
                if (($x[2] ?? '') !== '') {
                    preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/s', $x[2], $p);
                    $lit = $p[1];
                }
                foreach ($lit as $l) {
                    $out .= mb_convert_encoding(stripcslashes($l), 'UTF-8', 'UTF-16BE');
                }
                $out .= ' ';
            }
        }
        return $out;
    }

    private function unsubset(): QuotePdf
    {
        return new QuotePdf($this->rules, __DIR__ . '/../../templates', new \Guardia\Api\Pdf\CompanyContact(), false);
    }

    public function testIsPdfLetterAndSmall(): void
    {
        $out = $this->pdf()->render($this->quote());
        $this->assertStringStartsWith('%PDF-', $out);
        $this->assertStringContainsString('/MediaBox [0.000 0.000 612.000 792.000]', $out);
        $this->assertLessThan(500 * 1024, strlen($out));
    }

    public function testHtmlEscapesInputsAndKeepsRequiredContent(): void
    {
        $name = 'María "Peña" <b>x</b>';
        $html = $this->pdf()->html([
            'logo' => 'x.jpg', 'name' => $name, 'municipio' => '<i>Bello</i>', 'property' => 'Casa', 'level' => 'Básico',
            'zones' => 'Entrada', 'cameras' => '2', 'rows' => [['label' => '<u>a</u>', 'amount' => '$1']],
            'total' => '$2', 'issued' => '05/12/2026', 'validUntil' => '20/12/2026', 'validityDays' => 15,
            'reference' => '', 'contact' => new \Guardia\Api\Pdf\CompanyContact(),
        ]);
        $this->assertStringContainsString('María &quot;Peña&quot; &lt;b&gt;x&lt;/b&gt;', $html);
        foreach (['<b>x', '<i>', '<u>'] as $raw) {
            $this->assertStringNotContainsString($raw, $html);
        }
        $this->assertStringContainsString('La instalación está incluida', $html);
    }

    public function testNameAppearsLiterallyInExtractedText(): void
    {
        $out = $this->unsubset()->render($this->quote(['name' => 'María "Peña" <b>x</b>']));
        $text = $this->text($out);
        $this->assertNotSame('', $text, 'no text extracted');
        $this->assertStringContainsString('María "Peña" <b>x</b>', $text);
        $this->assertStringContainsString('La instalación está incluida', $text);
    }

    public function testBreakdownShownWhenRulesMatchAndOmittedOtherwise(): void
    {
        $with = $this->text($this->unsubset()->render($this->quote()));
        $this->assertStringContainsString('Grabador', $with);
        $without = $this->text($this->unsubset()->render($this->quote(['rules_version' => 'otra'])));
        $this->assertStringNotContainsString('Grabador', $without);
        $this->assertStringContainsString('Total estimado', $without);
    }

    public function testSixteenCamerasValidOneOrTwoPages(): void
    {
        $zones = 'entrada,patio,parqueadero,caja,bodega,pasillo';
        $out = $this->pdf()->render($this->quote(['cameras' => 16, 'zones' => $zones, 'property' => 'edificio', 'level' => 'premium']));
        $this->assertStringStartsWith('%PDF-', $out);
        $pages = preg_match_all('#/Type\s*/Page\b(?!s)#', $out);
        $this->assertContains($pages, [1, 2]);
        $this->assertLessThan(500 * 1024, strlen($out));
    }
}
