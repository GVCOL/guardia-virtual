<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Mail;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Mail\QuoteMailBuilder;
use PHPUnit\Framework\TestCase;

final class QuoteMailBuilderTest extends TestCase
{
    private function builder(?string $privacy = 'privacidad@example.com'): QuoteMailBuilder
    {
        return new QuoteMailBuilder(
            'https://example.com',
            'Guardia Virtual SAS',
            $privacy,
            ['owner1@example.com', 'owner2@example.com'],
            'owner1@example.com',
            __DIR__ . '/../../templates',
        );
    }

    private function quote(array $over = []): array
    {
        return array_replace([
            'publicId' => 'ABCDEFGH2345',
            'createdAt' => new DateTimeImmutable('2026-12-05 10:30:00', new DateTimeZone('UTC')),
            'name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '3001234567',
            'municipio' => 'Medellín', 'property' => 'casa', 'zones' => ['entrada', 'patio'],
            'cameras' => 3, 'level' => 'estandar',
        ], $over);
    }

    private function estimate(): array
    {
        return ['totalCop' => 1_850_000, 'rulesVersion' => 'v1', 'breakdown' => [
            ['label' => 'Cámaras y equipos', 'amountCop' => 800_000],
            ['label' => 'Instalación (incluida)', 'amountCop' => 570_000],
            ['label' => 'Grabador', 'amountCop' => 480_000],
        ]];
    }

    public function testClientMailContent(): void
    {
        $m = $this->builder()->forClient($this->quote(), $this->estimate());
        $this->assertSame(['ana@example.com'], $m->to);
        $this->assertSame('Tu cotización de cámaras de seguridad - Guardia Virtual SAS', $m->subject);
        $this->assertSame('owner1@example.com', $m->replyTo);
        foreach ([$m->html, $m->text] as $body) {
            foreach (['Ana', '$1.850.000', 'Cámaras y equipos', '$800.000', 'Instalación (incluida)', 'Grabador',
                'La instalación está incluida', 'Este valor es un estimado', 'Medellín', 'Guardia Virtual SAS',
                'privacidad@example.com', 'https://example.com'] as $needle) {
                $this->assertStringContainsString($needle, $body, $needle);
            }
            $this->assertDoesNotMatchRegularExpression('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}]/u', $body);
        }
        $this->assertStringNotContainsString('http://', $m->html);
        $this->assertStringNotContainsString('<img', $m->html);
        $this->assertStringNotContainsString('wa.me', $m->html);
    }

    public function testPrivacyContactOmittedWhenUnset(): void
    {
        $m = $this->builder(null)->forClient($this->quote(), $this->estimate());
        $this->assertStringNotContainsString('privacidad@', $m->html . $m->text);
    }

    public function testOwnerMailContent(): void
    {
        $m = $this->builder()->forOwners($this->quote(), $this->estimate());
        $this->assertSame(['owner1@example.com', 'owner2@example.com'], $m->to);
        $this->assertSame('Nueva cotización: Ana Pérez (Medellín)', $m->subject);
        $this->assertSame('ana@example.com', $m->replyTo);
        $this->assertSame('Ana Pérez', $m->replyToName);
        foreach ([$m->html, $m->text] as $body) {
            foreach (['Ana Pérez', 'ana@example.com', '+57 300 123 4567', 'Medellín', 'Casa', 'Entrada, Patio',
                '$1.850.000', 'ABCDEFGH2345', '2026-12-05', 'Estándar'] as $needle) {
                $this->assertStringContainsString($needle, $body, $needle);
            }
        }
        $this->assertMatchesRegularExpression(
            '#https://wa\.me/573001234567\?text=Hola%20Ana%2C[A-Za-z0-9%._~-]+#',
            $m->text
        );
        $url = trim((string) preg_replace('/^.*(https:\/\/wa\.me\/\S+).*$/s', '$1', $m->text));
        $this->assertSame('/573001234567', parse_url($url, PHP_URL_PATH));
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $this->assertStringStartsWith('Hola Ana,', $q['text']);
        $this->assertStringNotContainsString('Pérez', $q['text']);
        $this->assertStringNotContainsString('3001234567', $q['text']);
    }

    public function testHtmlEscapesHostileInput(): void
    {
        $q = $this->quote(['name' => '<script>alert(1)</script> "x"', 'municipio' => '<b>M</b>']);
        foreach ([$this->builder()->forClient($q, $this->estimate()), $this->builder()->forOwners($q, $this->estimate())] as $m) {
            $this->assertStringNotContainsString('<script>', $m->html);
            $this->assertStringNotContainsString('<b>M</b>', $m->html);
            $this->assertStringContainsString('&lt;b&gt;M&lt;/b&gt;', $m->html);
        }
        // The client mail greets with a letters-only first name; the owners mail shows the full escaped name.
        $owners = $this->builder()->forOwners($q, $this->estimate());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &quot;x&quot;', $owners->html);
    }

    public function testTemplatesOnlyOutputThroughEscapeHelpers(): void
    {
        $files = glob(__DIR__ . '/../../templates/*.php');
        $this->assertCount(5, $files);
        foreach ($files as $f) {
            $src = (string) file_get_contents($f);
            $this->assertDoesNotMatchRegularExpression('/\becho\b|\bprint\b/', $src, $f);
            preg_match_all('/<\?=\s*(.*?)\s*\?>/s', $src, $m);
            $this->assertNotEmpty($m[1], $f);
            foreach ($m[1] as $expr) {
                $this->assertMatchesRegularExpression('/^\$[et]\(.*\)$/s', $expr, $f . ': ' . $expr);
            }
        }
    }

    public function testSubjectSanitizesHostileName(): void
    {
        $m = $this->builder()->forOwners($this->quote(['name' => "Eve\r\nBcc: x@evil.com"]), $this->estimate());
        $this->assertDoesNotMatchRegularExpression('/[\r\n]/', $m->subject);
        $this->assertDoesNotMatchRegularExpression('/[\r\n]/', $m->replyToName);
    }

    public function testUnknownLabelsThrow(): void
    {
        foreach (['property' => 'castillo', 'level' => 'dios', 'zones' => ['azotea']] as $k => $v) {
            try {
                $this->builder()->forOwners($this->quote([$k => $v]), $this->estimate());
                $this->fail("expected exception for $k");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testPhoneIsNormalizedOnceForDisplayAndWhatsapp(): void
    {
        $m = $this->builder()->forOwners($this->quote(['phone' => '300 123-4567']), $this->estimate());
        $this->assertStringContainsString('+57 300 123 4567', $m->text);
        $this->assertStringContainsString('https://wa.me/573001234567?', $m->text);
    }

    public function testHostileClientEmailIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->forClient($this->quote(['email' => "a@example.com\r\nBcc: x@evil.com"]), $this->estimate());
    }

    public function testClientMailStatesPriceDateAndValidity(): void
    {
        $m = $this->builder()->forClient($this->quote(['priceDate' => '05/12/2026', 'validUntil' => '08/12/2026']), $this->estimate());
        foreach ([$m->html, $m->text] as $body) {
            $this->assertStringContainsString('Precios del 05/12/2026', $body);
            $this->assertStringContainsString('Válida hasta 08/12/2026', $body);
        }
        $plain = $this->builder()->forClient($this->quote(), $this->estimate());
        $this->assertStringNotContainsString('Válida hasta', $plain->text);
    }
}
