<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Http;

use Guardia\Api\Http\CurlTurnstile;
use Guardia\Api\Http\DevTurnstile;
use Guardia\Api\Log\Logger;
use PHPUnit\Framework\TestCase;

final class TurnstileAndLoggerTest extends TestCase
{
    public function testCurlTurnstileFailsClosedWhenUnreachable(): void
    {
        $t = new CurlTurnstile('secret', 'http://127.0.0.1:1/siteverify', 2);
        $this->assertFalse($t->verify('token', '203.0.113.9'));
    }

    public function testCurlTurnstileFailsClosedOnBadJsonAndNon200(): void
    {
        $dir = sys_get_temp_dir() . '/ts' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents("$dir/ok.php", '<?php echo "not json";');
        file_put_contents("$dir/ok200.php", '<?php header("Content-Type: application/json"); echo json_encode(["success" => ($_POST["response"] ?? "") === "good"]);');
        $port = 18000 + random_int(0, 999);
        $proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $dir], [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes);
        try {
            usleep(500000);
            $this->assertFalse((new CurlTurnstile('s', "http://127.0.0.1:$port/ok.php", 2))->verify('good', '1.1.1.1'));
            $this->assertFalse((new CurlTurnstile('s', "http://127.0.0.1:$port/missing.php", 2))->verify('good', '1.1.1.1'));
            $this->assertTrue((new CurlTurnstile('s', "http://127.0.0.1:$port/ok200.php", 2))->verify('good', '1.1.1.1'));
            $this->assertFalse((new CurlTurnstile('s', "http://127.0.0.1:$port/ok200.php", 2))->verify('bad', '1.1.1.1'));
            $this->assertFalse((new CurlTurnstile('s', "http://127.0.0.1:$port/ok200.php", 2))->verify('', '1.1.1.1'));
        } finally {
            proc_terminate($proc);
            array_map('unlink', glob("$dir/*"));
            rmdir($dir);
        }
    }

    public function testDevTurnstileAcceptsOnlyFixedToken(): void
    {
        $t = new DevTurnstile();
        $this->assertTrue($t->verify('dev-ok', '1.1.1.1'));
        $this->assertFalse($t->verify('other', '1.1.1.1'));
    }

    public function testLoggerOnlyAcceptsCodesAndIds(): void
    {
        $lines = [];
        $l = new Logger(function (string $s) use (&$lines): void {
            $lines[] = $s;
        });
        $l->event('quote_store_failed', 'AbC123');
        $l->event('ana@example.com');
        $l->event('ok', "x\nforged");
        $this->assertSame(['guardia: quote_store_failed id=AbC123', 'guardia: invalid_code', 'guardia: ok'], $lines);
    }
}
