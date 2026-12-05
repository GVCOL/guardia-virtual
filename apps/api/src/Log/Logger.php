<?php

declare(strict_types=1);

namespace Guardia\Api\Log;

use Closure;

/**
 * Logger that cannot receive personal data by construction: it only accepts a
 * short event code and an optional opaque id, both validated against strict
 * patterns. Anything else is replaced by a placeholder.
 */
final class Logger
{
    /** @param (Closure(string): void)|null $sink */
    public function __construct(private readonly ?Closure $sink = null)
    {
    }

    public function event(string $code, string $id = ''): void
    {
        $code = preg_match('/^[a-z0-9_.]{1,48}$/D', $code) === 1 ? $code : 'invalid_code';
        $id = preg_match('/^[A-Za-z0-9]{1,16}$/D', $id) === 1 ? $id : '';
        $line = 'guardia: ' . $code . ($id !== '' ? ' id=' . $id : '');
        if ($this->sink !== null) {
            ($this->sink)($line);
            return;
        }
        error_log($line);
    }
}
