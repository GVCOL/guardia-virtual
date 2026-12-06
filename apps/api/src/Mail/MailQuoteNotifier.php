<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Guardia\Api\Log\Logger;
use Guardia\Api\Pdf\QuotePdf;
use Throwable;

final class MailQuoteNotifier implements QuoteNotifier
{
    /** Seconds after which a failed first send is not followed by a second attempt. */
    public const DEADLINE_SECONDS = 12.0;

    /** @var \Closure(): float monotonic seconds */
    private readonly \Closure $clock;

    /**
     * @param (\Closure(): float)|null $clock
     * @param QuotePdf|(\Closure(array, array): string)|null $pdf renderer; the closure form is a test seam
     */
    public function __construct(
        private readonly Mailer $mailer,
        private readonly QuoteMailBuilder $builder,
        private readonly Logger $logger,
        ?\Closure $clock = null,
        private readonly QuotePdf|\Closure|null $pdf = null,
    ) {
        $this->clock = $clock ?? static fn (): float => hrtime(true) / 1e9;
    }

    public function notify(array $quote, array $estimate): bool
    {
        $id = (string) $quote['publicId'];
        // Rendered once, before the SMTP deadline clock starts and before any connection opens.
        $pdf = $this->renderPdf($quote, $estimate, $id);
        $start = ($this->clock)();
        try {
            // Owners first: that mail is the business-critical one.
            $owners = $this->attempt(fn () => $this->builder->forOwners($quote, $estimate), 'mail_owner_failed', $id);
            if (!$owners && $this->mustStop($start)) {
                $this->logger->event('mail_deadline_exceeded', $id);
                $this->logger->event('mail_client_failed', $id);
                return false;
            }
            $client = $this->attempt(fn () => $this->builder->forClient($quote, $estimate, $pdf), 'mail_client_failed', $id);
        } finally {
            try {
                $this->mailer->close();
            } catch (Throwable) {
            }
        }
        return $client && $owners;
    }

    /** Never throws: on any failure the client mail goes without attachment. */
    private function renderPdf(array $quote, array $estimate, string $id): ?string
    {
        if ($this->pdf === null) {
            return null;
        }
        try {
            $render = $this->pdf instanceof QuotePdf ? $this->pdf->render(...) : $this->pdf;
            return $render([
                'public_id' => $id,
                'created_at' => $quote['createdAt'] ?? null,
                'name' => $quote['name'] ?? null,
                'municipio' => $quote['municipio'] ?? null,
                'property' => $quote['property'] ?? null,
                'zones' => $quote['zones'] ?? [],
                'cameras' => $quote['cameras'] ?? null,
                'level' => $quote['level'] ?? null,
                'estimate_cop' => $estimate['totalCop'] ?? null,
                'rules_version' => $estimate['rulesVersion'] ?? null,
                'snapshot_id' => $quote['snapshotId'] ?? null,
            ], $estimate);
        } catch (Throwable) {
            $this->logger->event('pdf_render_failed', $id); // class/message may hold personal data: code only
            return null;
        }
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
