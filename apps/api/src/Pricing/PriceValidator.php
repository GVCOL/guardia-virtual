<?php

declare(strict_types=1);

namespace Guardia\Api\Pricing;

use Guardia\Api\Mail\Money;

/** Valida lo que escriben los dueños en "Precios del día". Nunca lanza por entradas raras: devuelve errores. */
final class PriceValidator
{
    public const REF_SLOTS = 5;
    public const MIN_REFS = 3;
    private const MAX_COP = 100_000_000;
    private const MAX_SOURCE = 255;

    /**
     * @param array<string,int>|null $previousUnits precios unitarios de la foto anterior
     * @return array{errors: array<string,string>, warnings: list<string>, items: array<string, array{refs: list<array{priceCop:int, source:string}>, costCop:int, discountPct:int, referenceCop:int, unitCop:int, floorApplied:bool}>}
     */
    public static function validate(array $post, int $minMarginPct, ?array $previousUnits): array
    {
        $errors = [];
        $warnings = [];
        $items = [];
        $labels = PriceItems::labels();

        foreach (PriceItems::KEYS as $key) {
            $label = $labels[$key];
            $cost = self::parseCop(self::scalar($post, 'cost', $key));
            if ($cost === null) {
                $errors["cost.$key"] = "$label: escriba el costo del proveedor en pesos.";
            }
            $discRaw = trim(self::scalar($post, 'discount', $key));
            $disc = preg_match('/^\d{1,2}$/', $discRaw) === 1 ? (int) $discRaw : null;
            if ($disc === null || $disc > 50) {
                $errors["discount.$key"] = "$label: el descuento debe ser un número entero de 0 a 50.";
            }

            $refs = [];
            $slots = is_array($post['ref'] ?? null) && is_array($post['ref'][$key] ?? null) ? $post['ref'][$key] : [];
            for ($i = 0; $i < self::REF_SLOTS; $i++) {
                $slot = is_array($slots[$i] ?? null) ? $slots[$i] : [];
                $priceRaw = is_string($slot['price'] ?? null) ? trim($slot['price']) : '';
                $source = is_string($slot['source'] ?? null) ? trim($slot['source']) : '';
                if ($priceRaw === '' && $source === '') {
                    continue;
                }
                $price = self::parseCop($priceRaw);
                if ($price === null) {
                    $errors["ref.$key.$i.price"] = "$label, referencia " . ($i + 1) . ': escriba un precio válido en pesos (ejemplo 1.200.000).';
                }
                $srcError = self::sourceError($source);
                if ($srcError !== null) {
                    $errors["ref.$key.$i.source"] = "$label, referencia " . ($i + 1) . ": $srcError";
                }
                if ($price !== null && $srcError === null) {
                    $refs[] = ['priceCop' => $price, 'source' => $source];
                }
            }
            if (count($refs) < self::MIN_REFS && !self::hasRefError($errors, $key)) {
                $errors["ref.$key"] = "$label: se necesitan al menos " . self::MIN_REFS . ' precios de referencia.';
            }

            if ($cost === null || $disc === null || $disc > 50 || count($refs) < self::MIN_REFS || self::hasRefError($errors, $key)) {
                continue;
            }
            $prices = array_column($refs, 'priceCop');
            $calc = PriceCalculator::unitPrice($prices, $cost, $disc, $minMarginPct);
            $items[$key] = $calc + ['refs' => $refs, 'costCop' => $cost, 'discountPct' => $disc];

            $median = PriceCalculator::median($prices);
            foreach ($prices as $p) {
                if (abs($p - $median) * 100 > $median * 40) {
                    $warnings[] = "$label: una referencia (" . Money::cop($p) . ') se aleja más de 40 % de la mediana (' . Money::cop($median) . ').';
                    break;
                }
            }
            $prev = $previousUnits[$key] ?? null;
            if (is_int($prev) && $prev > 0 && abs($calc['unitCop'] - $prev) * 100 > $prev * 15) {
                $warnings[] = "$label: el precio cambia más de 15 % frente a la publicación anterior (" . Money::cop($prev) . ' a ' . Money::cop($calc['unitCop']) . ').';
            }
            if ($calc['floorApplied']) {
                $warnings[] = "$label: el promedio de mercado con descuento queda bajo el costo más margen; se aplicó el piso (" . Money::cop($calc['unitCop']) . ').';
            }
        }
        return ['errors' => $errors, 'warnings' => $warnings, 'items' => $items];
    }

    /** Acepta 1200000, 1.200.000 y "$ 1.200.000"; rechaza decimales, negativos, cero y texto. */
    public static function parseCop(string $raw): ?int
    {
        $s = trim(str_replace(['$', ' '], '', $raw));
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s) === 1) {
            $s = str_replace('.', '', $s);
        } elseif (preg_match('/^\d{1,9}$/', $s) !== 1) {
            return null;
        }
        $n = (int) $s;
        return $n > 0 && $n <= self::MAX_COP ? $n : null;
    }

    private static function sourceError(string $s): ?string
    {
        if (mb_strlen($s, 'UTF-8') > self::MAX_SOURCE) {
            return 'la fuente es muy larga (máximo ' . self::MAX_SOURCE . ' caracteres).';
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $s) === 1) {
            return 'la fuente tiene caracteres no permitidos.';
        }
        $looksLikeUrl = str_contains($s, '://') || stripos($s, 'javascript:') === 0 || stripos($s, 'data:') === 0;
        if ($looksLikeUrl && stripos($s, 'https://') !== 0) {
            return 'si la fuente es un enlace, debe empezar por https://';
        }
        return null;
    }

    private static function scalar(array $post, string $group, string $key): string
    {
        $g = $post[$group] ?? null;
        $v = is_array($g) ? ($g[$key] ?? null) : null;
        return is_string($v) ? $v : '';
    }

    private static function hasRefError(array $errors, string $key): bool
    {
        foreach (array_keys($errors) as $k) {
            if (str_starts_with((string) $k, "ref.$key.")) {
                return true;
            }
        }
        return false;
    }
}
