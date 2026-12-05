<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use Closure;
use DateTimeImmutable;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\Money;

/**
 * Owners view router (front controller logic). Routes by ?a=: list (default), detail, export,
 * login, logout. Everything except the login form requires a live session. Every POST carries
 * the session's CSRF token (synchronizer token; the login form uses the token of the
 * pre-login session, which is rotated together with the id on success).
 */
final class AdminApp
{
    public const IDLE_SECONDS = 1800;     // 30 minutes
    public const ABSOLUTE_SECONDS = 28800; // 8 hours

    public const SECURITY_HEADERS = [
        'X-Robots-Tag' => 'noindex, nofollow',
        'Cache-Control' => 'no-store',
        'Referrer-Policy' => 'no-referrer',
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
    ];

    /** @param Closure(): DateTimeImmutable $clock */
    public function __construct(
        private readonly Auth $auth,
        private readonly QuoteListQuery $query,
        private readonly View $view,
        private readonly SessionStore $session,
        private readonly Closure $clock,
        private readonly Logger $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $get
     * @param array<string, mixed> $post
     */
    public function handle(string $method, array $get, array $post, string $ip): Response
    {
        $now = ($this->clock)()->getTimestamp();
        if (!is_string($this->session->get('csrf'))) {
            $this->session->set('csrf', bin2hex(random_bytes(32)));
        }
        $action = self::str($get, 'a') ?: 'list';
        $authed = $this->checkSession($now);

        if ($action === 'login') {
            if ($method === 'GET') {
                return $authed ? $this->redirect('./') : $this->loginPage(200, '');
            }
            if ($method !== 'POST') {
                return $this->methodNotAllowed('GET, POST');
            }
            if (!$this->csrfOk($post)) {
                return $this->loginPage(403, 'La sesión del formulario expiró. Intente de nuevo.');
            }
            $result = $this->auth->login(self::str($post, 'email'), self::str($post, 'password'), $ip);
            if ($result === Auth::BLOCKED) {
                return $this->loginPage(429, 'Demasiados intentos. Espere 15 minutos e intente de nuevo.', ['Retry-After' => (string) (Auth::WINDOW_MINUTES * 60)]);
            }
            if ($result !== Auth::OK) {
                return $this->loginPage(401, 'Correo o contraseña incorrectos.');
            }
            $this->session->regenerate();
            $this->session->set('admin_id', $this->auth->lastAdminId());
            $this->session->set('created', $now);
            $this->session->set('last', $now);
            $this->session->set('csrf', bin2hex(random_bytes(32)));
            return $this->redirect('./');
        }

        if ($action === 'logout') {
            if ($method !== 'POST') {
                return $this->methodNotAllowed('POST');
            }
            if (!$this->csrfOk($post)) {
                return $this->html(403, $this->view->render('error', ['message' => 'Solicitud no válida.']));
            }
            $this->session->reset();
            return $this->redirect('./?a=login');
        }

        if (!$authed) {
            // No data bytes: empty body, redirect only.
            return $this->redirect('./?a=login');
        }
        if ($method !== 'GET') {
            return $this->methodNotAllowed('GET');
        }
        $csrf = (string) $this->session->get('csrf');
        $search = mb_substr(self::str($get, 'q'), 0, QuoteListQuery::MAX_SEARCH_CHARS, 'UTF-8');

        if ($action === 'list') {
            $page = max(1, min(1_000_000, (int) self::str($get, 'p')));
            $result = $this->query->page($page, $search);
            $pages = max(1, (int) ceil($result['total'] / QuoteListQuery::PER_PAGE));
            $rows = array_map(static fn (array $r): array => $r + ['total' => Money::cop((int) $r['estimate_cop'])], $result['rows']);
            return $this->html(200, $this->view->render('list', [
                'rows' => $rows, 'total' => $result['total'], 'page' => $page, 'pages' => $pages,
                'search' => $search, 'csrf' => $csrf,
                'prev' => $page > 1 ? './?' . http_build_query(['p' => $page - 1, 'q' => $search]) : '',
                'next' => $page < $pages ? './?' . http_build_query(['p' => $page + 1, 'q' => $search]) : '',
                'export' => './?' . http_build_query(['a' => 'export', 'q' => $search]),
            ]));
        }
        if ($action === 'detail') {
            $row = $this->query->find(self::str($get, 'id'));
            if ($row === null) {
                return $this->html(404, $this->view->render('error', ['message' => 'Cotización no encontrada.']));
            }
            $row['total'] = Money::cop((int) $row['estimate_cop']);
            return $this->html(200, $this->view->render('detail', ['q' => $row, 'csrf' => $csrf]));
        }
        if ($action === 'export') {
            $csv = CsvExporter::toCsv($this->query->forExport($search));
            $this->logger->event('admin.export_csv');
            return new Response(200, self::SECURITY_HEADERS + [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="cotizaciones.csv"',
            ], $csv);
        }
        return $this->html(404, $this->view->render('error', ['message' => 'Página no encontrada.']));
    }

    private function checkSession(int $now): bool
    {
        $id = $this->session->get('admin_id');
        if (!is_int($id)) {
            return false;
        }
        $created = $this->session->get('created');
        $last = $this->session->get('last');
        if (!is_int($created) || !is_int($last) || $now - $last > self::IDLE_SECONDS
            || $now - $created > self::ABSOLUTE_SECONDS || $now < $created || !$this->auth->adminExists($id)) {
            $this->session->reset();
            $this->session->set('csrf', bin2hex(random_bytes(32)));
            return false;
        }
        $this->session->set('last', $now);
        return true;
    }

    /** @param array<string, mixed> $post */
    private function csrfOk(array $post): bool
    {
        $token = $this->session->get('csrf');
        $sent = self::str($post, 'csrf');
        return is_string($token) && $token !== '' && $sent !== '' && hash_equals($token, $sent);
    }

    /** @param array<string, string> $extra */
    private function loginPage(int $status, string $error, array $extra = []): Response
    {
        $html = $this->view->render('login', ['csrf' => (string) $this->session->get('csrf'), 'error' => $error]);
        return new Response($status, self::SECURITY_HEADERS + $extra + ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function html(int $status, string $body): Response
    {
        return new Response($status, self::SECURITY_HEADERS + ['Content-Type' => 'text/html; charset=utf-8'], $body);
    }

    private function redirect(string $location): Response
    {
        return new Response(303, self::SECURITY_HEADERS + ['Location' => $location], '');
    }

    private function methodNotAllowed(string $allow): Response
    {
        return new Response(405, self::SECURITY_HEADERS + ['Allow' => $allow, 'Content-Type' => 'text/plain; charset=utf-8'], '');
    }

    /** @param array<string, mixed> $a */
    private static function str(array $a, string $k): string
    {
        $v = $a[$k] ?? '';
        return is_string($v) ? $v : '';
    }
}
