<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use RuntimeException;

/**
 * PHP native session with hardened cookie settings. The save path is the hosting default
 * (session.save_path); nothing else is assumed writable.
 */
final class PhpSessionStore implements SessionStore
{
    /** __Host- prefix: the browser only accepts it with Secure, Path=/ and no Domain. */
    public const NAME = '__Host-gvadmin';

    public static function start(): self
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', '1');
        ini_set('session.cookie_samesite', 'Strict');
        // At least the idle timeout; AdminApp enforces idle and absolute limits itself.
        ini_set('session.gc_maxlifetime', (string) AdminApp::IDLE_SECONDS);
        session_cache_limiter('');
        session_name(self::NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        if (!session_start()) {
            throw new RuntimeException('session_start_failed');
        }
        return new self();
    }

    public function get(string $key): mixed
    {
        return $_SESSION[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function reset(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
