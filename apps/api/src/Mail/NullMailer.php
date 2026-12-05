<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Guardia\Api\Log\Logger;

/** Dev/serve mailer: delivers nothing, logs only a code. */
final class NullMailer implements Mailer
{
    public function __construct(private readonly Logger $logger)
    {
    }

    public function send(Message $m): bool
    {
        $this->logger->event('mail_null_mailer');
        return true;
    }
}
