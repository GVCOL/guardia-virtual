<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use PDO;

/** The only write path of the owners view over quotes: sales follow-up state and an internal note. */
final class QuoteFollowUp
{
    public const STATES = ['new', 'contacted', 'closed'];
    public const MAX_NOTE_CHARS = 500;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return bool true when the quote exists and the state is valid; the note is trimmed and capped */
    public function update(string $publicId, string $state, string $note): bool
    {
        if (!in_array($state, self::STATES, true) || preg_match('/^[A-Za-z0-9]{1,16}$/D', $publicId) !== 1) {
            return false;
        }
        $note = mb_substr(trim($note), 0, self::MAX_NOTE_CHARS, 'UTF-8');
        $upd = $this->pdo->prepare('UPDATE quotes SET follow_up = ?, admin_note = ? WHERE public_id = ?');
        $upd->execute([$state, $note, $publicId]);
        // rowCount is 0 when nothing changed, so confirm existence instead.
        $chk = $this->pdo->prepare('SELECT 1 FROM quotes WHERE public_id = ?');
        $chk->execute([$publicId]);
        return $chk->fetchColumn() !== false;
    }
}
