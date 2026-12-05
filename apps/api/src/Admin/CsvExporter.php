<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

/**
 * RFC 4180 CSV (CRLF, UTF-8 with BOM for Excel) with a fixed header. Text cells that a
 * spreadsheet could read as a formula (leading = + - @ TAB CR, OWASP) get a leading quote.
 * Integer columns are written as plain integers and never altered.
 */
final class CsvExporter
{
    /** column => [header, integer?] */
    private const COLUMNS = [
        'public_id' => ['ID', false],
        'created_at' => ['Fecha (UTC)', false],
        'name' => ['Nombre', false],
        'email' => ['Correo', false],
        'phone' => ['Telefono', false],
        'municipio' => ['Municipio', false],
        'property' => ['Tipo de lugar', false],
        'zones' => ['Zonas', false],
        'cameras' => ['Camaras', true],
        'level' => ['Nivel', false],
        'estimate_cop' => ['Total estimado COP', true],
        'status' => ['Estado', false],
    ];

    /** @param list<array<string, mixed>> $rows */
    public static function toCsv(array $rows): string
    {
        $out = "\xEF\xBB\xBF" . self::line(array_map(static fn (array $c): string => self::quote(self::neutralize($c[0])), array_values(self::COLUMNS)));
        foreach ($rows as $row) {
            $cells = [];
            foreach (self::COLUMNS as $key => [, $integer]) {
                $v = $row[$key] ?? '';
                if ($integer && (is_int($v) || (is_string($v) && preg_match('/^-?[0-9]{1,19}$/D', $v) === 1))) {
                    $cells[] = (string) $v;
                    continue;
                }
                $cells[] = self::quote(self::neutralize(is_scalar($v) ? (string) $v : ''));
            }
            $out .= self::line($cells);
        }
        return $out;
    }

    public static function neutralize(string $s): string
    {
        return $s !== '' && strpbrk($s[0], "=+-@\t\r") !== false ? "'" . $s : $s;
    }

    private static function quote(string $s): string
    {
        return strpbrk($s, ",\"\r\n") !== false ? '"' . str_replace('"', '""', $s) . '"' : $s;
    }

    /** @param list<string> $cells */
    private static function line(array $cells): string
    {
        return implode(',', $cells) . "\r\n";
    }
}
