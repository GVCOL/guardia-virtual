<?php

declare(strict_types=1);

namespace Guardia\Api\Ops;

use RuntimeException;

/** Writes "last success" status files (UTC timestamp + counts only) outside the web root. */
final class Heartbeat
{
    /** @param array<string, int> $counts */
    public static function write(string $dir, string $job, \DateTimeImmutable $now, array $counts = []): void
    {
        if (preg_match('/^[a-z0-9_-]{1,32}$/D', $job) !== 1) {
            throw new RuntimeException('Invalid job name');
        }
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create status directory');
        }
        $line = 'ok ' . $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        foreach ($counts as $k => $v) {
            $line .= ' ' . preg_replace('/[^a-z0-9_]/', '', $k) . '=' . $v;
        }
        $tmp = rtrim($dir, '/') . '/.' . $job . '.status.tmp';
        $old = umask(0077);
        $ok = file_put_contents($tmp, $line . "\n") !== false && rename($tmp, rtrim($dir, '/') . '/' . $job . '.status');
        umask($old);
        if (!$ok) {
            throw new RuntimeException('Cannot write status file');
        }
    }
}
