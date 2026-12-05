<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Support;

use Guardia\Api\Admin\SessionStore;

/** In-memory session: one "browser" whose session id changes on regenerate/reset. */
final class ArraySessionStore implements SessionStore
{
    /** @var array<string, mixed> */
    public array $data = [];
    public string $id;
    public int $regenerations = 0;

    public function __construct()
    {
        $this->id = bin2hex(random_bytes(8));
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function regenerate(): void
    {
        $this->id = bin2hex(random_bytes(8));
        $this->regenerations++;
    }

    public function reset(): void
    {
        $this->data = [];
        $this->regenerate();
    }
}
