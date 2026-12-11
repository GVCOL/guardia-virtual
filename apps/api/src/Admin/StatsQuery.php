<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use PDO;

/** Read-only aggregates for the statistics page. Days are Bogota days (UTC-5, no DST). */
final class StatsQuery
{
    public const RANGES = [7, 30, 90];
    public const TOP = 8;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<string> every Y-m-d from $from to $to inclusive */
    public static function days(string $from, string $to): array
    {
        $out = [];
        for ($d = new \DateTimeImmutable($from); $d->format('Y-m-d') <= $to; $d = $d->modify('+1 day')) {
            $out[] = $d->format('Y-m-d');
        }
        return $out;
    }

    /** @return array<string, array{views: int, visits: int}> by day, zero-filled */
    public function visitsByDay(string $from, string $to): array
    {
        $rows = $this->all(
            "SELECT day, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visits FROM page_hits WHERE event = 'view' AND day BETWEEN ? AND ? GROUP BY day",
            [$from, $to]
        );
        $by = [];
        foreach ($rows as $r) {
            $by[(string) $r['day']] = ['views' => (int) $r['views'], 'visits' => (int) $r['visits']];
        }
        $out = [];
        foreach (self::days($from, $to) as $d) {
            $out[$d] = $by[$d] ?? ['views' => 0, 'visits' => 0];
        }
        return $out;
    }

    /** @return array<string, array{quotes: int, cop: int}> by day, zero-filled */
    public function quotesByDay(string $from, string $to): array
    {
        $rows = $this->all(
            'SELECT DATE(created_at - INTERVAL 5 HOUR) AS d, COUNT(*) AS n, COALESCE(SUM(estimate_cop), 0) AS cop FROM quotes'
            . ' WHERE DATE(created_at - INTERVAL 5 HOUR) BETWEEN ? AND ? GROUP BY d',
            [$from, $to]
        );
        $by = [];
        foreach ($rows as $r) {
            $by[(string) $r['d']] = ['quotes' => (int) $r['n'], 'cop' => (int) $r['cop']];
        }
        $out = [];
        foreach (self::days($from, $to) as $d) {
            $out[$d] = $by[$d] ?? ['quotes' => 0, 'cop' => 0];
        }
        return $out;
    }

    /** @return list<array{label: string, value: int}> */
    public function topPages(string $from, string $to): array
    {
        return $this->labelled(
            "SELECT path AS label, COUNT(*) AS value FROM page_hits WHERE event = 'view' AND day BETWEEN ? AND ? GROUP BY path ORDER BY value DESC, path LIMIT " . self::TOP,
            [$from, $to]
        );
    }

    /** @return list<array{label: string, value: int}> external hosts only; direct and own-site visits are not listed */
    public function referrers(string $from, string $to): array
    {
        return $this->labelled(
            "SELECT referrer AS label, COUNT(*) AS value FROM page_hits WHERE event = 'view' AND referrer <> '' AND day BETWEEN ? AND ? GROUP BY referrer ORDER BY value DESC, referrer LIMIT " . self::TOP,
            [$from, $to]
        );
    }

    /** @return list<array{label: string, value: int}> */
    public function quotesByMunicipio(string $from, string $to): array
    {
        return $this->labelled(
            'SELECT municipio AS label, COUNT(*) AS value FROM quotes WHERE DATE(created_at - INTERVAL 5 HOUR) BETWEEN ? AND ?'
            . ' GROUP BY municipio ORDER BY value DESC, municipio LIMIT ' . self::TOP,
            [$from, $to]
        );
    }

    /** @return list<array{label: string, value: int}> */
    public function quotesByLevel(string $from, string $to): array
    {
        return $this->labelled(
            'SELECT level AS label, COUNT(*) AS value FROM quotes WHERE DATE(created_at - INTERVAL 5 HOUR) BETWEEN ? AND ?'
            . ' GROUP BY level ORDER BY value DESC, level',
            [$from, $to]
        );
    }

    /**
     * Funnel in visitor-days (a visitor token only lasts one day): visits, quoter step 2, step 4, quotes sent.
     *
     * @return array{visits: int, step2: int, step4: int, sent: int}
     */
    public function funnel(string $from, string $to): array
    {
        $row = $this->all(
            "SELECT COUNT(DISTINCT CASE WHEN event = 'view' THEN CONCAT(day, visitor) END) AS visits,"
            . " COUNT(DISTINCT CASE WHEN event = 'cotizador_paso_2' THEN CONCAT(day, visitor) END) AS step2,"
            . " COUNT(DISTINCT CASE WHEN event = 'cotizador_paso_4' THEN CONCAT(day, visitor) END) AS step4"
            . ' FROM page_hits WHERE day BETWEEN ? AND ?',
            [$from, $to]
        )[0];
        $sent = $this->all('SELECT COUNT(*) AS n FROM quotes WHERE DATE(created_at - INTERVAL 5 HOUR) BETWEEN ? AND ?', [$from, $to])[0];
        return ['visits' => (int) $row['visits'], 'step2' => (int) $row['step2'], 'step4' => (int) $row['step4'], 'sent' => (int) $sent['n']];
    }

    /** @return array{quotes: int, cop: int} */
    public function quoteTotals(string $from, string $to): array
    {
        $r = $this->all(
            'SELECT COUNT(*) AS n, COALESCE(SUM(estimate_cop), 0) AS cop FROM quotes WHERE DATE(created_at - INTERVAL 5 HOUR) BETWEEN ? AND ?',
            [$from, $to]
        )[0];
        return ['quotes' => (int) $r['n'], 'cop' => (int) $r['cop']];
    }

    /**
     * @param list<string> $params
     * @return list<array{label: string, value: int}>
     */
    private function labelled(string $sql, array $params): array
    {
        return array_map(static fn (array $r): array => ['label' => (string) $r['label'], 'value' => (int) $r['value']], $this->all($sql, $params));
    }

    /**
     * @param list<string> $params
     * @return list<array<string, mixed>>
     */
    private function all(string $sql, array $params): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
