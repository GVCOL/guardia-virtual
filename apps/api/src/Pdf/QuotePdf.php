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
    /** Días de vigencia del estimado, contados desde created_at. */
    public const VALIDITY_DAYS = 15;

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
    ) {
    }

    /**
     * @param array<string, mixed> $quote fila de `quotes` (snake_case; created_at como DATETIME UTC o DateTimeInterface)
     * @param array<string, mixed> $estimate resultado del estimador; su desglose solo se usa si coincide con la fila
     */
    public function render(array $quote, array $estimate = []): string
    {
        $total = (int) $quote['estimate_cop'];
        $zones = $quote['zones'] ?? [];
        $zones = is_array($zones) ? $zones : array_filter(explode(',', (string) $zones), 'strlen');

        $rows = null;
        if (($quote['rules_version'] ?? null) === $this->rules['meta']['version']) {
            $rows = $this->breakdown($quote, $zones, $estimate, $total);
        }

        $created = $quote['created_at'] instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($quote['created_at'])
            : new \DateTimeImmutable((string) $quote['created_at'], new \DateTimeZone('UTC'));
        $v = [
            'logo' => $this->templateDir . '/assets/logo.jpg',
            'name' => (string) $quote['name'],
            'municipio' => (string) $quote['municipio'],
            'property' => self::label(self::PROPERTY, $quote['property']),
            'level' => self::label(self::LEVEL, $quote['level']),
            'zones' => implode(', ', array_map(static fn ($z): string => self::label(self::ZONE, $z), $zones)),
            'cameras' => (string) (int) $quote['cameras'],
            'rows' => $rows,
            'total' => Money::cop($total),
            'issued' => $created->format('d/m/Y'),
            'validUntil' => $created->modify('+' . self::VALIDITY_DAYS . ' days')->format('d/m/Y'),
            'validityDays' => self::VALIDITY_DAYS,
            'reference' => (string) ($quote['public_id'] ?? ''),
            'contact' => $this->contact,
        ];

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', realpath($this->templateDir) ?: $this->templateDir);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isFontSubsettingEnabled', $this->subsetFonts);
        $dompdf = new Dompdf($options);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->loadHtml($this->html($v), 'UTF-8');
        $dompdf->render();
        return (string) $dompdf->output();
    }

    /** HTML de la plantilla (expuesto para pruebas del escapado). @param array<string, mixed> $v */
    public function html(array $v): string
    {
        $e = static fn (mixed $s): string => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return (static function (string $__file, array $v, \Closure $e): string {
            ob_start();
            require $__file;
            return (string) ob_get_clean();
        })($this->templateDir . '/quote-pdf.html.php', $v, $e);
    }

    /** @return list<array{label: string, amount: string}>|null */
    private function breakdown(array $quote, array $zones, array $estimate, int $total): ?array
    {
        try {
            $calc = CameraEstimator::estimate([
                'property' => $quote['property'], 'zones' => array_values($zones),
                'cameras' => (int) $quote['cameras'], 'level' => $quote['level'],
            ], $this->rules);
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
