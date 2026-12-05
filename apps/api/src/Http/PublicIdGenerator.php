<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

/** 12-char public ids from [A-Za-z0-9] minus 0/O/1/l/I, using random_bytes via random_int. */
final class PublicIdGenerator
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    public const LENGTH = 12;

    public function __invoke(): string
    {
        $id = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $id .= self::ALPHABET[random_int(0, $max)];
        }
        return $id;
    }
}
