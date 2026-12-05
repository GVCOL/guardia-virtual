<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Guardia\Api\Log\Logger;
use Throwable;

final class MailQuoteNotifier implements QuoteNotifier
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly QuoteMailBuilder $builder,
        private readonly Logger $logger,
    ) {
    }

    public function notify(array $quote, array $estimate): bool
    {
        $id = (string) $quote['publicId'];
        $client = $this->attempt(fn () => $this->builder->forClient($quote, $estimate), 'mail_client_failed', $id);
        $owners = $this->attempt(fn () => $this->builder->forOwners($quote, $estimate), 'mail_owner_failed', $id);
        return $client && $owners;
    }

    /** @param \Closure(): Message $build */
    private function attempt(\Closure $build, string $code, string $id): bool
    {
        try {
            $ok = $this->mailer->send($build());
        } catch (Throwable) {
            $ok = false; // message text may hold addresses: only the code is logged
        }
        if (!$ok) {
            $this->logger->event($code, $id);
        }
        return $ok;
    }
}
