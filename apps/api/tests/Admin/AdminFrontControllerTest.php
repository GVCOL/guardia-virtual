<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Admin;

use Guardia\Api\Admin\SecurityHeaders;
use PHPUnit\Framework\TestCase;

/** Runs public/admin/index.php under the PHP built-in server; config missing -> the 500 path. */
final class AdminFrontControllerTest extends TestCase
{
    public function testServerErrorSendsTheSameSecurityHeaders(): void
    {
        $port = random_int(20000, 40000);
        $env = ['GUARDIA_CONFIG' => '/nonexistent/config.php', 'PATH' => (string) getenv('PATH')];
        $proc = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/../../public/admin/index.php'],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            $env,
        );
        try {
            $body = false;
            $http_response_header = [];
            for ($i = 0; $i < 50 && $body === false; $i++) {
                usleep(100_000);
                $body = @file_get_contents("http://127.0.0.1:$port/", false, stream_context_create(['http' => ['ignore_errors' => true]]));
            }
            $this->assertNotFalse($body, 'server did not start');
            $this->assertStringContainsString(' 500 ', $http_response_header[0]);
            $headers = [];
            foreach (array_slice($http_response_header, 1) as $h) {
                [$k, $v] = array_map('trim', explode(':', $h, 2)) + [1 => ''];
                $headers[strtolower($k)] = $v;
            }
            foreach (SecurityHeaders::ALL as $name => $value) {
                $this->assertSame($value, $headers[strtolower($name)] ?? null, $name);
            }
            $this->assertArrayNotHasKey('x-powered-by', $headers);
            $this->assertSame('Error del servidor.', $body);
        } finally {
            proc_terminate($proc);
            proc_close($proc);
        }
    }
}
