<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

/**
 * RFC 4180 CSV (CRLF, UTF-8 with BOM for Excel) with a fixed header. Text cells that a
 * spreadsheet could read as a formula (leading = + - @ TAB CR LF, OWASP, also fullwidth and after
 * leading spaces/NBSP/BOM) get a leading quote.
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
        'follow_up' => ['Seguimiento', false],
        'admin_note' => ['Nota interna', false],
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
        if ($s === '') {
            return $s;
        }
        // Leading spaces, no-break spaces and BOM/zero-width characters are skipped before looking at
        // the first real character; fullwidth = + - @ are treated like their ASCII forms. Invalid
        // UTF-8 (preg_match returns false) is neutralized too.
        $m = preg_match('/^[ \x{00A0}\x{FEFF}\x{200B}-\x{200D}\x{2060}]*[=+\-@\t\r\n\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]/u', $s);
        return $m === 0 ? $s : "'" . $s;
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
