<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Privacy;

use Guardia\Api\Privacy\SubjectRequest;
use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\QuoteFixtures;
use PDO;
use PDOStatement;
use RuntimeException;

final class SubjectRequestTest extends DbTestCase
{
    private const SECRET = 'privacy-secret-privacy-secret-0123456789';

    protected function connect(string $dsn, string $user, string $pass, array $opts): PDO
    {
        return new class ($dsn, $user, $pass, $opts) extends PDO {
            public bool $failOnLog = false;

            public function prepare(string $query, array $options = []): PDOStatement|false
            {
                if ($this->failOnLog && str_contains($query, 'INSERT INTO privacy_log')) {
                    throw new RuntimeException('boom');
                }
                return parent::prepare($query, $options);
            }
        };
    }

    private function logRows(): array
    {
        return $this->pdo->query('SELECT * FROM privacy_log ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function testDeleteOnlyRemovesThatEmailAndLogsHashOnly(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'b@x.com']);
        $n = SubjectRequest::delete($this->pdo, 'a@x.com', self::SECRET);
        $this->assertSame(4, $n); // 2 quotes + 2 consents
        $this->assertSame(1, $this->rows('quotes'));
        $this->assertSame(1, $this->rows('consents'));
        $this->assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM quotes WHERE email = 'b@x.com'")->fetchColumn());
        $log = $this->logRows();
        $this->assertCount(1, $log);
        $this->assertSame('delete', $log[0]['action']);
        $this->assertSame(4, (int) $log[0]['rows_affected']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', $log[0]['email_hash']);
        $this->assertSame(hash_hmac('sha256', 'a@x.com', self::SECRET), $log[0]['email_hash']);
        $this->assertStringNotContainsStringIgnoringCase('a@x.com', implode('|', $log[0]));
        $this->assertStringNotContainsString('x.com', implode('|', $log[0]));
    }

    public function testCaseAndWhitespaceInsensitive(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'A@X.com']);
        $this->assertCount(2, SubjectRequest::export($this->pdo, "  A@x.COM \n", self::SECRET));
        $this->assertSame(4, SubjectRequest::delete($this->pdo, ' a@X.com ', self::SECRET));
        $this->assertSame(0, $this->rows('quotes'));
        $log = $this->logRows();
        $this->assertSame($log[0]['email_hash'], $log[1]['email_hash']);
    }

    public function testExportUnknownEmailIsEmptyAndLogged(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        $this->assertSame([], SubjectRequest::export($this->pdo, 'nobody@x.com', self::SECRET));
        $log = $this->logRows();
        $this->assertCount(1, $log);
        $this->assertSame('export', $log[0]['action']);
        $this->assertSame(0, (int) $log[0]['rows_affected']);
    }

    public function testExportContentAndDeleteUnknownReturnsZero(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com', 'name' => 'Ana', 'municipio' => 'Bello']);
        $rows = SubjectRequest::export($this->pdo, 'a@x.com', self::SECRET);
        $this->assertCount(1, $rows);
        foreach (['public_id', 'created_at', 'kind', 'property', 'zones', 'cameras', 'level', 'estimate_cop', 'municipio',
            'name', 'email', 'phone', 'status', 'follow_up', 'admin_note', 'purge_after', 'consent_created_at', 'consent_policy_version'] as $k) {
            $this->assertArrayHasKey($k, $rows[0]);
        }
        $this->assertSame('Ana', $rows[0]['name']);
        $this->assertSame(1, (int) $this->logRows()[0]['rows_affected']);
        $this->assertSame(0, SubjectRequest::delete($this->pdo, 'zz@x.com', self::SECRET));
        $log = $this->logRows();
        $this->assertCount(2, $log);
        $this->assertSame(0, (int) $log[1]['rows_affected']);
        $this->assertSame(1, $this->rows('quotes'));
    }

    public function testExportAndDeleteCoverInternalFollowUpNotes(): void
    {
        $id = QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        (new \Guardia\Api\Admin\QuoteFollowUp($this->pdo))->update($id, 'contacted', 'Pidio llamada en la tarde');
        $rows = SubjectRequest::export($this->pdo, 'a@x.com', self::SECRET);
        $this->assertSame('contacted', $rows[0]['follow_up']);
        $this->assertSame('Pidio llamada en la tarde', $rows[0]['admin_note']);
        SubjectRequest::delete($this->pdo, 'a@x.com', self::SECRET);
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM quotes WHERE admin_note <> ''")->fetchColumn(), 'deleting the quote deletes its notes');
    }

    public function testWildcardsAndPrefixesAreLiteral(): void
    {
        foreach (['a@x.com', 'aa@x.com', 'a@x.com.co', 'ab@x.com', 'a_@x.com', 'a%@x.com'] as $e) {
            QuoteFixtures::insert($this->pdo, ['email' => $e]);
        }
        $this->assertSame([], SubjectRequest::export($this->pdo, 'a%@y.com', self::SECRET));
        $this->assertCount(1, SubjectRequest::export($this->pdo, 'a%@x.com', self::SECRET));
        $this->assertSame(2, SubjectRequest::delete($this->pdo, 'a_@x.com', self::SECRET));
        $this->assertSame(2, SubjectRequest::delete($this->pdo, 'a%@x.com', self::SECRET));
        $this->assertSame(4, $this->rows('quotes'));
        $this->assertSame(0, SubjectRequest::delete($this->pdo, '%@x.com', self::SECRET));
        $this->assertSame(4, $this->rows('quotes'));
    }

    public function testConsentsSharedWithOtherQuotesOrUnrelatedAreKept(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        $shared = (int) $this->pdo->query("SELECT consent_id FROM quotes WHERE email = 'a@x.com'")->fetchColumn();
        // another person's quote referencing the same consent
        QuoteFixtures::insert($this->pdo, ['email' => 'b@x.com']);
        $this->pdo->exec("UPDATE quotes SET consent_id = $shared WHERE email = 'b@x.com'");
        // an unrelated orphan consent
        $this->pdo->exec("INSERT INTO consents (created_at, policy_version, policy_sha256, ip_hash) VALUES ('2026-01-01 00:00:00', 'v', '" . str_repeat('a', 64) . "', '" . str_repeat('b', 64) . "')");
        $before = $this->rows('consents');
        $this->assertSame(1, SubjectRequest::delete($this->pdo, 'a@x.com', self::SECRET)); // only the quote
        $this->assertSame($before, $this->rows('consents')); // shared and unrelated consents kept
        $this->assertSame(1, $this->rows('quotes'));
    }

    public function testRollbackWhenLogInsertFails(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        $this->pdo->failOnLog = true;
        try {
            SubjectRequest::delete($this->pdo, 'a@x.com', self::SECRET);
            $this->fail('expected exception');
        } catch (RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }
        $this->assertSame(1, $this->rows('quotes'));
        $this->assertSame(1, $this->rows('consents'));
        $this->assertSame(0, $this->rows('privacy_log'));
        $this->assertFalse($this->pdo->inTransaction());
    }

    public function testPreviewCountsWithoutWritingAndSpareSharedConsents(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'b@x.com']);
        $shared = (int) $this->pdo->query("SELECT consent_id FROM quotes WHERE email = 'b@x.com'")->fetchColumn();
        $this->pdo->exec("UPDATE quotes SET consent_id = $shared WHERE email = 'a@x.com' ORDER BY id LIMIT 1");
        $this->assertSame(['quotes' => 2, 'consents' => 1], SubjectRequest::preview($this->pdo, ' A@x.com ', self::SECRET));
        $this->assertSame(3, $this->rows('quotes'));
        $this->assertSame(0, $this->rows('privacy_log'));
        $this->assertSame(['quotes' => 0, 'consents' => 0], SubjectRequest::preview($this->pdo, 'z@x.com', self::SECRET));
    }

    public function testExportLogsOnlyAfterSuccessfulEncoding(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        try {
            SubjectRequest::exportJson($this->pdo, 'a@x.com', self::SECRET, 1);
            $this->fail('expected JsonException');
        } catch (\JsonException) {
            $this->assertSame(0, $this->rows('privacy_log'));
        }
        $this->assertNotSame('', SubjectRequest::exportJson($this->pdo, 'a@x.com', self::SECRET));
        $this->assertSame(1, $this->rows('privacy_log'));
    }

    public function testRejectsShortSecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SubjectRequest::delete($this->pdo, 'a@x.com', 'short');
    }
}
