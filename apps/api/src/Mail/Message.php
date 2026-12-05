<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use InvalidArgumentException;

/** Immutable mail. Header-bound values are sanitized here, independently of the validator. */
final class Message
{
    /** @var list<string> */
    public readonly array $to;
    public readonly ?string $replyTo;
    public readonly string $replyToName;
    public readonly string $subject;
    /** @var list<Attachment> */
    public readonly array $attachments;

    /** @param list<string> $to @param list<Attachment> $attachments */
    public function __construct(
        array $to,
        string $subject,
        public readonly string $html,
        public readonly string $text,
        ?string $replyTo = null,
        string $replyToName = '',
        array $attachments = [],
    ) {
        if ($to === [] || !array_is_list($to)) {
            throw new InvalidArgumentException('mail_no_recipients');
        }
        $this->to = array_map(self::address(...), $to);
        $this->replyTo = $replyTo === null ? null : self::address($replyTo);
        $this->replyToName = self::headerText($replyToName);
        $this->subject = self::headerText($subject);
        if (!array_is_list($attachments) || array_filter($attachments, static fn ($a): bool => !$a instanceof Attachment) !== []) {
            throw new InvalidArgumentException('mail_invalid_attachment');
        }
        $this->attachments = $attachments;
    }

    /** Rejects (never repairs) anything that is not a plain single address. */
    public static function address(string $a): string
    {
        if (preg_match('/[\x00-\x1F\x7F<>,;"\s]/', $a) === 1 || filter_var($a, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('mail_invalid_address');
        }
        return $a;
    }

    /** Strips control characters (CR, LF, NUL, tabs...) from a value placed in a header. */
    public static function headerText(string $s): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s));
    }
}
