<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

use Closure;
use DateTimeImmutable;
use Guardia\Api\Log\Logger;
use Guardia\Api\Repo\ReviewRepository;
use Throwable;

/** Receives a customer review. It is stored as pending: nothing is public until the owners publish it. */
final class ReviewController
{
    private readonly ReviewValidator $validator;

    /**
     * @param array<string, string> $policyVersions version => sha256
     * @param Closure(): DateTimeImmutable $clock
     * @param Closure(): string $idGenerator
     */
    public function __construct(
        private readonly ReviewRepository $repo,
        private readonly TurnstileVerifier $turnstile,
        private readonly RateLimiter $rateLimiter,
        private readonly Closure $clock,
        private readonly Closure $idGenerator,
        private readonly array $policyVersions,
        private readonly string $ipHashSecret,
        private readonly Logger $logger,
    ) {
        $this->validator = new ReviewValidator($policyVersions);
    }

    /** @return array{status: int, body: array<string, mixed>} */
    public function handle(array $body, string $ip): array
    {
        $now = ($this->clock)();
        $ipHash = hash_hmac('sha256', IpKey::of($ip), $this->ipHashSecret);
        // Own rate-limit key: reviews must not eat the quote allowance of the same address.
        $rateKey = hash_hmac('sha256', 'review|' . IpKey::of($ip), $this->ipHashSecret);

        try {
            $allowed = $this->rateLimiter->hit($rateKey, $now);
        } catch (Throwable) {
            $this->logger->event('rate_limit_failed');
            return ['status' => 500, 'body' => ['ok' => false, 'error' => 'server_error']];
        }
        if (!$allowed) {
            return ['status' => 429, 'body' => ['ok' => false, 'error' => 'rate_limited']];
        }

        // Honeypot: looks like success, stores nothing.
        if (!in_array($body['website'] ?? null, ['', null], true)) {
            $this->logger->event('review_honeypot');
            return ['status' => 200, 'body' => ['ok' => true]];
        }

        ['errors' => $errors, 'data' => $d] = $this->validator->validate($body);
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'errors' => $errors]];
        }
        if (!$this->turnstile->verify($d['turnstileToken'], $ip)) {
            return ['status' => 422, 'body' => ['ok' => false, 'errors' => [
                'turnstileToken' => 'No pudimos verificar que eres una persona, intenta de nuevo',
            ]]];
        }

        try {
            $id = $this->repo->create(
                [
                    'policyVersion' => $d['policyVersion'],
                    'policySha256' => $this->policyVersions[$d['policyVersion']],
                    'ipHash' => $ipHash,
                ],
                $d,
                $now,
                $this->idGenerator,
            );
        } catch (Throwable) {
            $this->logger->event('review_store_failed');
            return ['status' => 500, 'body' => ['ok' => false, 'error' => 'server_error']];
        }
        return ['status' => 201, 'body' => ['ok' => true, 'reviewId' => $id]];
    }
}
