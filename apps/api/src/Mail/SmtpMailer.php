<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Closure;
use Guardia\Api\ConfigException;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class SmtpMailer implements Mailer, ReportsConnectionFailure
{
    private const KEYS = ['host', 'port', 'secure', 'user', 'pass', 'from_email', 'from_name'];

    /** @var Closure(): PHPMailer */
    private readonly Closure $factory;
    private ?PHPMailer $mail = null;
    private bool $connectionFailure = false;

    /** @param array<string, mixed> $smtp @param (Closure(): PHPMailer)|null $factory test seam */
    public function __construct(private readonly array $smtp, ?Closure $factory = null)
    {
        self::validate($smtp);
        $this->factory = $factory ?? static fn (): PHPMailer => new PHPMailer(true);
    }

    /** @param array<string, mixed> $c */
    public static function validate(array $c): void
    {
        foreach (array_keys($c) as $k) {
            if (!in_array($k, self::KEYS, true)) {
                throw new ConfigException('config_invalid_smtp');
            }
        }
        $ok = is_string($c['host'] ?? null) && preg_match('/^[A-Za-z0-9.-]{1,253}$/D', $c['host']) === 1
            && is_int($c['port'] ?? null) && $c['port'] >= 1 && $c['port'] <= 65535
            && in_array($c['secure'] ?? null, ['ssl', 'tls'], true)
            && is_string($c['user'] ?? null) && $c['user'] !== '' && preg_match('/[\r\n]/', $c['user']) === 0
            && is_string($c['pass'] ?? null) && $c['pass'] !== ''
            && is_string($c['from_email'] ?? null) && filter_var($c['from_email'], FILTER_VALIDATE_EMAIL) !== false
            && is_string($c['from_name'] ?? null) && $c['from_name'] !== ''
            && preg_match('/[\x00-\x1F\x7F]/', $c['from_name']) === 0;
        if (!$ok) {
            throw new ConfigException('config_invalid_smtp');
        }
    }

    public function send(Message $m): bool
    {
        $this->connectionFailure = false;
        try {
            // One PHPMailer (and, with SMTPKeepAlive, one SMTP connection) serves every send.
            $this->mail ??= ($this->factory)();
            $this->mail->clearAllRecipients();
            $this->mail->clearReplyTos();
            $this->configure($this->mail, $m);
            return $this->mail->send();
        } catch (Throwable) {
            // PHPMailer's ErrorInfo can carry addresses: nothing from it is kept.
            $smtp = $this->mail?->getSMTPInstance();
            $this->connectionFailure = $smtp === null || !$smtp->connected();
            return false;
        }
    }

    public function lastFailureWasConnection(): bool
    {
        return $this->connectionFailure;
    }

    public function close(): void
    {
        try {
            $this->mail?->smtpClose();
        } catch (Throwable) {
        }
        $this->mail = null;
    }

    private function configure(PHPMailer $mail, Message $m): void
    {
        $s = $this->smtp;
        $mail->isSMTP();
        $mail->Host = $s['host'];
        $mail->Port = $s['port'];
        $mail->SMTPSecure = $s['secure'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth = true;
        $mail->Username = $s['user'];
        $mail->Password = $s['pass'];
        $mail->SMTPDebug = 0;
        $mail->Timeout = 8;   // connect and socket read timeout, seconds
        $mail->getSMTPInstance()->Timelimit = 8; // wait for each SMTP command reply, seconds
        $mail->SMTPKeepAlive = true;
        $mail->XMailer = ' '; // do not advertise the PHPMailer version
        // TLS peer verification stays at PHPMailer's secure default (no SMTPOptions override).
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = PHPMailer::ENCODING_BASE64;
        $mail->setFrom($s['from_email'], Message::headerText($s['from_name']));
        foreach ($m->to as $to) {
            $mail->addAddress($to);
        }
        if ($m->replyTo !== null) {
            $mail->addReplyTo($m->replyTo, $m->replyToName);
        }
        $mail->clearAttachments();
        foreach ($m->attachments as $a) {
            $mail->addStringAttachment($a->bytes, $a->name, PHPMailer::ENCODING_BASE64, $a->mime);
        }
        $mail->Subject = $m->subject;
        $mail->isHTML(true);
        $mail->Body = $m->html;
        $mail->AltBody = $m->text;
    }
}
