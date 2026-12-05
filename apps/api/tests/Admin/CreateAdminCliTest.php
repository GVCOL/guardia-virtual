<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use Guardia\Api\Tests\Support\DbTestCase;

final class CreateAdminCliTest extends DbTestCase
{
    private string $config;

    protected function setUp(): void
    {
        parent::setUp();
        $dsn = preg_replace('/;?dbname=[^;]*/', '', (string) getenv('TEST_DB_DSN')) . ';dbname=' . $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $this->config = tempnam(sys_get_temp_dir(), 'gvcfg');
        file_put_contents($this->config, '<?php return ' . var_export(['db' => [
            'dsn' => $dsn, 'user' => (string) getenv('TEST_DB_USER'), 'pass' => (string) getenv('TEST_DB_PASS'),
        ]], true) . ';');
    }

    protected function tearDown(): void
    {
        @unlink($this->config);
        parent::tearDown();
    }

    /** @return array{0: int, 1: string, 2: string} */
    private function runCli(array $args, string $stdin): array
    {
        $cmd = array_merge([PHP_BINARY, __DIR__ . '/../../bin/create-admin.php'], $args);
        $env = ['GUARDIA_CONFIG' => $this->config, 'PATH' => (string) getenv('PATH')];
        $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        fwrite($pipes[0], $stdin);
        fclose($pipes[0]);
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        return [proc_close($p), $out, $err];
    }

    public function testCreatesAdminFromStdinWithoutPrintingThePassword(): void
    {
        [$code, $out, $err] = $this->runCli(['New@Example.com', '--stdin'], "a very long secret pw\n");
        $this->assertSame(0, $code, $err);
        $this->assertStringNotContainsString('a very long secret pw', $out . $err);
        $hash = (string) $this->pdo->query("SELECT password_hash FROM admins WHERE email = 'new@example.com'")->fetchColumn();
        $this->assertTrue(password_verify('a very long secret pw', $hash));
    }

    public function testRefusesNonTtyWithoutStdinFlag(): void
    {
        [$code, , $err] = $this->runCli(['x@example.com'], "a very long secret pw\n");
        $this->assertNotSame(0, $code);
        $this->assertStringContainsString('stdin_not_a_tty', $err);
        $this->assertSame(0, $this->rows('admins'));
    }

    public function testRefusesShortPasswordAndDuplicates(): void
    {
        [$code, $out, $err] = $this->runCli(['x@example.com', '--stdin'], "short1\n");
        $this->assertNotSame(0, $code);
        $this->assertStringContainsString('password_too_short', $err);
        $this->assertStringNotContainsString('short1', $out . $err);
        $this->assertSame(0, $this->runCli(['x@example.com', '--stdin'], "a very long secret pw\n")[0]);
        [$code, , $err] = $this->runCli(['X@EXAMPLE.com', '--stdin'], "another long secret\n");
        $this->assertNotSame(0, $code);
        $this->assertStringContainsString('duplicate_email', $err);
        $this->assertSame(1, $this->rows('admins'));
    }

    public function testUsageErrors(): void
    {
        $this->assertSame(2, $this->runCli([], '')[0]);
        $this->assertSame(2, $this->runCli(['a@example.com', 'b@example.com', '--stdin'], '')[0]);
    }
}
