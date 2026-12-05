<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

/** Tests read the shared pricing package; production copies these files into apps/api (task 9). */
final class Paths
{
    public const RULES = __DIR__ . '/../../../../packages/pricing/rules/cameras.json';
    public const MUNICIPIOS = __DIR__ . '/../../../../packages/pricing/data/antioquia-municipios.json';
}
