<?php

declare(strict_types=1);

namespace Guardia\Api\Http;

/** Field-by-field validation of a review submission. Strict JSON types, no coercion. */
final class ReviewValidator
{
    public const ALLOWED_KEYS = ['author', 'detail', 'category', 'rating', 'text', 'consent', 'turnstileToken', 'website'];
    public const CATEGORIES = ['hogar', 'negocios', 'constructoras'];
    public const MAX_TEXT = 400;

    /** @param array<string, string> $policyVersions version => sha256 */
    public function __construct(private readonly array $policyVersions)
    {
    }

    /** @return array{errors: array<string, string>, data: array<string, mixed>} */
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

        $author = self::trim($body['author'] ?? null);
        if ($author === null || preg_match('/^.{2,120}$/su', $author) !== 1 || preg_match('/[\p{Cc}\p{Cf}]/u', $author) === 1) {
            $errors['author'] = 'Escribe tu nombre (entre 2 y 120 caracteres)';
        }
        $data['author'] = $author;

        $detail = $body['detail'] ?? null;
        if ($detail === null || $detail === '') {
            $data['detail'] = null;
        } else {
            $detail = self::trim($detail);
            if ($detail === null || preg_match('/^.{1,120}$/su', $detail) !== 1 || preg_match('/[\p{Cc}\p{Cf}]/u', $detail) === 1) {
                $errors['detail'] = 'El municipio puede tener hasta 120 caracteres';
                $detail = null;
            }
            $data['detail'] = $detail;
        }

        $category = $body['category'] ?? null;
        if (!is_string($category) || !in_array($category, self::CATEGORIES, true)) {
            $errors['category'] = 'Selecciona qué instalamos';
            $category = null;
        }
        $data['category'] = $category;

        $rating = $body['rating'] ?? null;
        if (!is_int($rating) || $rating < 1 || $rating > 5) {
            $errors['rating'] = 'Selecciona una calificación de 1 a 5 estrellas';
            $rating = null;
        }
        $data['rating'] = $rating;

        $text = self::trim($body['text'] ?? null);
        if ($text === null || mb_strlen($text, 'UTF-8') < 10 || mb_strlen($text, 'UTF-8') > self::MAX_TEXT
            || preg_match('/[^\P{Cc}\n]/u', $text) === 1) {
            $errors['text'] = 'Cuéntanos tu experiencia (entre 10 y ' . self::MAX_TEXT . ' caracteres)';
        }
        $data['text'] = $text;

        $consent = $body['consent'] ?? null;
        $version = null;
        if (!is_array($consent) || array_is_list($consent) && $consent !== []
            || array_diff(array_map('strval', array_keys($consent)), ['accepted', 'policyVersion']) !== []
            || ($consent['accepted'] ?? null) !== true) {
            $errors['consent'] = 'Debes autorizar la publicación de tu reseña';
        } else {
            $version = $consent['policyVersion'] ?? null;
            if (!is_string($version) || !array_key_exists($version, $this->policyVersions)) {
                $errors['policyVersion'] = 'La versión de la política no es válida, recarga la página';
                $version = null;
            }
        }
        $data['policyVersion'] = $version;

        $token = $body['turnstileToken'] ?? null;
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            $errors['turnstileToken'] = 'Completa la verificación de seguridad';
        }
        $data['turnstileToken'] = $token;

        return ['errors' => $errors, 'data' => $data];
    }

    private static function trim(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $t = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $v);
        return is_string($t) ? $t : null;
    }
}
