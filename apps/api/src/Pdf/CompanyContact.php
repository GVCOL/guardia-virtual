<?php

declare(strict_types=1);

namespace Guardia\Api\Pdf;

/**
 * Datos de contacto impresos en el PDF. Salen de la clave opcional `company_contact` de config.php
 * (`CompanyContact::fromConfig`). Si falta, se usa el marcador `{{pendiente}}` (misma convención que el
 * contenido del sitio web); cargar los datos reales en config.php antes del lanzamiento.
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

    /** @param array{phone: string, whatsapp: string, email: string}|null $c valores ya validados por Config */
    public static function fromConfig(?array $c): self
    {
        return $c === null ? new self() : new self(phone: $c['phone'], whatsapp: $c['whatsapp'], email: $c['email']);
    }
}
