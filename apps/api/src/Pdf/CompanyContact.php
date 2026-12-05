<?php

declare(strict_types=1);

namespace Guardia\Api\Pdf;

/**
 * Datos de contacto impresos en el PDF. Mientras los dueños no entreguen los datos reales se usa
 * el marcador `{{pendiente}}` (misma convención que el contenido del sitio web); reemplazar antes del lanzamiento.
 */
final class CompanyContact
{
    public const PENDING = '{{pendiente}}';

    public function __construct(
        public readonly string $name = 'Guardia Virtual',
        public readonly string $phone = self::PENDING,
        public readonly string $whatsapp = self::PENDING,
        public readonly string $email = self::PENDING,
    ) {
    }
}
