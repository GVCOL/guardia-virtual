<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use Guardia\Api\Admin\CsvExporter;
use PHPUnit\Framework\TestCase;

final class CsvExporterTest extends TestCase
{
    /** @return array<string, mixed> */
    private function row(array $over = []): array
    {
        return $over + [
            'public_id' => 'ABC123def456', 'created_at' => '2026-12-05 10:00:00', 'name' => 'Ana',
            'email' => 'ana@example.com', 'phone' => '3001234567', 'municipio' => 'Medellín',
            'property' => 'casa', 'zones' => 'patio,entrada', 'cameras' => 3, 'level' => 'estandar',
            'estimate_cop' => 1500000, 'status' => 'notified',
        ];
    }

    /** @return list<list<string>> */
    private function parse(string $csv): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $h = fopen('php://memory', 'r+');
        fwrite($h, substr($csv, 3));
        rewind($h);
        $out = [];
        while (($r = fgetcsv($h, null, ',', '"', '')) !== false) {
            $out[] = $r;
        }
        return $out;
    }

    public function testFormulaIsNeutralized(): void
    {
        $rows = $this->parse(CsvExporter::toCsv([$this->row(['name' => '=HYPERLINK("http://evil","x")'])]));
        $this->assertSame('\'=HYPERLINK("http://evil","x")', $rows[1][2]);
    }

    public function testAllDangerousLeadingCharsAreNeutralized(): void
    {
        foreach (['=1+1', '+1', '-1', '@SUM(A1)', "\tx", "\rx"] as $bad) {
            $rows = $this->parse(CsvExporter::toCsv([$this->row(['municipio' => $bad, 'email' => $bad])]));
            $this->assertSame("'" . $bad, $rows[1][5], json_encode($bad));
            $this->assertSame("'" . $bad, $rows[1][3]);
        }
        $this->assertSame('a=b', CsvExporter::neutralize('a=b'));
        $this->assertSame('', CsvExporter::neutralize(''));
    }

    public function testIntegerColumnsStayIntegers(): void
    {
        $csv = CsvExporter::toCsv([$this->row(['cameras' => 4, 'estimate_cop' => -1500])]);
        $rows = $this->parse($csv);
        $this->assertSame('4', $rows[1][8]);
        $this->assertSame('-1500', $rows[1][10]);
        $this->assertStringContainsString(',-1500,', $csv);
        // A text column that looks like a negative number is still neutralized.
        $this->assertSame("'-1500", $this->parse(CsvExporter::toCsv([$this->row(['phone' => '-1500'])]))[1][4]);
    }

    public function testRfc4180QuotingCrlfAndFixedHeader(): void
    {
        $csv = CsvExporter::toCsv([$this->row(['name' => "Ana \"la\", de\nMedellín"])]);
        $this->assertStringContainsString("\r\n", $csv);
        $this->assertStringContainsString('"Ana ""la"", de' . "\n" . 'Medellín"', $csv);
        $rows = $this->parse($csv);
        $this->assertSame(['ID', 'Fecha (UTC)', 'Nombre', 'Correo', 'Telefono', 'Municipio', 'Tipo de lugar', 'Zonas', 'Camaras', 'Nivel', 'Total estimado COP', 'Estado', 'Seguimiento', 'Nota interna'], $rows[0]);
        $this->assertSame("Ana \"la\", de\nMedellín", $rows[1][2]);
        $this->assertCount(2, $rows);
        $this->assertStringEndsWith("\r\n", $csv);
    }

    public function testEmptyExportHasOnlyHeader(): void
    {
        $this->assertCount(1, $this->parse(CsvExporter::toCsv([])));
    }

    public function testHiddenAndFullwidthFormulaStartsAreNeutralized(): void
    {
        foreach (["\nx", ' =1+1', "\u{00A0}=1", "\u{FEFF}@x", "  \u{00A0}-2", "\u{FF1D}SUM(A1)", "\u{FF0B}1", "\u{FF0D}1", "\u{FF20}x", "\u{200B}=1", "\xFF=bad utf8"] as $bad) {
            $this->assertSame("'" . $bad, CsvExporter::neutralize($bad), bin2hex($bad));
        }
        foreach (['Ana', ' Ana', "\u{00A0}Medellín", 'a-b', 'x@example.com', 'Ｍedellín'] as $fine) {
            $this->assertSame($fine, CsvExporter::neutralize($fine));
        }
        $csv = CsvExporter::toCsv([$this->row(['name' => ' =1', 'cameras' => 2, 'estimate_cop' => -7])]);
        $this->assertSame("' =1", $this->parse($csv)[1][2]);
        $this->assertStringContainsString(',2,', $csv);
        $this->assertStringContainsString(',-7,', $csv);
    }
}
