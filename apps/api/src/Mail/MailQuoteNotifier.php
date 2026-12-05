<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Guardia\Api\Log\Logger;
use Throwable;

final class MailQuoteNotifier implements QuoteNotifier
{
    /** Seconds after which a failed first send is not followed by a second attempt. */
    public const DEADLINE_SECONDS = 12.0;

    /** @var \Closure(): float monotonic seconds */
    private readonly \Closure $clock;

    /** @param (\Closure(): float)|null $clock */
    public function __construct(
        private readonly Mailer $mailer,
        private readonly QuoteMailBuilder $builder,
        private readonly Logger $logger,
        ?\Closure $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): float => hrtime(true) / 1e9;
    }

    public function notify(array $quote, array $estimate): bool
    {
        $id = (string) $quote['publicId'];
        $start = ($this->clock)();
        try {
            // Owners first: that mail is the business-critical one.
            $owners = $this->attempt(fn () => $this->builder->forOwners($quote, $estimate), 'mail_owner_failed', $id);
            if (!$owners && $this->mustStop($start)) {
                $this->logger->event('mail_deadline_exceeded', $id);
                $this->logger->event('mail_client_failed', $id);
                return false;
            }
            $client = $this->attempt(fn () => $this->builder->forClient($quote, $estimate), 'mail_client_failed', $id);
        } finally {
            try {
                $this->mailer->close();
            } catch (Throwable) {
            }
        }
        return $client && $owners;
    }

    private function mustStop(float $start): bool
    {
        return (($this->clock)() - $start) > self::DEADLINE_SECONDS
            || ($this->mailer instanceof ReportsConnectionFailure && $this->mailer->lastFailureWasConnection());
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
