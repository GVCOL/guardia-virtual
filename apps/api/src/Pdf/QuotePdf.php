<?php

declare(strict_types=1);

namespace Guardia\Api\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use Guardia\Api\Mail\Money;
use Guardia\Api\Pricing\CameraEstimator;
use InvalidArgumentException;

/** Genera el PDF (tamaño carta) de una cotización a partir de la fila de `quotes`. */
final class QuotePdf
{
    private const PROPERTY = ['casa' => 'Casa', 'local' => 'Local', 'bodega' => 'Bodega', 'edificio' => 'Edificio'];
    private const LEVEL = ['basico' => 'Básico', 'estandar' => 'Estándar', 'premium' => 'Premium'];
    private const ZONE = [
        'entrada' => 'Entrada', 'patio' => 'Patio', 'parqueadero' => 'Parqueadero',
        'caja' => 'Caja', 'bodega' => 'Bodega', 'pasillo' => 'Pasillo',
    ];

    /** @param array<string, mixed> $rules reglas vigentes ya validadas (Rules::load) */
    public function __construct(
        private readonly array $rules,
        private readonly string $templateDir,
        private readonly CompanyContact $contact = new CompanyContact(),
        /** Solo pruebas: false incrusta la fuente completa (PDF pesado) para poder extraer el texto. */
        private readonly bool $subsetFonts = true,
        private ?string $logoPath = null,
        /** @var (\Closure(int): ?array{publishedAt: \DateTimeInterface, units: array<string,int>})|null foto de precios por id */
        private readonly ?\Closure $snapshotFor = null,
    ) {
        $this->logoPath ??= $templateDir . '/assets/logo.jpg';
    }

    /**
     * @param array<string, mixed> $quote fila de `quotes` (snake_case; created_at como DATETIME UTC o DateTimeInterface)
     * @param array<string, mixed> $estimate resultado del estimador; su desglose solo se usa si coincide con la fila
     */
    public function render(array $quote, array $estimate = []): string
    {
        $level = ob_get_level();
        ob_start();
        try {
            return $this->build($quote);
        } catch (PdfRenderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // El mensaje original puede contener datos personales: solo se conserva la clase.
            throw new PdfRenderException('pdf_render_failed', 0, new \RuntimeException(get_class($e)));
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    /** @param array<string, mixed> $quote */
    private function build(array $quote): string
    {
        foreach (['name', 'municipio', 'property', 'level', 'cameras', 'estimate_cop', 'created_at'] as $k) {
            if (!array_key_exists($k, $quote) || $quote[$k] === null || $quote[$k] === '') {
                throw new PdfRenderException('pdf_missing_field');
            }
        }
        if (!is_file($this->logoPath)) {
            throw new PdfRenderException('pdf_logo_missing');
        }
        $total = (int) $quote['estimate_cop'];
        $zones = $quote['zones'] ?? [];
        $zones = is_array($zones) ? $zones : array_filter(explode(',', (string) $zones), 'strlen');

        $rows = null;
        $priceDate = '';
        $snapshotId = $quote['snapshot_id'] ?? null;
        if (($quote['rules_version'] ?? null) === $this->rules['meta']['version'] && is_numeric($snapshotId) && $this->snapshotFor !== null) {
            $snap = ($this->snapshotFor)((int) $snapshotId);
            if ($snap !== null) {
                $rows = $this->breakdown($quote, $zones, $total, $snap['units']);
                $priceDate = $rows === null ? '' : \Guardia\Api\Pricing\LocalDate::format($snap['publishedAt']);
            }
        }
        $validityDays = (int) $this->rules['pricing']['quoteValidDays'];

        $created = $quote['created_at'] instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($quote['created_at'])
            : new \DateTimeImmutable((string) $quote['created_at'], new \DateTimeZone('UTC'));
        $v = [
            'logo' => $this->logoPath,
            'name' => (string) $quote['name'],
            'municipio' => (string) $quote['municipio'],
            'property' => self::label(self::PROPERTY, $quote['property']),
            'level' => self::label(self::LEVEL, $quote['level']),
            'zones' => implode(', ', array_map(static fn ($z): string => self::label(self::ZONE, $z), $zones)),
            'cameras' => (string) (int) $quote['cameras'],
            'rows' => $rows,
            'total' => Money::cop($total),
            'issued' => \Guardia\Api\Pricing\LocalDate::format($created),
            'validUntil' => \Guardia\Api\Pricing\LocalDate::format($created, $validityDays),
            'validityDays' => $validityDays,
            'priceDate' => $priceDate,
            'reference' => (string) ($quote['public_id'] ?? ''),
            'contact' => $this->contact,
        ];

        $dompdf = new Dompdf($this->dompdfOptions());
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->loadHtml($this->html($v), 'UTF-8');
        $dompdf->render();
        $out = $dompdf->output();
        if (!is_string($out) || !str_starts_with($out, '%PDF-')) {
            throw new PdfRenderException('pdf_invalid_output');
        }
        return $out;
    }

    public function dompdfOptions(): Options
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->setAllowedProtocols(['file://' => ['rules' => []]]);
        $options->set('chroot', realpath($this->templateDir) ?: $this->templateDir);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isFontSubsettingEnabled', $this->subsetFonts);
        return $options;
    }

    /** HTML de la plantilla (expuesto para pruebas del escapado). @param array<string, mixed> $v */
    public function html(array $v): string
    {
        $e = static fn (mixed $s): string => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__file, array $v, \Closure $e): void {
                require $__file;
            })($this->templateDir . '/quote-pdf.html.php', $v, $e);
            return (string) ob_get_contents();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    /** @return list<array{label: string, amount: string}>|null */
    private function breakdown(array $quote, array $zones, int $total, array $units): ?array
    {
        try {
            $calc = CameraEstimator::estimate([
                'property' => $quote['property'], 'zones' => array_values($zones),
                'cameras' => (int) $quote['cameras'], 'level' => $quote['level'],
            ], $this->rules, $units);
        } catch (InvalidArgumentException) {
            return null;
        }
        if ($calc['totalCop'] !== $total) {
            return null; // no mostrar un desglose que no suma el total guardado
        }
        $rows = [];
        foreach ($calc['breakdown'] as $r) {
            $rows[] = ['label' => $r['label'], 'amount' => Money::cop($r['amountCop'])];
        }
        return $rows;
    }

    /** @param array<string, string> $map */
    private static function label(array $map, mixed $key): string
    {
        if (!is_string($key) || !isset($map[$key])) {
            throw new InvalidArgumentException('pdf_unknown_label');
        }
        return $map[$key];
    }
}
