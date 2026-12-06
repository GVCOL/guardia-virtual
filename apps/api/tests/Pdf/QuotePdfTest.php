<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Pdf;

use Guardia\Api\Pdf\CompanyContact;
use Guardia\Api\Pdf\PdfRenderException;
use Guardia\Api\Pdf\QuotePdf;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\Rules;
use Guardia\Api\Tests\Support\Paths;
use Guardia\Api\Tests\Support\PriceFixtures;
use PHPUnit\Framework\TestCase;

final class QuotePdfTest extends TestCase
{
    private array $rules;

    protected function setUp(): void
    {
        $this->rules = Rules::load(Paths::RULES);
    }

    /** @return \Closure(int): ?array{publishedAt: \DateTimeImmutable, units: array<string,int>} snapshot 7 exists, nothing else */
    public static function snap(): \Closure
    {
        return static fn (int $id): ?array => $id === 7
            ? ['publishedAt' => new \DateTimeImmutable('2026-12-05 09:00:00', new \DateTimeZone('UTC')), 'units' => PriceFixtures::units()]
            : null;
    }

    private function pdf(): QuotePdf
    {
        return new QuotePdf($this->rules, __DIR__ . '/../../templates', snapshotFor: self::snap());
    }

    private function quote(array $over = []): array
    {
        $base = [
            'public_id' => 'ABCDEFGH2345', 'created_at' => '2026-12-05 10:30:00',
            'name' => 'Ana Pérez', 'municipio' => 'Medellín', 'property' => 'casa',
            'zones' => 'entrada,patio', 'cameras' => 3, 'level' => 'estandar',
            'rules_version' => $this->rules['meta']['version'], 'snapshot_id' => 7,
        ];
        $q = array_replace($base, $over);
        $q['estimate_cop'] ??= CameraEstimator::estimate([
            'property' => $q['property'], 'zones' => explode(',', $q['zones']),
            'cameras' => $q['cameras'], 'level' => $q['level'],
        ], $this->rules, PriceFixtures::units())['totalCop'];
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
        return new QuotePdf($this->rules, __DIR__ . '/../../templates', new \Guardia\Api\Pdf\CompanyContact(), false, snapshotFor: self::snap());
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

    public function testConfiguredContactIsPrintedInsteadOfPlaceholder(): void
    {
        $contact = CompanyContact::fromConfig(['phone' => '+57 300 111 2233', 'whatsapp' => '+57 300 999 8877', 'email' => 'c@example.com']);
        $p = new QuotePdf($this->rules, __DIR__ . '/../../templates', $contact, snapshotFor: self::snap());
        $data = [
            'logo' => 'x.jpg', 'name' => 'Ana', 'municipio' => 'Bello', 'property' => 'Casa', 'level' => 'Básico',
            'zones' => 'Entrada', 'cameras' => '2', 'rows' => [], 'total' => '$2', 'issued' => '05/12/2026',
            'validUntil' => '20/12/2026', 'validityDays' => 15, 'reference' => '', 'contact' => $contact,
        ];
        $html = $p->html($data);
        $this->assertStringContainsString('+57 300 111 2233', $html);
        $this->assertStringContainsString('c@example.com', $html);
        $this->assertStringNotContainsString('{{pendiente}}', $html);
        $this->assertStringContainsString('{{pendiente}}', $p->html(['contact' => CompanyContact::fromConfig(null)] + $data));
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
        foreach ([['rules_version' => 'otra'], ['snapshot_id' => null], ['snapshot_id' => 99]] as $over) {
            $without = $this->text($this->unsubset()->render($this->quote($over)));
            $this->assertStringNotContainsString('Grabador', $without, json_encode($over));
            $this->assertStringNotContainsString('Precios del', $without);
            $this->assertStringContainsString('Total estimado', $without);
        }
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

    /** @return array<string, array{array<string, mixed>}> */
    public static function badQuotes(): array
    {
        return [
            'invalid created_at' => [['created_at' => 'no-es-fecha']],
            'missing name' => [['name' => null]],
            'unknown level' => [['level' => 'oro']],
            'unknown property' => [['property' => 'castillo']],
            'unknown zone' => [['zones' => 'azotea']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badQuotes')]
    public function testFailuresSurfaceAsSingleExceptionWithoutLeaks(array $over): void
    {
        $q = $this->quote(['estimate_cop' => 1000]);
        foreach ($over as $k => $v) {
            $v === null ? $q[$k] = null : $q[$k] = $v;
        }
        $level = ob_get_level();
        try {
            $this->pdf()->render($q);
            $this->fail('expected exception');
        } catch (PdfRenderException $e) {
            $this->assertStringNotContainsString('Ana', $e->getMessage() . ($e->getPrevious()?->getMessage() ?? ''));
        }
        $this->assertSame($level, ob_get_level());
    }

    public function testMissingKeyThrowsWithoutWarning(): void
    {
        $q = $this->quote();
        unset($q['cameras']);
        $this->expectException(PdfRenderException::class);
        $this->pdf()->render($q);
    }

    public function testMissingLogoThrows(): void
    {
        $p = new QuotePdf($this->rules, __DIR__ . '/../../templates', new CompanyContact(), true, '/nonexistent/logo.jpg', self::snap());
        $this->expectException(PdfRenderException::class);
        $this->expectExceptionMessage('pdf_logo_missing');
        $p->render($this->quote());
    }

    public function testNoOutputLeaksEvenOnFailure(): void
    {
        ob_start();
        $err = ini_set('display_errors', '1');
        try {
            try {
                $this->pdf()->render($this->quote(['level' => 'oro', 'estimate_cop' => 1000]));
            } catch (PdfRenderException) {
            }
            $this->pdf()->render($this->quote());
            $leak = (string) ob_get_contents();
        } finally {
            ini_set('display_errors', (string) $err);
            ob_end_clean();
        }
        $this->assertSame('', $leak);
    }

    public function testRemoteAndPhpAccessDisabled(): void
    {
        $o = $this->pdf()->dompdfOptions();
        $this->assertFalse($o->getIsRemoteEnabled());
        $this->assertFalse($o->getIsPhpEnabled());
        $this->assertSame(['file://'], array_keys($o->getAllowedProtocols()));
        $this->assertSame(realpath(__DIR__ . '/../../templates'), $o->getChroot()[0] ?? null);
    }

    public function testShowsThePriceDateAndTheRulesValidity(): void
    {
        $text = $this->text($this->unsubset()->render($this->quote()));
        $this->assertStringContainsString('Precios del 05/12/2026', $text);
        $this->assertStringContainsString('Vigencia del estimado: ' . $this->rules['pricing']['quoteValidDays'] . ' días, hasta el 08/12/2026', $text);
    }
}
