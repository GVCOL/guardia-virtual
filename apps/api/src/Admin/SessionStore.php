<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

/** Minimal session abstraction so AdminApp can be tested without PHP's session machinery. */
interface SessionStore
{
    public function get(string $key): mixed;

    public function set(string $key, mixed $value): void;

    /** New session id, data kept, old id destroyed (fixation defense). */
    public function regenerate(): void;

    /** Drops all data and the current id; later writes go to a fresh session. */
    public function reset(): void;
}
