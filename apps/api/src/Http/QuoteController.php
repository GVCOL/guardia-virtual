<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

use Closure;
use DateTimeImmutable;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\QuoteNotifier;
use Guardia\Api\Repo\QuoteRepository;
use PDO;
use Throwable;

final class QuoteController
{
    private readonly Validator $validator;
    private readonly QuoteRepository $repo;

    /**
     * @param Closure(array, array): array $estimator
     * @param list<string> $municipios
     * @param array<string, string> $policyVersions version => sha256
     * @param Closure(): DateTimeImmutable $clock
     * @param Closure(): string $idGenerator
     */
    public function __construct(
        PDO $pdo,
        private readonly Closure $estimator,
        private readonly array $rules,
        array $municipios,
        private readonly TurnstileVerifier $turnstile,
        private readonly RateLimiter $rateLimiter,
        private readonly Closure $clock,
        private readonly Closure $idGenerator,
        private readonly array $policyVersions,
        private readonly string $ipHashSecret,
        private readonly Logger $logger,
        private readonly ?QuoteNotifier $notifier = null,
    ) {
        $this->validator = new Validator($rules, $municipios, $policyVersions, $estimator);
        $this->repo = new QuoteRepository($pdo);
    }

    /** @return array{status: int, body: array<string, mixed>} */
    public function handle(array $body, string $ip): array
    {
        $now = ($this->clock)();
        $ipHash = hash_hmac('sha256', IpKey::of($ip), $this->ipHashSecret);

        // Every request counts, including honeypot hits and invalid ones, and it
        // counts before Turnstile/validation so abuse cannot burn Cloudflare calls.
        try {
            $allowed = $this->rateLimiter->hit($ipHash, $now);
        } catch (Throwable) {
            $this->logger->event('rate_limit_failed');
            return ['status' => 500, 'body' => ['ok' => false, 'error' => 'server_error']];
        }
        if (!$allowed) {
            return ['status' => 429, 'body' => ['ok' => false, 'error' => 'rate_limited']];
        }

        // Honeypot: looks like success, stores nothing, carries no quoteId.
        if (!in_array($body['website'] ?? null, ['', null], true)) {
            $this->logger->event('honeypot');
            return ['status' => 200, 'body' => ['ok' => true]];
        }

        ['errors' => $errors, 'data' => $d] = $this->validator->validate($body);
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'errors' => $errors]];
        }

        // Only after local validation, so a fixable form error does not consume the token.
        if (!$this->turnstile->verify($d['turnstileToken'], $ip)) {
            return ['status' => 422, 'body' => ['ok' => false, 'errors' => [
                'turnstileToken' => 'No pudimos verificar que eres una persona, intenta de nuevo',
            ]]];
        }

        // The estimate is always computed here; any client 'estimate' is ignored.
        $estimate = ($this->estimator)([
            'property' => $d['property'], 'zones' => $d['zones'], 'cameras' => $d['cameras'], 'level' => $d['level'],
        ], $this->rules);

        try {
            $quoteId = $this->repo->create(
                [
                    'policyVersion' => $d['policyVersion'],
                    'policySha256' => $this->policyVersions[$d['policyVersion']],
                    'ipHash' => $ipHash,
                ],
                $d + ['estimateCop' => $estimate['totalCop'], 'rulesVersion' => $estimate['rulesVersion']],
                $now,
                $this->idGenerator,
            );
        } catch (Throwable) {
            $this->logger->event('quote_store_failed');
            return ['status' => 500, 'body' => ['ok' => false, 'error' => 'server_error']];
        }

        // Saved first, mailed after: a mail failure never loses the quote or turns the 201 into an error.
        $notified = false;
        if ($this->notifier !== null) {
            try {
                $notified = $this->notifier->notify(
                    $d + ['publicId' => $quoteId, 'createdAt' => $now],
                    $estimate,
                );
            } catch (Throwable) {
                $this->logger->event('mail_notify_failed', $quoteId);
            }
            try {
                $this->repo->markMailStatus($quoteId, $notified);
            } catch (Throwable) {
                $this->logger->event('quote_status_update_failed', $quoteId);
            }
        }

        return ['status' => 201, 'body' => [
            'ok' => true, 'quoteId' => $quoteId, 'estimate' => $estimate, 'notified' => $notified,
        ]];
    }
}
