<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

use Closure;
use DateTimeImmutable;
use Guardia\Api\Pricing\PriceBook;
use Throwable;

/** GET /api/prices: solo precios unitarios; nunca costos, descuentos, referencias ni fuentes. */
final class PricesController
{
    /** @param Closure(): DateTimeImmutable $clock */
    public function __construct(private readonly PriceBook $book, private readonly Closure $clock)
    {
    }

    /** @return array{status:int, body:array<string,mixed>, headers:array<string,string>} */
    public function handle(string $method): array
    {
        $headers = ['Cache-Control' => 'no-store'];
        if ($method !== 'GET') {
            return ['status' => 405, 'body' => ['ok' => false, 'error' => 'method_not_allowed'], 'headers' => $headers + ['Allow' => 'GET']];
        }
        try {
            $current = $this->book->current(($this->clock)());
        } catch (Throwable) {
            return ['status' => 500, 'body' => ['ok' => false, 'error' => 'server_error'], 'headers' => $headers];
        }
        if ($current === null) {
            return ['status' => 503, 'body' => ['ok' => false, 'error' => 'prices_unavailable'], 'headers' => $headers];
        }
        return ['status' => 200, 'body' => ['ok' => true] + PriceBook::publicPayload($current), 'headers' => $headers];
    }
}
