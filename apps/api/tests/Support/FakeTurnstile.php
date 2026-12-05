<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

use Guardia\Api\Http\TurnstileVerifier;

final class FakeTurnstile implements TurnstileVerifier
{
    public int $calls = 0;

    public function __construct(public bool $result = true)
    {
    }

    public function verify(string $token, string $ip): bool
    {
        $this->calls++;
        return $this->result;
    }
}
