<?php

declare(strict_types=1);

namespace Guardia\Api\Backup;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use Throwable;

/** Writes one encrypted dump into a private directory and rotates old ones by the timestamp in the NAME. */
final class EncryptedBackup
{
    public const NAME_PATTERN = '/^guardia-\d{8}T\d{6}Z\.sql\.gvbk$/D';

    /** @return string path of the created file */
    public static function create(PDO $pdo, string $dir, string $publicKey, DateTimeImmutable $now, int $keep = 7): string
    {
        if ($keep < 1) {
            throw new RuntimeException('keep must be at least 1');
        }
        $old = umask(0077);
        try {
            if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
                throw new RuntimeException('Cannot create backup directory');
            }
            $dir = rtrim($dir, '/');
            $name = 'guardia-' . $now->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z') . '.sql.gvbk';
            $final = "$dir/$name";
            if (file_exists($final)) {
                throw new RuntimeException('Backup already exists');
            }
            $tmp = "$dir/.$name.part";
            $fh = fopen($tmp, 'xb');
            if ($fh === false) {
                throw new RuntimeException('Cannot create backup file');
            }
            try {
                $stream = SealedStream::open($fh, $publicKey);
                SqlDumper::dump($pdo, static function (string $sql) use ($stream): void {
                    $stream->push($sql);
                });
                $stream->finish();
                if (!fflush($fh) || !fclose($fh)) {
                    throw new RuntimeException('Cannot flush backup file');
                }
                $fh = null;
                if (!rename($tmp, $final)) {
                    throw new RuntimeException('Cannot finalize backup file');
                }
            } catch (Throwable $e) {
                if (is_resource($fh)) {
                    fclose($fh);
                }
                @unlink($tmp);
                throw $e;
            }
            self::rotate($dir, $keep);
            return $final;
        } finally {
            umask($old);
        }
    }

    /** Deletes the oldest files matching NAME_PATTERN beyond $keep. Returns how many. */
    public static function rotate(string $dir, int $keep): int
    {
        $names = [];
        foreach (scandir($dir) ?: [] as $f) {
            if (preg_match(self::NAME_PATTERN, $f) === 1) {
                $names[] = $f;
            }
        }
        sort($names, SORT_STRING); // timestamp in the name sorts chronologically
        $del = array_slice($names, 0, max(0, count($names) - $keep));
        foreach ($del as $f) {
            unlink("$dir/$f");
        }
        return count($del);
    }
}
