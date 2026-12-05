<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Mail;

use Guardia\Api\Mail\Message;
use PHPUnit\Framework\TestCase;

final class MessageTest extends TestCase
{
    public function testStripsCrLfFromSubjectAndReplyToName(): void
    {
        $m = new Message(['a@example.com'], "Hola\r\nBcc: x@evil.com", '<p>x</p>', 'x', 'b@example.com', "Eve\r\nBcc: x@evil.com");
        $this->assertStringNotContainsString("\n", $m->subject);
        $this->assertStringNotContainsString("\r", $m->subject);
        $this->assertStringNotContainsString("\n", $m->replyToName);
        $this->assertStringNotContainsString("\r", $m->replyToName);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badAddresses')]
    public function testRejectsHostileAddresses(string $addr): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Message([$addr], 's', 'h', 't');
    }

    public function testRejectsHostileReplyTo(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Message(['a@example.com'], 's', 'h', 't', "b@example.com\r\nBcc: x@evil.com");
    }

    public static function badAddresses(): array
    {
        return [
            'crlf' => ["a@example.com\r\nBcc: x@evil.com"],
            'lf' => ["a@example.com\nBcc: x@evil.com"],
            'not email' => ['nope'],
            'empty' => [''],
        ];
    }

    public function testRequiresRecipients(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Message([], 's', 'h', 't');
    }
}
