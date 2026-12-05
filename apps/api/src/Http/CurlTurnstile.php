<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

/**
 * Cloudflare Turnstile server-side verification over cURL.
 * Data sent to Cloudflare: secret, token and the client's real IP (remoteip).
 * Fails closed on any network, TLS, HTTP or JSON problem. Never logs token or secret.
 */
final class CurlTurnstile implements TurnstileVerifier
{
    public const ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private readonly string $secret,
        private readonly string $endpoint = self::ENDPOINT,
        private readonly int $timeoutSeconds = 5,
    ) {
    }

    public function verify(string $token, string $ip): bool
    {
        if ($token === '' || !function_exists('curl_init')) {
            return false;
        }
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            return false;
        }
        $https = str_starts_with($this->endpoint, 'https://');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $this->secret, 'response' => $token, 'remoteip' => $ip]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(3, $this->timeoutSeconds),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => $https ? CURLPROTO_HTTPS : (CURLPROTO_HTTPS | CURLPROTO_HTTP),
        ]);
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (!is_string($raw) || $status !== 200) {
            return false;
        }
        $data = json_decode($raw, true);
        return is_array($data) && ($data['success'] ?? null) === true;
    }
}
