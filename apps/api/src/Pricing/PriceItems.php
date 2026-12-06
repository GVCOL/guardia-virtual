<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

/** Partidas que los dueños cotizan cada día: una cámara y un grabador por nivel. */
final class PriceItems
{
    public const KEYS = [
        'camara_basico', 'camara_estandar', 'camara_premium',
        'grabador_basico', 'grabador_estandar', 'grabador_premium',
    ];

    /** @return array<string,string> */
    public static function labels(): array
    {
        return [
            'camara_basico' => 'Cámara básica',
            'camara_estandar' => 'Cámara estándar',
            'camara_premium' => 'Cámara premium',
            'grabador_basico' => 'Grabador básico',
            'grabador_estandar' => 'Grabador estándar',
            'grabador_premium' => 'Grabador premium',
        ];
    }
}
