<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Http\IpKey;
use Guardia\Api\Log\Logger;
use InvalidArgumentException;
use PDO;
use PDOException;

/**
 * Owner login. Failed attempts are counted per HMAC ip hash (never per e-mail in clear) in a
 * sliding window; once MAX_FAILURES failures exist in the window every attempt is refused,
 * even with the right password, and the refusal looks the same whether or not it was right.
 */
final class Auth
{
    public const MAX_FAILURES = 5;
    public const WINDOW_MINUTES = 15;
    public const MIN_PASSWORD_LENGTH = 12;
    /** Longer inputs are rejected before hashing (bounded CPU per request). */
    public const MAX_PASSWORD_BYTES = 1024;
    public const MAX_EMAIL_BYTES = 190;

    public const OK = 'ok';
    public const FAILED = 'failed';
    public const BLOCKED = 'blocked';

    private ?int $lastAdminId = null;

    /** @param Closure(): DateTimeImmutable $clock */
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $ipHashSecret,
        private readonly Closure $clock,
        private readonly Logger $logger,
        private readonly int $purgeOneIn = 50,
    ) {
    }

    public static function algorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function attempt(string $email, string $password, string $ip): bool
    {
        return $this->login($email, $password, $ip) === self::OK;
    }

    /** @return self::OK|self::FAILED|self::BLOCKED */
    public function login(string $email, string $password, string $ip): string
    {
        $this->lastAdminId = null;
        $now = ($this->clock)()->setTimezone(new DateTimeZone('UTC'));
        $ipHash = hash_hmac('sha256', IpKey::of($ip), $this->ipHashSecret);
        $this->purgeOld($now);

        // Atomic limit without locks: the attempt is recorded BEFORE counting, so concurrent
        // requests each see the others' in-flight rows and at most MAX_FAILURES can proceed to
        // password_verify. The row is removed again when the attempt turns out blocked or valid,
        // so only real failures remain counted.
        $ins = $this->pdo->prepare('INSERT INTO admin_login_attempts (ip_hash, created_at) VALUES (?, ?)');
        $ins->execute([$ipHash, $now->format('Y-m-d H:i:s')]);
        $attemptId = (int) $this->pdo->lastInsertId();
        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM admin_login_attempts WHERE ip_hash = ? AND created_at > ? AND id <= ?'
        );
        $count->execute([$ipHash, $now->modify('-' . self::WINDOW_MINUTES . ' minutes')->format('Y-m-d H:i:s'), $attemptId]);
        if ((int) $count->fetchColumn() > self::MAX_FAILURES) {
            // Checked before the password: the answer cannot depend on whether it was right.
            // Blocked attempts are not kept, so the lock ends WINDOW_MINUTES after the 5th failure.
            $this->deleteAttempt($attemptId);
            $this->logger->event('admin.login_blocked');
            return self::BLOCKED;
        }

        $email = self::normalizeEmail($email);
        $row = false;
        if ($email !== '' && strlen($email) <= self::MAX_EMAIL_BYTES && strlen($password) <= self::MAX_PASSWORD_BYTES) {
            $sel = $this->pdo->prepare('SELECT id, password_hash FROM admins WHERE email = ?');
            $sel->execute([$email]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);
        }
        $pass = strlen($password) <= self::MAX_PASSWORD_BYTES ? $password : '';
        // Unknown e-mail: verify against a dummy hash so both paths cost the same (no user enumeration).
        $hash = is_array($row) ? (string) $row['password_hash'] : self::dummyHash();
        $valid = password_verify($pass, $hash) && is_array($row) && $pass !== '';

        if (!$valid) {
            $this->logger->event('admin.login_failed');
            return self::FAILED;
        }

        // Failures are deliberately NOT cleared on success: clearing would let someone holding one
        // valid account interleave a success every 4 guesses and brute-force other accounts (or
        // keep guessing after a stolen password) from the same IP without ever being blocked.
        // The failures simply expire after WINDOW_MINUTES. Only this attempt's own row is removed.
        $this->deleteAttempt($attemptId);
        if (password_needs_rehash($hash, self::algorithm())) {
            $up = $this->pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $up->execute([password_hash($pass, self::algorithm()), (int) $row['id']]);
        }
        $this->lastAdminId = (int) $row['id'];
        $this->logger->event('admin.login_success');
        return self::OK;
    }

    public function lastAdminId(): ?int
    {
        return $this->lastAdminId;
    }

    public function adminExists(int $id): bool
    {
        $sel = $this->pdo->prepare('SELECT 1 FROM admins WHERE id = ?');
        $sel->execute([$id]);
        return $sel->fetchColumn() !== false;
    }

    /** Creates an owner account. Throws InvalidArgumentException with a code as message. */
    public static function createAdmin(PDO $pdo, string $email, string $password, DateTimeImmutable $now): int
    {
        $email = self::normalizeEmail($email);
        if (strlen($email) > self::MAX_EMAIL_BYTES || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('invalid_email');
        }
        if (mb_strlen($password, 'UTF-8') < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException('password_too_short');
        }
        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            throw new InvalidArgumentException('password_too_long');
        }
        $sel = $pdo->prepare('SELECT 1 FROM admins WHERE email = ?');
        $sel->execute([$email]);
        if ($sel->fetchColumn() !== false) {
            throw new InvalidArgumentException('duplicate_email');
        }
        try {
            $ins = $pdo->prepare('INSERT INTO admins (email, password_hash, created_at) VALUES (?, ?, ?)');
            $ins->execute([
                $email,
                password_hash($password, self::algorithm()),
                $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new InvalidArgumentException('duplicate_email');
            }
            throw $e;
        }
        return (int) $pdo->lastInsertId();
    }

    private static function dummyHash(): string
    {
        static $hash = null;
        return $hash ??= password_hash(bin2hex(random_bytes(16)), self::algorithm());
    }

    private function deleteAttempt(int $id): void
    {
        $this->pdo->prepare('DELETE FROM admin_login_attempts WHERE id = ?')->execute([$id]);
    }

    private function purgeOld(DateTimeImmutable $now): void
    {
        if ($this->purgeOneIn > 0 && random_int(1, $this->purgeOneIn) === 1) {
            $del = $this->pdo->prepare('DELETE FROM admin_login_attempts WHERE created_at < ? LIMIT 500');
            $del->execute([$now->modify('-1 day')->format('Y-m-d H:i:s')]);
        }
    }
}
