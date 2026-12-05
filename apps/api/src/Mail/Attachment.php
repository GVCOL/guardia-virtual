<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use InvalidArgumentException;

/** Immutable in-memory attachment (bytes, not a path). */
final class Attachment
{
    public readonly string $name;

    public function __construct(string $name, public readonly string $mime, public readonly string $bytes)
    {
        if (preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $name) !== 1 || preg_match('#^[a-z]+/[a-z0-9.+-]+$#D', $mime) !== 1) {
            throw new InvalidArgumentException('mail_invalid_attachment');
        }
        $this->name = $name;
    }
}
