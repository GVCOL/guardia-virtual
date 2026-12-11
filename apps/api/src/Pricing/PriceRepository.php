<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

/** Fotos inmutables de precios. Las horas se guardan en UTC. */
final class PriceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, array{refs: list<array{priceCop:int, source:string}>, costCop:int, discountPct:int, referenceCop:int, unitCop:int, floorApplied:bool}> $items
     */
    public function publish(array $items, ?int $adminId, DateTimeImmutable $now, ?string $note): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO price_snapshots (created_at, admin_id, note) VALUES (?, ?, ?)')
                ->execute([self::utc($now), $adminId, $note]);
            $id = (int) $this->pdo->lastInsertId();
            $item = $this->pdo->prepare(
                'INSERT INTO price_items (snapshot_id, item_key, reference_cop, cost_cop, discount_pct, unit_cop, floor_applied)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ref = $this->pdo->prepare(
                'INSERT INTO price_references (snapshot_id, item_key, price_cop, source) VALUES (?, ?, ?, ?)'
            );
            foreach ($items as $key => $it) {
                $item->execute([$id, $key, $it['referenceCop'], $it['costCop'], $it['discountPct'], $it['unitCop'], $it['floorApplied'] ? 1 : 0]);
                foreach ($it['refs'] as $r) {
                    $ref->execute([$id, $key, $r['priceCop'], $r['source']]);
                }
            }
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array{id:int, publishedAt:DateTimeImmutable, units:array<string,int>}|null */
    public function latest(): ?array
    {
        $row = $this->pdo->query('SELECT id, created_at FROM price_snapshots ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->withUnits($row);
    }

    /** @return array{id:int, publishedAt:DateTimeImmutable, units:array<string,int>}|null */
    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, created_at FROM price_snapshots WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->withUnits($row);
    }

    /** @return array{id:int, publishedAt:DateTimeImmutable}|null */
    public function nextAfter(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, created_at FROM price_snapshots WHERE id > ? ORDER BY id ASC LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : ['id' => (int) $row['id'], 'publishedAt' => self::parse((string) $row['created_at'])];
    }

    /** @return list<array{id:int, publishedAt:DateTimeImmutable, adminEmail:?string, note:?string}> */
    public function history(int $limit = 30): array
    {
        $st = $this->pdo->prepare(
            'SELECT s.id, s.created_at, s.note, a.email FROM price_snapshots s
             LEFT JOIN admins a ON a.id = s.admin_id ORDER BY s.id DESC LIMIT ' . max(1, min(200, $limit))
        );
        $st->execute();
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = [
                'id' => (int) $r['id'], 'publishedAt' => self::parse((string) $r['created_at']),
                'adminEmail' => $r['email'] === null ? null : (string) $r['email'],
                'note' => $r['note'] === null ? null : (string) $r['note'],
            ];
        }
        return $out;
    }

    /**
     * @return array{id:int, publishedAt:DateTimeImmutable, adminEmail:?string, note:?string, items: array<string, array{refs: list<array{priceCop:int, source:string}>, costCop:int, discountPct:int, referenceCop:int, unitCop:int, floorApplied:bool}>}|null
     */
    public function detail(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT s.id, s.created_at, s.note, a.email FROM price_snapshots s
             LEFT JOIN admins a ON a.id = s.admin_id WHERE s.id = ?'
        );
        $st->execute([$id]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if ($r === false) {
            return null;
        }
        $items = [];
        $st = $this->pdo->prepare('SELECT * FROM price_items WHERE snapshot_id = ? ORDER BY item_key');
        $st->execute([$id]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i) {
            $items[(string) $i['item_key']] = [
                'refs' => [], 'costCop' => (int) $i['cost_cop'], 'discountPct' => (int) $i['discount_pct'],
                'referenceCop' => (int) $i['reference_cop'], 'unitCop' => (int) $i['unit_cop'], 'floorApplied' => (int) $i['floor_applied'] === 1,
            ];
        }
        $st = $this->pdo->prepare('SELECT item_key, price_cop, source FROM price_references WHERE snapshot_id = ? ORDER BY id');
        $st->execute([$id]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $ref) {
            if (isset($items[(string) $ref['item_key']])) {
                $items[(string) $ref['item_key']]['refs'][] = ['priceCop' => (int) $ref['price_cop'], 'source' => (string) $ref['source']];
            }
        }
        return [
            'id' => (int) $r['id'], 'publishedAt' => self::parse((string) $r['created_at']),
            'adminEmail' => $r['email'] === null ? null : (string) $r['email'],
            'note' => $r['note'] === null ? null : (string) $r['note'], 'items' => $items,
        ];
    }

    /** @param array<string,mixed> $row */
    private function withUnits(array $row): array
    {
        $st = $this->pdo->prepare('SELECT item_key, unit_cop FROM price_items WHERE snapshot_id = ?');
        $st->execute([(int) $row['id']]);
        $units = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i) {
            $units[(string) $i['item_key']] = (int) $i['unit_cop'];
        }
        return ['id' => (int) $row['id'], 'publishedAt' => self::parse((string) $row['created_at']), 'units' => $units];
    }

    private static function utc(DateTimeImmutable $d): string
    {
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private static function parse(string $s): DateTimeImmutable
    {
        return new DateTimeImmutable($s, new DateTimeZone('UTC'));
    }
}
