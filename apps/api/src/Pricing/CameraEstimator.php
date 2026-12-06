<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use InvalidArgumentException;

/** Port exacto de estimateCameras (packages/pricing): solo matematica entera. */
final class CameraEstimator
{
    /**
     * @param array $input ['property', 'zones', 'cameras', 'level']
     * @param array $rules reglas ya validadas por Rules::validate
     * @param array<string,int> $prices precios unitarios por partida (claves camara_<nivel>, grabador_<nivel>)
     * @return array{totalCop: int, breakdown: list<array{label: string, amountCop: int}>, rulesVersion: string}
     */
    public static function estimate(array $input, array $rules, array $prices): array
    {
        $property = $input['property'] ?? null;
        $level = $input['level'] ?? null;
        $zones = $input['zones'] ?? null;
        $cameras = $input['cameras'] ?? null;

        if (!self::has($rules['propertyMultiplier'], $property)) {
            throw new InvalidArgumentException('unknown_property');
        }
        if (!self::has($rules['levels'], $level)) {
            throw new InvalidArgumentException('unknown_level');
        }
        if (!is_array($zones) || $zones === [] || !array_is_list($zones)) {
            throw new InvalidArgumentException('zones_empty');
        }
        foreach ($zones as $z) {
            if (!self::has($rules['suggestedCamerasByZone'], $z)) {
                throw new InvalidArgumentException('unknown_zone');
            }
        }
        $min = $rules['limits']['minCameras'];
        $max = $rules['limits']['maxCameras'];
        if (!is_int($cameras) || $cameras < $min || $cameras > $max) {
            throw new InvalidArgumentException('cameras_out_of_range');
        }

        foreach (['camara', 'grabador'] as $kind) {
            foreach (array_keys($rules['levels']) as $l) {
                $v = $prices["{$kind}_$l"] ?? null;
                if (!is_int($v) || $v <= 0) {
                    throw new InvalidArgumentException('prices_invalid');
                }
            }
        }
        $cameraUnit = $prices["camara_$level"];
        $recorder = $prices["grabador_$level"];
        $lv = $rules['levels'][$level];
        $pct = (int) round($rules['propertyMultiplier'][$property] * 100);
        $subtotal = $cameras * ($cameraUnit + $lv['installPerCameraCop']);
        // Ceil-division por 100000, luego multiplo de 1000.
        $totalCop = intdiv($subtotal * $pct + $recorder * 100 + 99999, 100000) * 1000;
        $equipment = intdiv($cameras * $cameraUnit * $pct, 100);

        return [
            'totalCop' => $totalCop,
            'breakdown' => [
                ['label' => 'Cámaras y equipos', 'amountCop' => $equipment],
                ['label' => 'Instalación (incluida)', 'amountCop' => $totalCop - $equipment - $recorder],
                ['label' => 'Grabador', 'amountCop' => $recorder],
            ],
            'rulesVersion' => $rules['meta']['version'],
        ];
    }

    private static function has(array $map, mixed $key): bool
    {
        return is_string($key) && array_key_exists($key, $map);
    }
}
