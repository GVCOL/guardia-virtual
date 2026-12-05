<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

use Guardia\Api\Mail\Mailer;
use Guardia\Api\Mail\Message;

/** Records every message; returns the scripted result (or throws) per call. */
final class FakeMailer implements Mailer, \Guardia\Api\Mail\ReportsConnectionFailure
{
    /** @var list<Message> */
    public array $sent = [];

    /** @param list<bool> $results consumed in order; the last one repeats */
    public function __construct(private array $results = [true], private bool $throw = false)
    {
    }

    public bool $connectionFailure = false;
    public int $closed = 0;

    public function lastFailureWasConnection(): bool
    {
        return $this->connectionFailure;
    }

    public function close(): void
    {
        $this->closed++;
    }

    public function send(Message $m): bool
    {
        $this->sent[] = $m;
        if ($this->throw) {
            throw new \RuntimeException('boom ana@example.com');
        }
        return count($this->results) > 1 ? array_shift($this->results) : $this->results[0];
    }
}
