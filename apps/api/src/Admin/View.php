<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use InvalidArgumentException;
use Throwable;

/** Renders templates/admin/<name>.php. Templates output only through $e (HTML escape). */
final class View
{
    public function __construct(private readonly string $dir)
    {
    }

    public static function escape(mixed $s): string
    {
        return htmlspecialchars(is_scalar($s) ? (string) $s : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $v */
    public function render(string $name, array $v): string
    {
        if (preg_match('/^[a-z]+$/D', $name) !== 1) {
            throw new InvalidArgumentException('bad_template');
        }
        $e = self::escape(...);
        $file = $this->dir . '/' . $name . '.php';
        ob_start();
        try {
            (static function (string $__file, array $v, \Closure $e): void {
                require $__file;
            })($file, $v, $e);
        } catch (Throwable $t) {
            ob_end_clean();
            throw $t;
        }
        return (string) ob_get_clean();
    }
}
