<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

/** Headers sent on EVERY owners-view response, including redirects, CSV and the 500 page. */
final class SecurityHeaders
{
    public const ALL = [
        'X-Robots-Tag' => 'noindex, nofollow',
        'Cache-Control' => 'no-store',
        'Referrer-Policy' => 'no-referrer',
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
    ];

    /** Error page used by the front controller when bootstrap fails. */
    public static function serverError(): Response
    {
        return new Response(500, self::ALL + ['Content-Type' => 'text/plain; charset=utf-8'], 'Error del servidor.');
    }

    public static function emit(Response $r): void
    {
        header_remove('X-Powered-By');
        http_response_code($r->status);
        foreach ($r->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $r->body;
    }
}
