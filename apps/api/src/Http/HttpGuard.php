<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

/** Request-level checks for quote.php: method, origin, content type and size. */
final class HttpGuard
{
    public const MAX_BODY_BYTES = 16384;

    public function __construct(
        private readonly string $siteOrigin,
        private readonly bool $allowMissingOrigin = false,
    ) {
    }

    /**
     * @return array{status: int, body: array<string, mixed>, headers: array<string, string>}|null null when allowed
     */
    public function check(string $method, ?string $origin, ?string $secFetchSite, ?string $contentType, ?int $contentLength): ?array
    {
        if ($method !== 'POST') {
            return self::deny(405, 'method_not_allowed', ['Allow' => 'POST']);
        }
        if ($origin !== null) {
            if ($origin !== $this->siteOrigin) {
                return self::deny(403, 'forbidden');
            }
        } elseif ($secFetchSite !== null) {
            if ($secFetchSite !== 'same-origin') {
                return self::deny(403, 'forbidden');
            }
        } elseif (!$this->allowMissingOrigin) {
            return self::deny(403, 'forbidden');
        }
        if (!self::isJson($contentType)) {
            return self::deny(415, 'unsupported_media_type');
        }
        if ($contentLength !== null && $contentLength > self::MAX_BODY_BYTES) {
            return self::deny(413, 'payload_too_large');
        }
        return null;
    }

    public static function isJson(?string $contentType): bool
    {
        if ($contentType === null) {
            return false;
        }
        $type = strtolower(trim(explode(';', $contentType, 2)[0]));
        return $type === 'application/json';
    }

    /** True when the raw body (read with a cap of MAX_BODY_BYTES + 1) is over the limit. */
    public static function tooLarge(string $raw): bool
    {
        return strlen($raw) > self::MAX_BODY_BYTES;
    }

    private static function deny(int $status, string $error, array $headers = []): array
    {
        return ['status' => $status, 'body' => ['ok' => false, 'error' => $error], 'headers' => $headers];
    }
}
