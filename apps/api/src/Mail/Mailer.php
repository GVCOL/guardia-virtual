<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

interface Mailer
{
    /** True only when the message was accepted for delivery. Must not log personal data. */
    public function send(Message $m): bool;

    /** Releases any connection kept open between sends. Safe to call more than once. */
    public function close(): void;
}
