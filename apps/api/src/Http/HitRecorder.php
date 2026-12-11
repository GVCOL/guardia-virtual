<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Cookie-free visit counter. Stores the Bogota day, the event name, a normalized path (never a query
 * string), the referrer host and a visitor token. The token is an HMAC of (day, IP, user agent) with the
 * server secret, so it only tells "same device today" and cannot be linked across days or reversed.
 * Rows older than RETENTION_DAYS are deleted opportunistically.
 */
final class HitRecorder
{
    public const EVENTS = ['view', 'cotizador_paso_2', 'cotizador_paso_3', 'cotizador_paso_4'];
    public const RETENTION_DAYS = 120;

    /** @param Closure(): DateTimeImmutable $clock */
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $secret,
        private readonly string $siteHost,
        private readonly Closure $clock,
        private readonly int $purgeOneIn = 200,
    ) {
    }

    public static function isBot(?string $userAgent): bool
    {
        $ua = trim((string) $userAgent);
        return $ua === '' || preg_match('/bot|crawl|spider|slurp|headless|preview|monitor|curl|wget|python|httpclient|facebookexternalhit/i', $ua) === 1;
    }

    /** Path as the site serves it: leading and trailing slash, safe characters only; null when not acceptable. */
    public static function normalizePath(mixed $path): ?string
    {
        if (!is_string($path) || preg_match('#^/[A-Za-z0-9/_-]{0,116}$#D', $path) !== 1 || str_contains($path, '//')) {
            return null;
        }
        return str_ends_with($path, '/') ? $path : $path . '/';
    }

    /** Referrer reduced to a lowercase host; '' for direct visits, own-site navigation and anything malformed. */
    public static function referrerHost(mixed $ref, string $siteHost): string
    {
        if (!is_string($ref) || $ref === '' || strlen($ref) > 300) {
            return '';
        }
        $host = parse_url($ref, PHP_URL_HOST);
        if (!is_string($host)) {
            return '';
        }
        $host = strtolower(preg_replace('/^www\./i', '', $host) ?? '');
        $own = strtolower(preg_replace('/^www\./i', '', $siteHost) ?? '');
        if ($host === '' || $host === $own || preg_match('/^[a-z0-9.-]{1,80}$/D', $host) !== 1) {
            return '';
        }
        return $host;
    }

    /**
     * @param array<string, mixed> $body {e: event, p: path, r: referrer}
     * @return bool true when a row was stored
     */
    public function record(array $body, string $ip, ?string $userAgent): bool
    {
        $event = $body['e'] ?? null;
        $path = self::normalizePath($body['p'] ?? null);
        if (!is_string($event) || !in_array($event, self::EVENTS, true) || $path === null || self::isBot($userAgent)) {
            return false;
        }
        $now = ($this->clock)()->setTimezone(new DateTimeZone('America/Bogota'));
        $day = $now->format('Y-m-d');
        $visitor = substr(hash_hmac('sha256', 'hit|' . $day . '|' . IpKey::of($ip) . '|' . (string) $userAgent, $this->secret), 0, 16);
        $ins = $this->pdo->prepare('INSERT INTO page_hits (day, event, path, referrer, visitor) VALUES (?, ?, ?, ?, ?)');
        $ins->execute([$day, $event, $path, $event === 'view' ? self::referrerHost($body['r'] ?? null, $this->siteHost) : '', $visitor]);
        if ($this->purgeOneIn > 0 && random_int(1, $this->purgeOneIn) === 1) {
            $del = $this->pdo->prepare('DELETE FROM page_hits WHERE day < ? LIMIT 500');
            $del->execute([$now->modify('-' . self::RETENTION_DAYS . ' days')->format('Y-m-d')]);
        }
        return true;
    }
}
