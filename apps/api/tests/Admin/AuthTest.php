<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Admin\Auth;
use Guardia\Api\Log\Logger;
use Guardia\Api\Tests\Support\DbTestCase;
use InvalidArgumentException;

final class AuthTest extends DbTestCase
{
    private const SECRET = '0123456789abcdef0123456789abcdef';
    private const PASS = 'correct horse battery';
    private DateTimeImmutable $now;
    /** @var list<string> */
    private array $log = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = new DateTimeImmutable('2026-12-05 10:00:00', new DateTimeZone('UTC'));
        Auth::createAdmin($this->pdo, 'Owner@Example.com', self::PASS, $this->now);
    }

    private function auth(): Auth
    {
        return new Auth($this->pdo, self::SECRET, fn (): DateTimeImmutable => $this->now,
            new Logger(function (string $l): void { $this->log[] = $l; }), 0);
    }

    public function testCorrectCredentialsLogIn(): void
    {
        $auth = $this->auth();
        $this->assertTrue($auth->attempt('owner@example.com', self::PASS, '203.0.113.5'));
        $this->assertIsInt($auth->lastAdminId());
        $this->assertSame(['guardia: admin.login_success'], $this->log);
    }

    public function testEmailIsCaseInsensitive(): void
    {
        $this->assertTrue($this->auth()->attempt('  OWNER@example.COM ', self::PASS, '203.0.113.5'));
        $this->assertSame('owner@example.com', $this->pdo->query('SELECT email FROM admins')->fetchColumn());
    }

    public function testWrongPasswordAndUnknownEmailFail(): void
    {
        $auth = $this->auth();
        $this->assertSame(Auth::FAILED, $auth->login('owner@example.com', 'wrong password!', '203.0.113.5'));
        $this->assertSame(Auth::FAILED, $auth->login('nobody@example.com', self::PASS, '203.0.113.5'));
        $this->assertSame(Auth::FAILED, $auth->login('owner@example.com', '', '203.0.113.5'));
        $this->assertSame(Auth::FAILED, $auth->login('owner@example.com', str_repeat('x', 5000), '203.0.113.5'));
        $this->assertNull($auth->lastAdminId());
        $this->assertSame(4, $this->rows('admin_login_attempts'));
    }

    public function testSixthAttemptAfterFiveFailuresIsBlockedEvenWithCorrectPassword(): void
    {
        $auth = $this->auth();
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(Auth::FAILED, $auth->login('owner@example.com', 'nope nope nope', '203.0.113.5'));
        }
        $this->assertSame(Auth::BLOCKED, $auth->login('owner@example.com', self::PASS, '203.0.113.5'));
        $this->assertFalse($auth->attempt('owner@example.com', self::PASS, '203.0.113.5'));
        // Same answer with a wrong password: the refusal does not reveal the credentials were right.
        $this->assertSame(Auth::BLOCKED, $auth->login('owner@example.com', 'nope', '203.0.113.5'));
        $this->assertContains('guardia: admin.login_blocked', $this->log);
        // Another IP is not blocked.
        $this->assertTrue($auth->attempt('owner@example.com', self::PASS, '198.51.100.7'));
        // The window slides: 15 minutes after the failures the IP may try again.
        $this->now = $this->now->modify('+15 minutes +1 second');
        $this->assertTrue($this->auth()->attempt('owner@example.com', self::PASS, '203.0.113.5'));
    }

    public function testSuccessDoesNotClearFailures(): void
    {
        $auth = $this->auth();
        for ($i = 0; $i < 4; $i++) {
            $auth->login('owner@example.com', 'nope nope nope', '203.0.113.5');
        }
        $this->assertTrue($auth->attempt('owner@example.com', self::PASS, '203.0.113.5'));
        $auth->login('owner@example.com', 'nope nope nope', '203.0.113.5');
        $this->assertSame(Auth::BLOCKED, $auth->login('owner@example.com', self::PASS, '203.0.113.5'));
    }

    public function testIpv6SameSlash64SharesTheLimit(): void
    {
        $auth = $this->auth();
        for ($i = 1; $i <= 5; $i++) {
            $auth->login('owner@example.com', 'nope nope nope', "2001:db8::$i");
        }
        $this->assertSame(Auth::BLOCKED, $auth->login('owner@example.com', self::PASS, '2001:db8::ffff'));
    }

    public function testAttemptsStoreOnlyIpHmacAndLogsNoPersonalData(): void
    {
        $this->auth()->login('owner@example.com', 'nope nope nope', '203.0.113.5');
        $row = $this->pdo->query('SELECT * FROM admin_login_attempts')->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame(hash_hmac('sha256', '203.0.113.5', self::SECRET), $row['ip_hash']);
        $this->assertSame(['id', 'ip_hash', 'created_at'], array_keys($row));
        foreach ($this->log as $l) {
            $this->assertStringNotContainsString('owner', $l);
            $this->assertStringNotContainsString('203.0.113', $l);
        }
    }

    public function testPasswordHashUsesModernAlgorithmAndRehashes(): void
    {
        $hash = (string) $this->pdo->query('SELECT password_hash FROM admins')->fetchColumn();
        $this->assertFalse(password_needs_rehash($hash, Auth::algorithm()));
        $this->assertStringNotContainsString(self::PASS, $hash);
        // An old-cost bcrypt hash is upgraded on the next successful login.
        $old = password_hash(self::PASS, PASSWORD_BCRYPT, ['cost' => 4]);
        $this->pdo->prepare('UPDATE admins SET password_hash = ?')->execute([$old]);
        $this->assertTrue($this->auth()->attempt('owner@example.com', self::PASS, '203.0.113.5'));
        $new = (string) $this->pdo->query('SELECT password_hash FROM admins')->fetchColumn();
        $this->assertNotSame($old, $new);
        $this->assertTrue(password_verify(self::PASS, $new));
    }

    public function testCreateAdminRejectsDuplicatesShortPasswordsAndBadEmails(): void
    {
        foreach ([['OWNER@example.com', self::PASS, 'duplicate_email'], ['x@example.com', 'short', 'password_too_short'],
            ['not-an-email', self::PASS, 'invalid_email']] as [$email, $pass, $code]) {
            try {
                Auth::createAdmin($this->pdo, $email, $pass, $this->now);
                $this->fail("expected $code");
            } catch (InvalidArgumentException $e) {
                $this->assertSame($code, $e->getMessage());
            }
        }
        $this->assertSame(1, $this->rows('admins'));
    }

    public function testOldAttemptsArePurgedOpportunistically(): void
    {
        $this->pdo->exec("INSERT INTO admin_login_attempts (ip_hash, created_at) VALUES ('" . str_repeat('c', 64) . "', '2026-12-01 00:00:00')");
        $auth = new Auth($this->pdo, self::SECRET, fn (): DateTimeImmutable => $this->now, new Logger(static function (): void {}), 1);
        $auth->login('owner@example.com', self::PASS, '203.0.113.5');
        $this->assertSame(0, $this->rows('admin_login_attempts'));
    }

    public function testInFlightAttemptsCountTowardsTheLimit(): void
    {
        $hash = hash_hmac('sha256', '203.0.113.5', self::SECRET);
        $ins = $this->pdo->prepare('INSERT INTO admin_login_attempts (ip_hash, created_at) VALUES (?, ?)');
        // 4 recorded failures + 1 row of a concurrent attempt still verifying its password.
        for ($i = 0; $i < 5; $i++) {
            $ins->execute([$hash, $this->now->format('Y-m-d H:i:s')]);
        }
        $this->assertSame(Auth::BLOCKED, $this->auth()->login('owner@example.com', self::PASS, '203.0.113.5'));
        $this->assertSame(5, $this->rows('admin_login_attempts'), 'blocked attempt leaves no row');
        // With 4 rows the attempt proceeds; a success removes only its own in-flight row.
        $this->pdo->exec('DELETE FROM admin_login_attempts ORDER BY id DESC LIMIT 1');
        $this->assertTrue($this->auth()->attempt('owner@example.com', self::PASS, '203.0.113.5'));
        $this->assertSame(4, $this->rows('admin_login_attempts'));
        // Fifth failure is recorded, then the sixth attempt is blocked.
        $this->assertSame(Auth::FAILED, $this->auth()->login('owner@example.com', 'nope nope nope', '203.0.113.5'));
        $this->assertSame(5, $this->rows('admin_login_attempts'));
        $this->assertSame(Auth::BLOCKED, $this->auth()->login('owner@example.com', self::PASS, '203.0.113.5'));
    }
}
