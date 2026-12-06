<?php

declare(strict_types=1);

namespace Guardia\Api\Tests\Mail;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\MailQuoteNotifier;
use Guardia\Api\Mail\Message;
use Guardia\Api\Mail\QuoteMailBuilder;
use Guardia\Api\Pdf\QuotePdf;
use Guardia\Api\Pricing\CameraEstimator;
use Guardia\Api\Pricing\Rules;
use Guardia\Api\Tests\Support\FakeMailer;
use Guardia\Api\Tests\Support\Paths;
use PHPUnit\Framework\TestCase;

final class QuotePdfAttachmentTest extends TestCase
{
    /** @var list<string> */
    private array $logs = [];
    private array $rules;

    protected function setUp(): void
    {
        $this->rules = Rules::load(Paths::RULES);
    }

    private function quote(): array
    {
        return ['publicId' => 'ABCDEFGH2345', 'createdAt' => new DateTimeImmutable('2026-12-05 10:30:00', new DateTimeZone('UTC')),
            'name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '3001234567', 'municipio' => 'Medellín',
            'property' => 'casa', 'zones' => ['patio', 'entrada'], 'cameras' => 3, 'level' => 'estandar', 'snapshotId' => 7];
    }

    private function notify(FakeMailer $mailer, QuotePdf|\Closure|null $pdf): bool
    {
        $this->logs = [];
        $logger = new Logger(function (string $l): void {
            $this->logs[] = $l;
        });
        $builder = new QuoteMailBuilder('https://example.com', 'Guardia Virtual', null,
            ['owner@example.com'], 'owner@example.com', __DIR__ . '/../../templates');
        $q = $this->quote();
        $est = CameraEstimator::estimate(['property' => 'casa', 'zones' => $q['zones'], 'cameras' => 3, 'level' => 'estandar'], $this->rules, \Guardia\Api\Tests\Support\PriceFixtures::units());
        return (new MailQuoteNotifier($mailer, $builder, $logger, null, $pdf))->notify($q, $est);
    }

    private function real(): QuotePdf
    {
        return new QuotePdf($this->rules, __DIR__ . '/../../templates', snapshotFor: \Guardia\Api\Tests\Pdf\QuotePdfTest::snap());
    }

    private function split(FakeMailer $m): array
    {
        $this->assertCount(2, $m->sent);
        return [$m->sent[0], $m->sent[1]]; // owners first, client second
    }

    public function testClientGetsRealPdfAndOwnersDoNot(): void
    {
        $m = new FakeMailer();
        $this->assertTrue($this->notify($m, $this->real()));
        [$owners, $client] = $this->split($m);
        $this->assertSame(['owner@example.com'], $owners->to);
        $this->assertSame([], $owners->attachments);
        $this->assertCount(1, $client->attachments);
        $a = $client->attachments[0];
        $this->assertSame('cotizacion-guardia-virtual-ABCDEFGH2345.pdf', $a->name);
        $this->assertSame('application/pdf', $a->mime);
        $this->assertStringStartsWith('%PDF-', $a->bytes);
        $this->assertStringContainsString('Adjuntamos tu cotización en PDF', $client->html);
        $this->assertStringContainsString('Adjuntamos tu cotización en PDF', $client->text);
        $this->assertStringNotContainsString('Adjuntamos', $owners->html);
    }

    public function testRenderFailureSendsClientWithoutAttachmentAndLogsCleanly(): void
    {
        $pdf = new QuotePdf($this->rules, __DIR__ . '/../../templates', logoPath: '/nonexistent/logo.jpg', snapshotFor: \Guardia\Api\Tests\Pdf\QuotePdfTest::snap());
        $m = new FakeMailer();
        $this->assertTrue($this->notify($m, $pdf));
        [$owners, $client] = $this->split($m);
        $this->assertSame([], $client->attachments);
        $this->assertSame([], $owners->attachments);
        $this->assertStringContainsString('Total estimado', $client->html);
        $this->assertStringNotContainsString('Adjuntamos', $client->html);
        $this->assertStringNotContainsString('Adjuntamos', $client->text);
        $this->assertSame(['guardia: pdf_render_failed id=ABCDEFGH2345'], $this->logs);
        $dump = implode("\n", $this->logs);
        foreach (['ana@example.com', 'owner@example.com', '3001234567', 'Ana', 'Pérez'] as $pii) {
            $this->assertStringNotContainsString($pii, $dump);
        }
    }

    public static function nonPdfFailures(): array
    {
        return [
            'TypeError' => [static fn (): \Throwable => new \TypeError('ana@example.com 3001234567')],
            'RuntimeException' => [static fn (): \Throwable => new \RuntimeException('Ana Pérez')],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nonPdfFailures')]
    public function testAnyThrowableFromRendererIsContained(\Closure $make): void
    {
        $m = new FakeMailer();
        $this->assertTrue($this->notify($m, static function (array $q, array $e) use ($make): string {
            throw $make();
        }));
        [$owners, $client] = $this->split($m);
        $this->assertSame([], $client->attachments);
        $this->assertSame([], $owners->attachments);
        $this->assertSame(['guardia: pdf_render_failed id=ABCDEFGH2345'], $this->logs);
        $dump = implode("\n", $this->logs);
        foreach (['ana@example.com', 'owner@example.com', '3001234567', 'Ana', 'Pérez'] as $pii) {
            $this->assertStringNotContainsString($pii, $dump);
        }
    }

    public function testNoPdfConfiguredKeepsPreviousBehavior(): void
    {
        $m = new FakeMailer();
        $this->assertTrue($this->notify($m, null));
        $this->assertSame([], $m->sent[1]->attachments);
        $this->assertSame([], $this->logs);
    }
}
