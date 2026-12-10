<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use Guardia\Api\Admin\AdminApp;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class ReviewJsonTest extends TestCase
{
    public function testPublicJsonNeverContainsTheAuthorName(): void
    {
        $m = new ReflectionMethod(AdminApp::class, 'reviewJson');
        $json = (string) $m->invoke(null, [
            'public_id' => 'ABC123def456', 'created_at' => '2026-12-05 10:30:00', 'author' => 'Ana Pérez',
            'category' => 'hogar', 'detail' => 'Envigado', 'rating' => 5, 'body' => 'Todo quedó muy bien.',
        ]);
        $doc = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('Ana', $json);
        self::assertArrayNotHasKey('author', $doc);
        self::assertSame(
            ['slug', 'category', 'detail', 'rating', 'text', 'date', 'consent', 'draft'],
            array_keys($doc),
        );
        self::assertSame('resena-abc123def456', $doc['slug']);
    }
}
