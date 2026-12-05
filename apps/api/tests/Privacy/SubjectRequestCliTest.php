<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Privacy;

use Guardia\Api\Tests\Support\DbTestCase;
use Guardia\Api\Tests\Support\QuoteFixtures;

final class SubjectRequestCliTest extends DbTestCase
{
    private string $config;

    protected function setUp(): void
    {
        parent::setUp();
        $dsn = preg_replace('/;?dbname=[^;]*/', '', (string) getenv('TEST_DB_DSN')) . ';dbname=' . $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $this->config = tempnam(sys_get_temp_dir(), 'gvcfg');
        file_put_contents($this->config, '<?php return ' . var_export([
            'db' => ['dsn' => $dsn, 'user' => (string) getenv('TEST_DB_USER'), 'pass' => (string) getenv('TEST_DB_PASS')],
            'privacy_hash_secret' => str_repeat('s', 40),
        ], true) . ';');
    }

    protected function tearDown(): void
    {
        @unlink($this->config);
        parent::tearDown();
    }

    /** @return array{0: int, 1: string, 2: string} */
    private function runCli(array $args, string $stdin = ''): array
    {
        $cmd = array_merge([PHP_BINARY, __DIR__ . '/../../bin/subject-request.php'], $args);
        $env = ['GUARDIA_CONFIG' => $this->config, 'PATH' => (string) getenv('PATH')];
        $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        fwrite($pipes[0], $stdin);
        fclose($pipes[0]);
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        return [proc_close($p), $out, $err];
    }

    public function testDeleteViaStdinPrintsNoEmail(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'b@x.com']);
        [$code, $out, $err] = $this->runCli(['delete', '--stdin', '--yes'], "A@x.com\n");
        $this->assertSame(0, $code, $err);
        $this->assertMatchesRegularExpression('/^deleted rows=2 privacy_log_id=\d+$/D', trim($out));
        $this->assertStringNotContainsStringIgnoringCase('a@x.com', $out . $err);
        $this->assertSame(1, $this->rows('quotes'));
        $this->assertSame(1, $this->rows('privacy_log'));
    }

    public function testExportPrintsJsonAndArgvForm(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com', 'name' => 'Ñandú']);
        [$code, $out, $err] = $this->runCli(['export', 'a@x.com']);
        $this->assertSame(0, $code, $err);
        $data = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $data);
        $this->assertSame('Ñandú', $data[0]['name']);
        $this->assertStringNotContainsString('a@x.com', $err);
    }

    public function testErrorsExitNonZeroWithoutEmail(): void
    {
        [$code, , $err] = $this->runCli(['delete']);
        $this->assertSame(2, $code);
        [$code, , $err] = $this->runCli(['purge', 'a@x.com']);
        $this->assertSame(2, $code);
        $this->assertStringNotContainsString('a@x.com', $err);
        [$code, , $err] = $this->runCli(['delete', 'not-an-email']);
        $this->assertSame(2, $code);
        $this->assertStringNotContainsString('not-an-email', $err);
        $this->pdo->exec('DROP TABLE privacy_log');
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        [$code, $out, $err] = $this->runCli(['delete', 'a@x.com', '--yes']);
        $this->assertSame(1, $code);
        $this->assertStringNotContainsString('a@x.com', $out . $err);
        $this->assertSame(1, $this->rows('quotes'));
    }

    public function testDeleteIsDryRunByDefault(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        [$code, $out, $err] = $this->runCli(['delete', 'a@x.com']);
        $this->assertSame(3, $code, $err);
        $this->assertStringContainsString('dry-run quotes=2 consents=2', $out);
        $this->assertStringNotContainsStringIgnoringCase('a@x.com', $out . $err);
        $this->assertSame(2, $this->rows('quotes'));
        $this->assertSame(2, $this->rows('consents'));
        $this->assertSame(0, $this->rows('privacy_log'));
        [$code, $out] = $this->runCli(['delete', 'a@x.com', '--yes']);
        $this->assertSame(0, $code);
        $this->assertStringContainsString('deleted rows=4', $out);
        $this->assertSame(0, $this->rows('quotes'));
        [$code] = $this->runCli(['export', 'a@x.com', '--yes']);
        $this->assertSame(2, $code);
    }

    public function testStdinRejectsMoreThanOneLine(): void
    {
        QuoteFixtures::insert($this->pdo, ['email' => 'a@x.com']);
        foreach (["a@x.com\nb@x.com\n", "", "\n\n"] as $in) {
            [$code, $out, $err] = $this->runCli(['delete', '--stdin', '--yes'], $in);
            $this->assertSame(2, $code);
            $this->assertStringNotContainsString('x.com', $out . $err);
        }
        [$code] = $this->runCli(['delete', '--stdin', '--yes'], "\na@x.com\n\n");
        $this->assertSame(0, $code);
        $this->assertSame(0, $this->rows('quotes'));
    }
}
