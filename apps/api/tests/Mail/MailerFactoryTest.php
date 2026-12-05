<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Mail;

use Guardia\Api\Config;
use Guardia\Api\ConfigException;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\MailerFactory;
use Guardia\Api\Mail\Message;
use Guardia\Api\Mail\NullMailer;
use Guardia\Api\Mail\SmtpMailer;
use PHPUnit\Framework\TestCase;

final class MailerFactoryTest extends TestCase
{
    private function config(string $origin, array $smtp): Config
    {
        return Config::fromArray([
            'db' => ['dsn' => 'mysql:host=localhost;dbname=x', 'user' => 'u', 'pass' => 'p'],
            'smtp' => $smtp,
            'turnstile_secret' => 's',
            'ip_hash_secret' => str_repeat('k', 32),
            'owners_emails' => ['o@example.com'],
            'policy_versions' => ['2026-12' => str_repeat('a', 64)],
            'site_origin' => $origin,
        ]);
    }

    public function testProductionWithoutSmtpFailsClosed(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('config_missing_smtp');
        MailerFactory::fromConfig($this->config('https://guardiavirtual.example', []), new Logger(fn () => null));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function lookalikeOrigins(): array
    {
        return [
            'localhost subdomain of evil' => ['https://localhost.evil.com', 'config_missing_smtp'],
            'ip subdomain of evil' => ['http://127.0.0.1.evil.com', 'config_missing_smtp'],
            // Config rejects userinfo before the factory is reached.
            'userinfo trick' => ['http://localhost@evil.com', 'config_invalid_site_origin'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('lookalikeOrigins')]
    public function testLookalikeLocalhostOriginsFailClosed(string $origin, string $error): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage($error);
        MailerFactory::fromConfig($this->config($origin, []), new Logger(fn () => null));
    }

    public function testUppercaseLocalhostOriginBehavior(): void
    {
        $m = MailerFactory::fromConfig($this->config('HTTP://LOCALHOST', []), new Logger(fn () => null));
        $this->assertInstanceOf(NullMailer::class, $m);
    }

    public function testLocalhostWithoutSmtpGetsNullMailerThatReportsFailure(): void
    {
        $logs = [];
        foreach (['http://127.0.0.1:8080', 'http://localhost:3000'] as $origin) {
            $m = MailerFactory::fromConfig($this->config($origin, []), new Logger(function (string $l) use (&$logs): void {
                $logs[] = $l;
            }));
            $this->assertInstanceOf(NullMailer::class, $m);
            $this->assertFalse($m->send(new Message(['ana@example.com'], 's', 'h', 't')));
        }
        $this->assertSame(['guardia: mail_null_mailer', 'guardia: mail_null_mailer'], $logs);
    }

    public function testValidSmtpGetsSmtpMailerWithoutSending(): void
    {
        $smtp = ['host' => 'mail.example.com', 'port' => 465, 'secure' => 'ssl', 'user' => 'u@example.com',
            'pass' => 'p', 'from_email' => 'u@example.com', 'from_name' => 'GV'];
        $m = MailerFactory::fromConfig($this->config('https://guardiavirtual.example', $smtp), new Logger(fn () => null));
        $this->assertInstanceOf(SmtpMailer::class, $m);
    }
}
