<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use Guardia\Api\Admin\QuoteListQuery;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\QuoteFixtures;

final class QuoteListQueryTest extends DbTestCase
{
    public function testPageTwoOfThirtyRowsReturnsFive(): void
    {
        for ($i = 0; $i < 30; $i++) {
            QuoteFixtures::insert($this->pdo);
        }
        $q = new QuoteListQuery($this->pdo);
        $p1 = $q->page(1, null);
        $this->assertSame(30, $p1['total']);
        $this->assertCount(25, $p1['rows']);
        $p2 = $q->page(2, null);
        $this->assertCount(5, $p2['rows']);
        $this->assertSame(30, $p2['total']);
        $this->assertSame([], array_intersect(array_column($p1['rows'], 'public_id'), array_column($p2['rows'], 'public_id')));
        $this->assertSame($p1['rows'], $q->page(0, '')['rows']);
        $this->assertSame($p1['rows'], $q->page(-5, '  ')['rows']);
        $this->assertSame([], $q->page(PHP_INT_MAX, null)['rows']);
    }

    public function testSearchByEmailNameOrMunicipio(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'ana@example.com', 'name' => 'Ana', 'municipio' => 'Bello']);
        QuoteFixtures::insert($this->pdo, ['email' => 'beto@example.com', 'name' => 'Beto', 'municipio' => 'Envigado']);
        $q = new QuoteListQuery($this->pdo);
        $this->assertSame(1, $q->page(1, 'ana@')['total']);
        $this->assertSame(1, $q->page(1, 'BETO')['total']);
        $this->assertSame(1, $q->page(1, 'envig')['total']);
        $this->assertSame(0, $q->page(1, 'nadie')['total']);
    }

    public function testLikeWildcardsAreLiteral(): void
    {
        $this->assertLiteralSearch();
    }

    public function testLikeWildcardsAreLiteralUnderNoBackslashEscapes(): void
    {
        $this->pdo->exec("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_BACKSLASH_ESCAPES')");
        $this->assertLiteralSearch();
    }

    private function assertLiteralSearch(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'abc@example.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'a_c%x@example.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'back\\slash@example.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'bang!@example.com']);
        $q = new QuoteListQuery($this->pdo);
        $this->assertSame(1, $q->page(1, '%')['total'], 'only the row with a literal %');
        $this->assertSame(1, $q->page(1, '_')['total']);
        $this->assertSame(1, $q->page(1, 'a_c')['total']);
        $this->assertSame(1, $q->page(1, 'c%x')['total']);
        $this->assertSame(0, $q->page(1, 'a%@')['total']);
        $this->assertSame(1, $q->page(1, 'k\\s')['total']);
        $this->assertSame(1, $q->page(1, '\\')['total']);
        $this->assertSame(0, $q->page(1, '\\%')['total']);
        $this->assertSame(1, $q->page(1, '!')['total']);
        $this->assertSame(1, $q->page(1, 'g!@')['total']);
        $this->assertSame(0, $q->page(1, '!%')['total']);
        $this->assertSame(0, $q->page(1, '!_')['total']);
        $this->assertSame(0, $q->page(1, "' OR 1=1 -- ")['total']);
    }

    public function testFindByPublicIdAndExport(): void
    {
        $id = QuoteFixtures::insert($this->pdo, ['name' => 'Detalle']);
        QuoteFixtures::insert($this->pdo, ['name' => 'Otro']);
        $q = new QuoteListQuery($this->pdo);
        $row = $q->find($id);
        $this->assertSame('Detalle', $row['name']);
        $this->assertArrayHasKey('phone', $row);
        $this->assertNull($q->find('NOPE00000000'));
        $this->assertNull($q->find("x' OR '1'='1"));
        $this->assertCount(1, $q->forExport('Detalle'));
        $this->assertCount(2, $q->forExport(null));
        $this->assertCount(1, $q->forExport(null, 1));
    }

    public function testClassOnlyRunsSelect(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../src/Admin/QuoteListQuery.php');
        $this->assertDoesNotMatchRegularExpression('/\b(INSERT|UPDATE|DELETE|REPLACE|DROP|ALTER|TRUNCATE|CREATE)\b|->exec\(/i', $src);
    }
}
