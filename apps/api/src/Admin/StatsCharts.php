<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

/** Chart geometry only (numbers and short labels). The template draws it as SVG, escaping every value. */
final class StatsCharts
{
    public const W = 800;
    public const H = 240;
    private const PAD_L = 48;
    private const PAD_R = 12;
    private const PAD_T = 12;
    private const PAD_B = 28;

    /** Axis maximum: four equal whole-number intervals with a step of 1, 2, 2.5 or 5 times a power of ten. */
    public static function niceMax(int $max): int
    {
        $need = max(1, $max) / 4;
        for ($p = 1; $p <= 1_000_000_000; $p *= 10) {
            foreach ([1, 2, 2.5, 5] as $m) {
                $step = $m * $p;
                if ($step >= $need && $step == (int) $step) {
                    return (int) ($step * 4);
                }
            }
        }
        return (int) (ceil($need) * 4);
    }

    /**
     * Lines over days.
     *
     * @param list<string> $days
     * @param array<string, list<int>> $series name => one value per day
     * @return array{lines: list<array{name: string, points: string, last: array{x: float, y: float}}>, yTicks: list<array{y: float, label: string}>, xTicks: list<array{x: float, label: string}>, max: int}
     */
    public static function lines(array $days, array $series): array
    {
        $n = max(1, count($days));
        $max = self::niceMax(max(1, ...array_map(static fn (array $v): int => $v === [] ? 0 : max($v), array_values($series)) ?: [1]));
        $lines = [];
        foreach ($series as $name => $values) {
            $pts = [];
            $last = ['x' => (float) self::PAD_L, 'y' => (float) (self::H - self::PAD_B)];
            foreach ($values as $i => $v) {
                $x = self::x($i, $n);
                $y = self::y($v, $max);
                $pts[] = round($x, 1) . ',' . round($y, 1);
                $last = ['x' => round($x, 1), 'y' => round($y, 1)];
            }
            $lines[] = ['name' => (string) $name, 'points' => implode(' ', $pts), 'last' => $last];
        }
        $xTicks = [];
        $step = max(1, (int) ceil($n / 6));
        foreach ($days as $i => $d) {
            if ($i % $step === 0) {
                $xTicks[] = ['x' => round(self::x($i, $n), 1), 'label' => substr($d, 8, 2) . '/' . substr($d, 5, 2)];
            }
        }
        return ['lines' => $lines, 'yTicks' => self::yTicks($max), 'xTicks' => $xTicks, 'max' => $max];
    }

    /**
     * Vertical columns over days.
     *
     * @param list<string> $days
     * @param list<int> $values
     * @return array{cols: list<array{x: float, y: float, w: float, h: float, label: string}>, yTicks: list<array{y: float, label: string}>, xTicks: list<array{x: float, label: string}>, max: int}
     */
    public static function columns(array $days, array $values): array
    {
        $n = max(1, count($days));
        $max = self::niceMax(max(1, ...($values ?: [1])));
        $slot = (self::W - self::PAD_L - self::PAD_R) / $n;
        $w = max(1.0, round($slot * 0.7, 1));
        $base = self::H - self::PAD_B;
        $cols = [];
        $xTicks = [];
        $step = max(1, (int) ceil($n / 6));
        foreach ($values as $i => $v) {
            $y = self::y($v, $max);
            $x = self::PAD_L + $slot * $i + ($slot - $w) / 2;
            $cols[] = ['x' => round($x, 1), 'y' => round($y, 1), 'w' => $w, 'h' => round($base - $y, 1), 'label' => $days[$i] . ': ' . $v];
            if ($i % $step === 0) {
                $xTicks[] = ['x' => round($x + $w / 2, 1), 'label' => substr($days[$i], 8, 2) . '/' . substr($days[$i], 5, 2)];
            }
        }
        return ['cols' => $cols, 'yTicks' => self::yTicks($max), 'xTicks' => $xTicks, 'max' => $max];
    }

    /**
     * Horizontal bar list: width is a 0-100 percentage of the largest value.
     *
     * @param list<array{label: string, value: int}> $items
     * @return list<array{label: string, value: int, pct: float}>
     */
    public static function bars(array $items): array
    {
        $max = max(1, ...array_map(static fn (array $i): int => $i['value'], $items ?: [['label' => '', 'value' => 1]]));
        return array_map(static fn (array $i): array => $i + ['pct' => round($i['value'] * 100 / $max, 1)], $items);
    }

    /**
     * Funnel steps with the share of the first step and of the previous one.
     *
     * @param array{visits: int, step2: int, step4: int, sent: int} $f
     * @return list<array{label: string, value: int, pct: float, ofPrev: string}>
     */
    public static function funnel(array $f): array
    {
        $steps = [['Visitas', $f['visits']], ['Iniciaron el cotizador', $f['step2']], ['Llegaron al último paso', $f['step4']], ['Enviaron la cotización', $f['sent']]];
        $out = [];
        $prev = null;
        foreach ($steps as [$label, $v]) {
            $out[] = [
                'label' => $label, 'value' => $v,
                'pct' => $f['visits'] > 0 ? min(100.0, round($v * 100 / $f['visits'], 1)) : 0.0,
                // Over 100 % means the counter missed visitors (Do Not Track, blockers): show nothing rather than a wrong rate.
                'ofPrev' => $prev !== null && $prev > 0 && $v <= $prev ? self::percent($v, $prev) : '',
            ];
            $prev = $v;
        }
        return $out;
    }

    public static function percent(int $part, int $whole): string
    {
        return $whole > 0 ? number_format($part * 100 / $whole, 1, ',', '.') . ' %' : '0 %';
    }

    private static function x(int $i, int $n): float
    {
        return $n <= 1 ? (float) self::PAD_L : self::PAD_L + ($i * (self::W - self::PAD_L - self::PAD_R) / ($n - 1));
    }

    private static function y(int $v, int $max): float
    {
        return self::H - self::PAD_B - ($v * (self::H - self::PAD_B - self::PAD_T) / $max);
    }

    /** @return list<array{y: float, label: string}> */
    private static function yTicks(int $max): array
    {
        $ticks = [];
        for ($i = 0; $i <= 4; $i++) {
            $v = (int) round($max * $i / 4);
            $ticks[] = ['y' => round(self::y($v, $max), 1), 'label' => number_format($v, 0, ',', '.')];
        }
        return $ticks;
    }
}
