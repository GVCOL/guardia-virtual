<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Guardia\Api\Log\Logger;

/** Dev/serve mailer: delivers nothing, reports failure, logs only a code. */
final class NullMailer implements Mailer
{
    public function __construct(private readonly Logger $logger)
    {
    }

    public function send(Message $m): bool
    {
        $this->logger->event('mail_null_mailer');
        return false; // nothing was delivered: dev quotes end as mail_failed (notified:false)
    }

    public function close(): void
    {
    }
}
