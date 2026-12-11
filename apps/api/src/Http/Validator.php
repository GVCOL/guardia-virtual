<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

use Closure;
use Guardia\Api\Pricing\PriceItems;
use InvalidArgumentException;

/** Explicit field-by-field validation of the quote request. Strict JSON types, no coercion. */
final class Validator
{
    /** Top-level keys accepted. 'estimate' is accepted but always ignored; 'website' is the honeypot. */
    public const ALLOWED_KEYS = [
        'kind', 'details', 'municipio', 'contact', 'consent', 'turnstileToken', 'website', 'estimate', 'snapshotId',
    ];
    private const CONTACT_KEYS = ['name', 'email', 'phone'];
    private const DETAIL_KEYS = ['property', 'zones', 'cameras', 'level'];

    /**
     * @param array $rules validated pricing rules
     * @param list<string> $municipios
     * @param array<string, string> $policyVersions
     * @param Closure(array, array): array $estimator same contract as CameraEstimator::estimate
     */
    public function __construct(
        private readonly array $rules,
        private readonly array $municipios,
        private readonly array $policyVersions,
        private readonly Closure $estimator,
    ) {
    }

    /**
     * @return array{errors: array<string, string>, data: array<string, mixed>}
     */
    public function validate(array $body): array
    {
        $errors = [];
        $data = [];

        $unknown = [];
        foreach (array_keys($body) as $k) {
            if (!in_array((string) $k, self::ALLOWED_KEYS, true)) {
                $unknown[] = substr((string) preg_replace('/[^A-Za-z0-9_]/', '?', (string) $k), 0, 40);
            }
        }
        if ($unknown !== []) {
            $errors['body'] = 'Campos no permitidos: ' . implode(', ', array_slice($unknown, 0, 5));
        }

        $kind = $body['kind'] ?? null;
        if ($kind === 'internet') {
            $errors['kind'] = 'Internet aun no esta disponible';
        } elseif ($kind !== 'cameras') {
            $errors['kind'] = 'Tipo de cotización no válido';
        }
        $data['kind'] = 'cameras';

        $this->details($body['details'] ?? null, $errors, $data);

        $municipio = $this->text($body['municipio'] ?? null);
        if ($municipio === null || !in_array($municipio, $this->municipios, true)) {
            $errors['municipio'] = 'Seleccione un municipio de Antioquia de la lista';
        }
        $data['municipio'] = $municipio;

        $contact = $body['contact'] ?? null;
        if (!is_array($contact) || ($contact !== [] && array_is_list($contact))
            || array_diff(array_map('strval', array_keys($contact)), self::CONTACT_KEYS) !== []) {
            $errors['contact'] = 'Los datos de contacto no son válidos';
            $contact = [];
        }

        $name = $this->text($contact['name'] ?? null);
        if ($name === null || preg_match('/^.{2,120}$/su', $name) !== 1 || preg_match('/[\p{Cc}\p{Cf}]/u', $name) === 1) {
            $errors['name'] = 'Escriba su nombre (entre 2 y 120 caracteres)';
        }
        $data['name'] = $name;

        $email = $contact['email'] ?? null;
        $email = is_string($email) ? trim($email) : null;
        if ($email === null || strlen($email) > 190 || preg_match('/[\r\n]/', $email) === 1
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Escriba un correo válido';
        }
        $data['email'] = $email;

        $phone = self::normalizePhone($contact['phone'] ?? null);
        if ($phone === null) {
            $errors['phone'] = 'Escriba un celular colombiano válido de 10 dígitos que empiece por 3';
        }
        $data['phone'] = $phone;

        $consent = $body['consent'] ?? null;
        $version = null;
        if (!is_array($consent) || array_is_list($consent) && $consent !== []
            || array_diff(array_map('strval', array_keys($consent)), ['accepted', 'policyVersion']) !== []
            || ($consent['accepted'] ?? null) !== true) {
            $errors['consent'] = 'Debe aceptar la política de tratamiento de datos';
        } else {
            $version = $consent['policyVersion'] ?? null;
            if (!is_string($version) || !array_key_exists($version, $this->policyVersions)) {
                $errors['policyVersion'] = 'La versión de la política no es válida, recargue la página';
                $version = null;
            }
        }
        $data['policyVersion'] = $version;

        $snap = $body['snapshotId'] ?? null;
        if ($snap !== null && (!is_int($snap) || $snap < 1)) {
            $errors['snapshotId'] = 'Los precios de la cotización no son válidos, recargue la página';
            $snap = null;
        }
        $data['snapshotId'] = $snap;

        $token = $body['turnstileToken'] ?? null;
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            $errors['turnstileToken'] = 'Complete la verificación de seguridad';
        }
        $data['turnstileToken'] = $token;

        return ['errors' => $errors, 'data' => $data];
    }

    /** Normalizes a Colombian mobile to 10 digits starting with 3, or null. */
    public static function normalizePhone(mixed $raw): ?string
    {
        if (!is_string($raw) || strlen($raw) > 32) {
            return null;
        }
        $s = str_replace([' ', '-'], '', trim($raw));
        return preg_match('/^(?:\+?57)?(3[0-9]{9})$/D', $s, $m) === 1 ? $m[1] : null;
    }

    private function text(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $t = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $v);
        return is_string($t) ? $t : null;
    }

    private function details(mixed $details, array &$errors, array &$data): void
    {
        $limits = $this->rules['limits'];
        $messages = [
            'unknown_property' => ['property', 'Seleccione un tipo de inmueble válido'],
            'unknown_level' => ['level', 'Seleccione un nivel de equipamiento válido'],
            'zones_empty' => ['zones', 'Seleccione al menos una zona'],
            'unknown_zone' => ['zones', 'Hay una zona que no es válida'],
            'cameras_out_of_range' => ['cameras', "La cantidad de cámaras debe ser un entero entre {$limits['minCameras']} y {$limits['maxCameras']}"],
        ];
        if (!is_array($details) || ($details !== [] && array_is_list($details))
            || array_diff(array_map('strval', array_keys($details)), self::DETAIL_KEYS) !== []) {
            $errors['details'] = 'Los detalles de la cotización no son válidos';
            return;
        }
        // Probe each field alone (others set to known-good values) so every bad field is reported,
        // while the checks themselves stay the ones in CameraEstimator.
        $good = [
            'property' => array_key_first($this->rules['propertyMultiplier']),
            'level' => array_key_first($this->rules['levels']),
            'zones' => [array_key_first($this->rules['suggestedCamerasByZone'])],
            'cameras' => $limits['minCameras'],
        ];
        $bad = false;
        foreach (self::DETAIL_KEYS as $field) {
            $probe = $good;
            $probe[$field] = $details[$field] ?? null;
            try {
                ($this->estimator)($probe, $this->rules, array_fill_keys(PriceItems::KEYS, 1));
            } catch (InvalidArgumentException $e) {
                [$key, $msg] = $messages[$e->getMessage()] ?? [$field, 'Valor no válido'];
                $errors[$key] = $msg;
                $bad = true;
            }
        }
        if (!$bad && count(array_unique($details['zones'])) !== count($details['zones'])) {
            $errors['zones'] = 'No repitas zonas';
            $bad = true;
        }
        if ($bad) {
            return;
        }
        $zones = array_keys(array_intersect_key($this->rules['suggestedCamerasByZone'], array_flip($details['zones'])));
        $data += [
            'property' => $details['property'],
            'zones' => $zones,
            'cameras' => $details['cameras'],
            'level' => $details['level'],
        ];
    }
}
