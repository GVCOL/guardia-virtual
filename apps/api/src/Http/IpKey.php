<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

/** Normalizes a client IP into the key used for hashing and rate limiting. */
final class IpKey
{
    /** IPv4-mapped IPv6 becomes plain IPv4; other IPv6 collapses to its /64 prefix; anything else is unchanged. */
    public static function of(string $ip): string
    {
        $bin = @inet_pton($ip);
        if ($bin === false || strlen($bin) !== 16) {
            return $ip;
        }
        if (str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            return (string) inet_ntop(substr($bin, 12));
        }
        return bin2hex(substr($bin, 0, 8)) . '/64';
    }
}
