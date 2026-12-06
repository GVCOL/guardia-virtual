<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use InvalidArgumentException;

/** Carga y valida estrictamente el JSON de reglas (mismo esquema que el paquete TypeScript). */
final class Rules
{
    private const LEVELS = ['basico', 'estandar', 'premium'];
    private const PROPERTIES = ['casa', 'local', 'bodega', 'edificio'];
    private const ZONES = ['entrada', 'patio', 'parqueadero', 'caja', 'bodega', 'pasillo'];
    private const LEVEL_KEYS = ['installPerCameraCop'];

    public static function load(string $path): array
    {
        $json = @file_get_contents($path);
        if ($json === false) {
            throw new InvalidArgumentException("rules_unreadable: $path");
        }
        $rules = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($rules)) {
            throw new InvalidArgumentException('rules_invalid: root');
        }
        self::validate($rules);
        return $rules;
    }

    public static function validate(array $rules): void
    {
        self::exactKeys($rules, ['meta', 'limits', 'pricing', 'levels', 'propertyMultiplier', 'suggestedCamerasByZone'], 'root');

        $meta = self::section($rules, 'meta', ['version', 'placeholder']);
        if (!is_string($meta['version']) || $meta['version'] === '' || !is_bool($meta['placeholder'])) {
            throw new InvalidArgumentException('rules_invalid: meta');
        }

        $limits = self::section($rules, 'limits', ['minCameras', 'maxCameras']);
        if (!self::isInt($limits['minCameras']) || $limits['minCameras'] < 1
            || !self::isInt($limits['maxCameras']) || $limits['maxCameras'] < $limits['minCameras']) {
            throw new InvalidArgumentException('rules_invalid: limits');
        }

        $pricing = self::section($rules, 'pricing', ['minMarginPct', 'priceValidDays', 'quoteValidDays']);
        $bounds = ['minMarginPct' => [0, 100], 'priceValidDays' => [1, 30], 'quoteValidDays' => [1, 30]];
        foreach ($bounds as $k => [$lo, $hi]) {
            if (!self::isInt($pricing[$k]) || $pricing[$k] < $lo || $pricing[$k] > $hi) {
                throw new InvalidArgumentException("rules_invalid: pricing.$k");
            }
        }

        $levels = self::section($rules, 'levels', self::LEVELS);
        foreach (self::LEVELS as $level) {
            $rule = self::section($levels, $level, self::LEVEL_KEYS);
            foreach (self::LEVEL_KEYS as $k) {
                if (!self::isInt($rule[$k]) || $rule[$k] < 0) {
                    throw new InvalidArgumentException("rules_invalid: levels.$level.$k");
                }
            }
        }

        $mult = self::section($rules, 'propertyMultiplier', self::PROPERTIES);
        foreach (self::PROPERTIES as $p) {
            $m = $mult[$p];
            if ((!is_int($m) && !is_float($m)) || $m <= 0 || abs($m * 100 - round($m * 100)) >= 1e-9) {
                throw new InvalidArgumentException("rules_invalid: propertyMultiplier.$p");
            }
        }

        $zones = self::section($rules, 'suggestedCamerasByZone', self::ZONES);
        foreach (self::ZONES as $z) {
            if (!self::isInt($zones[$z]) || $zones[$z] < 0) {
                throw new InvalidArgumentException("rules_invalid: suggestedCamerasByZone.$z");
            }
        }
    }

    private static function isInt(mixed $v): bool
    {
        return is_int($v);
    }

    private static function section(array $parent, string $key, array $keys): array
    {
        $v = $parent[$key] ?? null;
        if (!is_array($v)) {
            throw new InvalidArgumentException("rules_invalid: $key");
        }
        self::exactKeys($v, $keys, $key);
        return $v;
    }

    private static function exactKeys(array $arr, array $keys, string $where): void
    {
        $actual = array_map('strval', array_keys($arr));
        sort($actual);
        $expected = $keys;
        sort($expected);
        if ($actual !== $expected) {
            throw new InvalidArgumentException("rules_invalid: $where keys");
        }
    }
}
