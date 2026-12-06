<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use DateTimeImmutable;

/** Decide con qué foto de precios se calcula una cotización. */
final class PriceBook
{
    /** Tiempo que se respeta la foto que el cliente vio después de que los dueños publican otra. */
    public const GRACE_SECONDS = 86400;

    public function __construct(private readonly PriceRepository $repo, private readonly int $priceValidDays)
    {
    }

    /** @return array{snapshotId:int, publishedAt:string, items:array<string,int>} lo único que se publica de una foto */
    public static function publicPayload(array $snapshot): array
    {
        return [
            'snapshotId' => $snapshot['id'],
            'publishedAt' => $snapshot['publishedAt']->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            'items' => $snapshot['units'],
        ];
    }

    /** @return array{id:int, publishedAt:DateTimeImmutable, units:array<string,int>}|null la última foto si no venció */
    public function current(DateTimeImmutable $now): ?array
    {
        $latest = $this->repo->latest();
        if ($latest === null || $now->getTimestamp() - $latest['publishedAt']->getTimestamp() > $this->priceValidDays * 86400) {
            return null;
        }
        return $latest;
    }

    /**
     * @return array{status:'ok', snapshot:array}|array{status:'unavailable'}|array{status:'changed', snapshot:array}
     */
    public function forQuote(?int $clientSnapshotId, DateTimeImmutable $now): array
    {
        $current = $this->current($now);
        if ($current === null) {
            return ['status' => 'unavailable'];
        }
        if ($clientSnapshotId === null || $clientSnapshotId === $current['id']) {
            return ['status' => 'ok', 'snapshot' => $current];
        }
        $seen = $this->repo->find($clientSnapshotId);
        $next = $seen === null ? null : $this->repo->nextAfter($clientSnapshotId);
        if ($seen !== null && $next !== null && $now->getTimestamp() - $next['publishedAt']->getTimestamp() < self::GRACE_SECONDS) {
            return ['status' => 'ok', 'snapshot' => $seen];
        }
        return ['status' => 'changed', 'snapshot' => $current];
    }
}
