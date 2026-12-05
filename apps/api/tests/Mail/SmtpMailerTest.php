<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Mail;

use Guardia\Api\ConfigException;
use Guardia\Api\Mail\Message;
use Guardia\Api\Mail\SmtpMailer;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;

/** PHPMailer that builds the MIME message but never opens a socket. */
final class OfflinePhpMailer extends PHPMailer
{
    public function send(): bool
    {
        return $this->preSend();
    }
}

final class SmtpMailerTest extends TestCase
{
    private function cfg(array $over = []): array
    {
        return array_replace([
            'host' => 'mail.example.com', 'port' => 465, 'secure' => 'ssl', 'user' => 'cot@example.com',
            'pass' => 'x', 'from_email' => 'cot@example.com', 'from_name' => 'Guardia Virtual',
        ], $over);
    }

    public function testValidConfigPasses(): void
    {
        SmtpMailer::validate($this->cfg());
        SmtpMailer::validate($this->cfg(['port' => 587, 'secure' => 'tls']));
        $this->addToAssertionCount(1);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badConfigs')]
    public function testInvalidConfigThrows(array $over, ?string $drop = null): void
    {
        $c = $this->cfg($over);
        if ($drop !== null) {
            unset($c[$drop]);
        }
        $this->expectException(ConfigException::class);
        SmtpMailer::validate($c);
    }

    public static function badConfigs(): array
    {
        return [
            'no host' => [[], 'host'],
            'empty host' => [['host' => '']],
            'port string' => [['port' => '465']],
            'port zero' => [['port' => 0]],
            'secure none' => [['secure' => 'none']],
            'bad from' => [['from_email' => 'nope']],
            'crlf from name' => [['from_name' => "A\r\nBcc: x@evil.com"]],
            'unknown key' => [['verify_peer' => false]],
            'no pass' => [[], 'pass'],
        ];
    }

    public function testMapsMessageAndSecuritySettings(): void
    {
        $captured = null;
        $mailer = new SmtpMailer($this->cfg(), function () use (&$captured): PHPMailer {
            return $captured = new OfflinePhpMailer(true);
        });
        $msg = new Message(['ana@example.com', 'b@example.com'], 'Tu cotización de cámaras', '<p>Hola</p>', 'Hola', 'r@example.com', 'Rita');
        $this->assertTrue($mailer->send($msg));
        $this->assertSame('smtp', $captured->Mailer);
        $this->assertSame('mail.example.com', $captured->Host);
        $this->assertSame(465, $captured->Port);
        $this->assertSame(PHPMailer::ENCRYPTION_SMTPS, $captured->SMTPSecure);
        $this->assertTrue($captured->SMTPAuth);
        $this->assertSame(0, $captured->SMTPDebug);
        $this->assertSame(8, $captured->Timeout);
        $this->assertSame(8, $captured->getSMTPInstance()->Timelimit);
        $this->assertTrue($captured->SMTPKeepAlive);
        $this->assertStringNotContainsString('PHPMailer', $mime0 = $captured->getSentMIMEMessage());
        $this->assertDoesNotMatchRegularExpression('/^X-Mailer:/mi', $mime0);
        $this->assertTrue($captured->SMTPAutoTLS);
        $this->assertSame([], $captured->SMTPOptions);
        $this->assertSame(PHPMailer::CHARSET_UTF8, $captured->CharSet);
        $mime = $captured->getSentMIMEMessage();
        $this->assertStringContainsString('From: Guardia Virtual <cot@example.com>', $mime);
        $this->assertStringContainsString('Reply-To: Rita <r@example.com>', $mime);
        $this->assertMatchesRegularExpression('/^Subject: =\?UTF-8\?/mi', $mime);
        $this->assertStringContainsString('multipart/alternative', $mime);
        $this->assertStringContainsString('text/plain', $mime);
        $this->assertStringContainsString('text/html', $mime);
    }

    public function testOneInstanceServesBothSendsAndRecipientsDoNotLeak(): void
    {
        $made = 0;
        $captured = null;
        $mailer = new SmtpMailer($this->cfg(), function () use (&$made, &$captured): PHPMailer {
            $made++;
            return $captured = new OfflinePhpMailer(true);
        });
        $mailer->send(new Message(['a@example.com'], 's1', 'h', 't', 'r@example.com'));
        $mailer->send(new Message(['b@example.com'], 's2', 'h', 't'));
        $this->assertSame(1, $made);
        $mime = $captured->getSentMIMEMessage();
        $this->assertStringContainsString('To: b@example.com', $mime);
        $this->assertStringNotContainsString('a@example.com', $mime);
        $this->assertStringNotContainsString('Reply-To:', $mime);
        $mailer->close();
        $mailer->send(new Message(['c@example.com'], 's3', 'h', 't'));
        $this->assertSame(2, $made);
    }

    public function testAttachmentIsAddedAsStringAndDoesNotLeakToNextSend(): void
    {
        $captured = null;
        $mailer = new SmtpMailer($this->cfg(), function () use (&$captured): PHPMailer {
            return $captured = new OfflinePhpMailer(true);
        });
        $att = new \Guardia\Api\Mail\Attachment('cotizacion-guardia-virtual-ABCDEFGH2345.pdf', 'application/pdf', "%PDF-1.4\nbody");
        $this->assertTrue($mailer->send(new Message(['a@example.com'], 's', '<p>h</p>', 't', null, '', [$att])));
        $mime = $captured->getSentMIMEMessage();
        $this->assertStringContainsString('Content-Type: application/pdf; name=cotizacion-guardia-virtual-ABCDEFGH2345.pdf', $mime);
        $this->assertStringContainsString(base64_encode("%PDF-1.4\nbody"), $mime);
        $this->assertTrue($mailer->send(new Message(['b@example.com'], 's', '<p>h</p>', 't')));
        $this->assertStringNotContainsString('application/pdf', $captured->getSentMIMEMessage());
    }

    public function testStarttlsMapping(): void
    {
        $captured = null;
        $mailer = new SmtpMailer($this->cfg(['port' => 587, 'secure' => 'tls']), function () use (&$captured): PHPMailer {
            return $captured = new OfflinePhpMailer(true);
        });
        $mailer->send(new Message(['a@example.com'], 's', 'h', 't'));
        $this->assertSame(PHPMailer::ENCRYPTION_STARTTLS, $captured->SMTPSecure);
    }

    public function testFailureReturnsFalseAndNeverThrows(): void
    {
        $mailer = new SmtpMailer($this->cfg(), static function (): PHPMailer {
            return new class (true) extends PHPMailer {
                public function send(): bool
                {
                    throw new \PHPMailer\PHPMailer\Exception('fail ana@example.com');
                }
            };
        });
        $this->assertFalse($mailer->send(new Message(['a@example.com'], 's', 'h', 't')));
    }
}
