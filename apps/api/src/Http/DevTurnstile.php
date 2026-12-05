<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

/** Dev-only double, wired only when config turnstile_dev_bypass is true (localhost origins only). */
final class DevTurnstile implements TurnstileVerifier
{
    public const OK_TOKEN = 'dev-ok';

    public function verify(string $token, string $ip): bool
    {
        return $token === self::OK_TOKEN;
    }
}
