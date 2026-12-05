<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

interface TurnstileVerifier
{
    /** True only when the token is positively verified. Any failure must return false (fail closed). */
    public function verify(string $token, string $ip): bool;
}
