<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use DateTimeImmutable;

final class QuoteMailBuilder
{
    private const PROPERTY = ['casa' => 'Casa', 'local' => 'Local', 'bodega' => 'Bodega', 'edificio' => 'Edificio'];
    private const LEVEL = ['basico' => 'Básico', 'estandar' => 'Estándar', 'premium' => 'Premium'];
    private const ZONE = [
        'entrada' => 'Entrada', 'patio' => 'Patio', 'parqueadero' => 'Parqueadero',
        'caja' => 'Caja', 'bodega' => 'Bodega', 'pasillo' => 'Pasillo',
    ];

    /** @param list<string> $ownersEmails */
    public function __construct(
        private readonly string $siteOrigin,
        private readonly string $companyName,
        private readonly ?string $privacyEmail,
        private readonly array $ownersEmails,
        private readonly string $clientReplyTo,
        private readonly string $templateDir,
    ) {
    }

    /** @param array<string, mixed> $q @param array<string, mixed> $estimate @param string|null $pdf bytes to attach, client only */
    public function forClient(array $q, array $estimate, ?string $pdf = null): Message
    {
        $v = $this->vars($q, $estimate) + [
            'site' => $this->siteOrigin,
            'company' => Message::headerText($this->companyName),
            'privacyEmail' => $this->privacyEmail,
            'hasPdf' => $pdf !== null,
        ];
        return new Message(
            [(string) $q['email']],
            'Su cotización de cámaras de seguridad - ' . Message::headerText($this->companyName),
            $this->render('quote-client.html.php', $v),
            $this->render('quote-client.txt.php', $v),
            $this->clientReplyTo,
            Message::headerText($this->companyName),
            $pdf === null ? [] : [new Attachment('cotizacion-guardia-virtual-' . (string) $q['publicId'] . '.pdf', 'application/pdf', $pdf)],
        );
    }

    /** @param array<string, mixed> $q @param array<string, mixed> $estimate */
    public function forOwners(array $q, array $estimate): Message
    {
        $name = self::cleanName((string) $q['name']);
        $first = self::firstName($name);
        $phone = (string) preg_replace('/\D/', '', (string) $q['phone']);
        $text = 'Hola' . ($first !== '' ? ' ' . $first : '') . ', le escribimos de ' . Message::headerText($this->companyName)
            . ' sobre su cotización de cámaras de seguridad.';
        $v = $this->vars($q, $estimate) + [
            'email' => (string) $q['email'],
            'phone' => '+57 ' . substr($phone, 0, 3) . ' ' . substr($phone, 3, 3) . ' ' . substr($phone, 6),
            'publicId' => (string) $q['publicId'],
            'created' => $q['createdAt'] instanceof DateTimeImmutable ? $q['createdAt']->format('Y-m-d H:i') . ' UTC' : '',
            'wa' => 'https://wa.me/57' . $phone . '?text=' . rawurlencode($text),
        ];
        return new Message(
            $this->ownersEmails,
            'Nueva cotización: ' . mb_substr($name, 0, 60) . ' (' . Message::headerText((string) $q['municipio']) . ')',
            $this->render('quote-owner.html.php', $v),
            $this->render('quote-owner.txt.php', $v),
            (string) $q['email'],
            $name,
        );
    }

    /** @return array<string, mixed> */
    private function vars(array $q, array $estimate): array
    {
        $rows = [];
        foreach ($estimate['breakdown'] as $row) {
            $rows[] = ['label' => (string) $row['label'], 'amount' => Money::cop((int) $row['amountCop'])];
        }
        $name = self::cleanName((string) $q['name']);
        return [
            'name' => $name,
            'firstName' => self::firstName($name),
            'municipio' => (string) $q['municipio'],
            'property' => self::label(self::PROPERTY, $q['property']),
            'level' => self::label(self::LEVEL, $q['level']),
            'zones' => implode(', ', array_map(
                static fn ($z): string => self::label(self::ZONE, $z),
                (array) $q['zones']
            )),
            'cameras' => (string) (int) $q['cameras'],
            'rows' => $rows,
            'total' => Money::cop((int) $estimate['totalCop']),
            'priceDate' => is_string($q['priceDate'] ?? null) ? $q['priceDate'] : '',
            'validUntil' => is_string($q['validUntil'] ?? null) ? $q['validUntil'] : '',
        ];
    }

    /** @param array<string, string> $map */
    private static function label(array $map, mixed $key): string
    {
        if (!is_string($key) || !isset($map[$key])) {
            throw new \InvalidArgumentException('mail_unknown_label');
        }
        return $map[$key];
    }

    private static function cleanName(string $n): string
    {
        return Message::headerText($n);
    }

    private static function firstName(string $name): string
    {
        return mb_substr(trim((string) preg_replace('/[^\p{L}\p{M}\' -]/u', '', strtok($name, ' ') ?: '')), 0, 40);
    }

    /** @param array<string, mixed> $v */
    private function render(string $file, array $v): string
    {
        $e = static fn (mixed $s): string => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // Plain text: no markup, but control characters cannot forge lines.
        $t = static fn (mixed $s): string => trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $s));
        return (static function (string $__file, array $v, \Closure $e, \Closure $t): string {
            ob_start();
            require $__file;
            return (string) ob_get_clean();
        })($this->templateDir . '/' . $file, $v, $e, $t);
    }
}
