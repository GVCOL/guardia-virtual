<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

final class Money
{
    public static function cop(int $amount): string
    {
        return '$' . number_format($amount, 0, ',', '.');
    }
}
