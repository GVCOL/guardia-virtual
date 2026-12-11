<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use PDO;

/** Read-only queries over quotes for the owners view. Only ever runs SELECT. */
final class QuoteListQuery
{
    public const PER_PAGE = 25;
    /** CSV export cap: the export covers the whole search, bounded to this many rows (newest first). */
    public const EXPORT_CAP = 5000;
    public const MAX_SEARCH_CHARS = 100;

    private const COLUMNS = 'public_id, created_at, kind, property, zones, cameras, level, estimate_cop,'
        . ' rules_version, municipio, name, email, phone, status, follow_up, admin_note, purge_after';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(int $page, ?string $search, ?string $followUp = null): array
    {
        $page = max(1, $page);
        [$where, $params] = $this->where($search, $followUp);
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM quotes' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        // Clamp the offset so a huge page number cannot overflow; past the end simply yields no rows.
        $offset = min(($page - 1), 1_000_000) * self::PER_PAGE;
        $rows = $this->select($where, $params, self::PER_PAGE, $offset);
        return ['rows' => $rows, 'total' => $total];
    }

    /** @return list<array<string, mixed>> */
    public function forExport(?string $search, int $cap = self::EXPORT_CAP, ?string $followUp = null): array
    {
        [$where, $params] = $this->where($search, $followUp);
        return $this->select($where, $params, max(1, $cap), 0);
    }

    /** @return array<string, mixed>|null */
    public function find(string $publicId): ?array
    {
        if (preg_match('/^[A-Za-z0-9]{1,16}$/D', $publicId) !== 1) {
            return null;
        }
        $sel = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM quotes WHERE public_id = ?');
        $sel->execute([$publicId]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public static function escapeLike(string $s): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
    }

    /** @return array{0: string, 1: list<string>} */
    private function where(?string $search, ?string $followUp = null): array
    {
        $search = trim((string) $search);
        $clauses = [];
        $params = [];
        if ($search !== '') {
            $like = '%' . self::escapeLike(mb_substr($search, 0, self::MAX_SEARCH_CHARS, 'UTF-8')) . '%';
            // '!' as escape character: unlike '\\' it means the same with and without NO_BACKSLASH_ESCAPES.
            $esc = " ESCAPE '!'";
            $clauses[] = '(email LIKE ?' . $esc . ' OR name LIKE ?' . $esc . ' OR municipio LIKE ?' . $esc . ')';
            array_push($params, $like, $like, $like);
        }
        if ($followUp !== null && in_array($followUp, QuoteFollowUp::STATES, true)) {
            $clauses[] = 'follow_up = ?';
            $params[] = $followUp;
        }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }

    /**
     * @param list<string> $params
     * @return list<array<string, mixed>>
     */
    private function select(string $where, array $params, int $limit, int $offset): array
    {
        $sel = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM quotes' . $where
            . ' ORDER BY created_at DESC, id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $sel->execute($params);
        return $sel->fetchAll(PDO::FETCH_ASSOC);
    }
}
