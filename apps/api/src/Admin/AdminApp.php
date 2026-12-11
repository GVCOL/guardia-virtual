<?php

declare(strict_types=1);

namespace Guardia\Api\Admin;

use Closure;
use DateTimeImmutable;
use Guardia\Api\Log\Logger;
use Guardia\Api\Mail\Money;
use Guardia\Api\Pricing\PriceItems;
use Guardia\Api\Pricing\PriceRepository;
use Guardia\Api\Pricing\PriceValidator;
use Guardia\Api\Repo\ReviewRepository;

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

    public const SECURITY_HEADERS = SecurityHeaders::ALL;

    /** @param Closure(): DateTimeImmutable $clock */
    public function __construct(
        private readonly Auth $auth,
        private readonly QuoteListQuery $query,
        private readonly View $view,
        private readonly SessionStore $session,
        private readonly Closure $clock,
        private readonly Logger $logger,
        private readonly PriceRepository $prices,
        private readonly int $minMarginPct,
        private readonly ?ReviewRepository $reviews = null,
        private readonly ?QuoteFollowUp $followUp = null,
        private readonly ?StatsQuery $stats = null,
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
        if (in_array($action, ['prices', 'prices_publish', 'prices_history', 'price_detail'], true)) {
            return $this->pricesRoute($action, $method, $get, $post, $now);
        }
        if (in_array($action, ['reviews', 'review_set'], true) && $this->reviews !== null) {
            return $this->reviewsRoute($action, $method, $post);
        }
        if ($action === 'stats' && $this->stats !== null) {
            return $method === 'GET' ? $this->statsPage($get, $now) : $this->methodNotAllowed('GET');
        }
        if ($action === 'quote_update' && $this->followUp !== null) {
            return $this->quoteUpdateRoute($method, $post);
        }
        if ($method !== 'GET') {
            return $this->methodNotAllowed('GET');
        }
        $csrf = (string) $this->session->get('csrf');
        $filter = self::str($get, 'f');
        $filter = in_array($filter, QuoteFollowUp::STATES, true) ? $filter : '';
        $search = mb_substr(self::str($get, 'q'), 0, QuoteListQuery::MAX_SEARCH_CHARS, 'UTF-8');

        if ($action === 'list') {
            $page = max(1, min(1_000_000, (int) self::str($get, 'p')));
            $result = $this->query->page($page, $search, $filter);
            $pages = max(1, (int) ceil($result['total'] / QuoteListQuery::PER_PAGE));
            $rows = array_map(static fn (array $r): array => $r + ['total' => Money::cop((int) $r['estimate_cop'])], $result['rows']);
            return $this->html(200, $this->view->render('list', [
                'rows' => $rows, 'total' => $result['total'], 'page' => $page, 'pages' => $pages,
                'search' => $search, 'filter' => $filter, 'csrf' => $csrf,
                'prev' => $page > 1 ? './?' . http_build_query(['p' => $page - 1, 'q' => $search, 'f' => $filter]) : '',
                'next' => $page < $pages ? './?' . http_build_query(['p' => $page + 1, 'q' => $search, 'f' => $filter]) : '',
                'export' => './?' . http_build_query(['a' => 'export', 'q' => $search, 'f' => $filter]),
            ]));
        }
        if ($action === 'detail') {
            $row = $this->query->find(self::str($get, 'id'));
            if ($row === null) {
                return $this->html(404, $this->view->render('error', ['message' => 'Cotización no encontrada.']));
            }
            $row['total'] = Money::cop((int) $row['estimate_cop']);
            $saved = self::str($get, 'saved') === '1';
            return $this->html(200, $this->view->render('detail', ['q' => $row, 'csrf' => $csrf, 'canEdit' => $this->followUp !== null, 'saved' => $saved]));
        }
        if ($action === 'export') {
            $csv = CsvExporter::toCsv($this->query->forExport($search, QuoteListQuery::EXPORT_CAP, $filter));
            $this->logger->event('admin.export_csv');
            return new Response(200, self::SECURITY_HEADERS + [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="cotizaciones.csv"',
            ], $csv);
        }
        return $this->html(404, $this->view->render('error', ['message' => 'Página no encontrada.']));
    }

    /** @param array<string, mixed> $get */
    private function statsPage(array $get, int $now): Response
    {
        $range = (int) self::str($get, 'd');
        $range = in_array($range, StatsQuery::RANGES, true) ? $range : 30;
        // Bogota is UTC-5 all year: the business day, not the UTC day, is what the owners read.
        $to = gmdate('Y-m-d', $now - 5 * 3600);
        $from = gmdate('Y-m-d', $now - 5 * 3600 - ($range - 1) * 86400);
        $days = StatsQuery::days($from, $to);
        $visits = $this->stats->visitsByDay($from, $to);
        $quotes = $this->stats->quotesByDay($from, $to);
        $funnel = $this->stats->funnel($from, $to);
        $totals = $this->stats->quoteTotals($from, $to);
        $views = array_sum(array_column($visits, 'views'));
        return $this->html(200, $this->view->render('stats', [
            'csrf' => (string) $this->session->get('csrf'),
            'range' => $range, 'ranges' => StatsQuery::RANGES, 'from' => $from, 'to' => $to,
            'kpis' => [
                ['Visitas', number_format($funnel['visits'], 0, ',', '.')],
                ['Páginas vistas', number_format($views, 0, ',', '.')],
                ['Cotizaciones', number_format($totals['quotes'], 0, ',', '.')],
                ['Conversión', StatsCharts::percent($totals['quotes'], $funnel['visits'])],
                ['Valor estimado', Money::cop($totals['cop'])],
            ],
            'visitsChart' => StatsCharts::lines($days, [
                'Visitas' => array_column($visits, 'visits'), 'Páginas vistas' => array_column($visits, 'views'),
            ]),
            'quotesChart' => StatsCharts::columns($days, array_column($quotes, 'quotes')),
            'funnel' => StatsCharts::funnel($funnel),
            'pages' => StatsCharts::bars($this->stats->topPages($from, $to)),
            'referrers' => StatsCharts::bars($this->stats->referrers($from, $to)),
            'municipios' => StatsCharts::bars($this->stats->quotesByMunicipio($from, $to)),
            'levels' => StatsCharts::bars($this->stats->quotesByLevel($from, $to)),
            'hasHits' => $funnel['visits'] > 0,
        ]));
    }

    /** @param array<string, mixed> $post */
    private function quoteUpdateRoute(string $method, array $post): Response
    {
        if ($method !== 'POST') {
            return $this->methodNotAllowed('POST');
        }
        $id = self::str($post, 'id');
        if (!$this->csrfOk($post)) {
            return $this->html(403, $this->view->render('error', ['message' => 'Solicitud no válida.']));
        }
        if (!$this->followUp->update($id, self::str($post, 'follow_up'), self::str($post, 'note'))) {
            return $this->html(404, $this->view->render('error', ['message' => 'Cotización no encontrada.']));
        }
        $this->logger->event('admin.quote_update', $id);
        return $this->redirect('./?' . http_build_query(['a' => 'detail', 'id' => $id, 'saved' => '1']));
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

    /**
     * Reviews moderation: pending list plus the published ones as ready-to-commit JSON.
     * Publishing here only marks the row; the site shows a review once its JSON is added to
     * apps/web/content/reviews (the site is a static export).
     *
     * @param array<string, mixed> $post
     */
    private function reviewsRoute(string $action, string $method, array $post): Response
    {
        $csrf = (string) $this->session->get('csrf');
        if ($action === 'reviews') {
            if ($method !== 'GET') {
                return $this->methodNotAllowed('GET');
            }
            $published = array_map(static fn (array $r): array => $r + ['json' => self::reviewJson($r)], $this->reviews->list('published'));
            return $this->html(200, $this->view->render('reviews', [
                'pending' => $this->reviews->list('pending'), 'published' => $published, 'csrf' => $csrf,
            ]));
        }
        if ($method !== 'POST') {
            return $this->methodNotAllowed('POST');
        }
        $to = self::str($post, 'to');
        $id = self::str($post, 'id');
        if (!$this->csrfOk($post) || !in_array($to, ['publish', 'reject'], true) || preg_match('/^[A-Za-z0-9]{12}$/D', $id) !== 1) {
            return $this->html(403, $this->view->render('error', ['message' => 'Solicitud no válida.']));
        }
        $this->reviews->moderate($id, $to === 'publish', ($this->clock)());
        $this->logger->event('admin.review_' . $to);
        return $this->redirect('./?a=reviews');
    }

    /** @param array{public_id: string, created_at: string, category: string, detail: ?string, rating: int, body: string} $r */
    private static function reviewJson(array $r): string
    {
        $slug = 'resena-' . strtolower($r['public_id']);
        // The author's name is internal (moderation only): it never goes into the public file.
        $doc = ['slug' => $slug, 'category' => $r['category']]
            + ($r['detail'] !== null && $r['detail'] !== '' ? ['detail' => $r['detail']] : [])
            + ['rating' => $r['rating'], 'text' => $r['body'], 'date' => substr($r['created_at'], 0, 10), 'consent' => true, 'draft' => false];
        return (string) json_encode($doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Daily prices screens. Admin-only (the caller already checked the session); every POST needs the CSRF token.
     *
     * @param array<string, mixed> $get
     * @param array<string, mixed> $post
     */
    private function pricesRoute(string $action, string $method, array $get, array $post, int $now): Response
    {
        $csrf = (string) $this->session->get('csrf');
        if ($action === 'prices_history' || $action === 'price_detail') {
            if ($method !== 'GET') {
                return $this->methodNotAllowed('GET');
            }
            if ($action === 'prices_history') {
                $rows = array_map(static fn (array $h): array => [
                    'id' => $h['id'], 'when' => $h['publishedAt']->format('Y-m-d H:i'),
                    'who' => $h['adminEmail'] ?? '-', 'note' => $h['note'] ?? '',
                ], $this->prices->history(30));
                return $this->html(200, $this->view->render('priceshistory', ['rows' => $rows, 'csrf' => $csrf]));
            }
            $idRaw = self::str($get, 'id');
            $detail = preg_match('/^\d{1,10}$/D', $idRaw) === 1 ? $this->prices->detail((int) $idRaw) : null;
            if ($detail === null) {
                return $this->html(404, $this->view->render('error', ['message' => 'Publicación no encontrada.']));
            }
            $items = [];
            foreach (PriceItems::labels() as $key => $label) {
                $it = $detail['items'][$key] ?? null;
                if ($it === null) {
                    continue;
                }
                $items[] = [
                    'label' => $label, 'cost' => Money::cop($it['costCop']), 'discount' => $it['discountPct'],
                    'reference' => Money::cop($it['referenceCop']), 'unit' => Money::cop($it['unitCop']),
                    'floor' => $it['floorApplied'],
                    'refs' => array_map(static fn (array $r): array => ['price' => Money::cop($r['priceCop']), 'source' => $r['source']], $it['refs']),
                ];
            }
            return $this->html(200, $this->view->render('pricedetail', [
                'id' => $detail['id'], 'when' => $detail['publishedAt']->format('Y-m-d H:i'),
                'who' => $detail['adminEmail'] ?? '-', 'note' => $detail['note'] ?? '', 'items' => $items, 'csrf' => $csrf,
            ]));
        }

        if ($action === 'prices' && $method === 'GET') {
            return $this->priceForm(200, $this->prefill(), [], $csrf);
        }
        $allow = $action === 'prices' ? 'GET, POST' : 'POST';
        if ($method !== 'POST') {
            return $this->methodNotAllowed($allow);
        }
        if (!$this->csrfOk($post)) {
            return $this->html(403, $this->view->render('error', ['message' => 'Solicitud no válida.']));
        }
        $values = self::formValues($post);
        $latest = $this->prices->latest();
        $result = PriceValidator::validate($post, $this->minMarginPct, $latest['units'] ?? null);
        if ($result['errors'] !== []) {
            return $this->priceForm(422, $values, $result['errors'], $csrf);
        }
        $needConfirm = $result['warnings'] !== [] && self::str($post, 'confirm') !== '1';
        if ($action === 'prices' || $needConfirm) {
            return $this->html(200, $this->view->render('pricespreview', [
                'csrf' => $csrf, 'warnings' => $result['warnings'], 'needConfirm' => $result['warnings'] !== [],
                'rows' => $this->previewRows($result['items']), 'hidden' => self::hiddenFields($values),
            ]));
        }
        $adminId = $this->session->get('admin_id');
        $id = $this->prices->publish($result['items'], is_int($adminId) ? $adminId : null, ($this->clock)(), null);
        $this->logger->event('admin.prices_published');
        return $this->redirect('./?a=price_detail&id=' . $id);
    }

    /** @param array<string, array<string, mixed>> $values @param array<string,string> $errors */
    private function priceForm(int $status, array $values, array $errors, string $csrf): Response
    {
        $rows = [];
        foreach (PriceItems::labels() as $key => $label) {
            $refs = [];
            for ($i = 0; $i < PriceValidator::REF_SLOTS; $i++) {
                $refs[] = [
                    'i' => $i, 'price' => $values['ref'][$key][$i]['price'] ?? '', 'source' => $values['ref'][$key][$i]['source'] ?? '',
                    'priceError' => $errors["ref.$key.$i.price"] ?? '', 'sourceError' => $errors["ref.$key.$i.source"] ?? '',
                ];
            }
            $rows[] = [
                'key' => $key, 'label' => $label, 'cost' => $values['cost'][$key] ?? '', 'discount' => $values['discount'][$key] ?? '',
                'costError' => $errors["cost.$key"] ?? '', 'discountError' => $errors["discount.$key"] ?? '',
                'refsError' => $errors["ref.$key"] ?? '', 'refs' => $refs,
            ];
        }
        return $this->html($status, $this->view->render('prices', [
            'rows' => $rows, 'csrf' => $csrf, 'errorCount' => count($errors), 'min' => PriceValidator::MIN_REFS,
        ]));
    }

    /** Costs and discounts of the last publication; the references are always today's. @return array<string, array<string, mixed>> */
    private function prefill(): array
    {
        $values = ['cost' => [], 'discount' => [], 'ref' => []];
        $latest = $this->prices->latest();
        $detail = $latest === null ? null : $this->prices->detail($latest['id']);
        foreach ($detail['items'] ?? [] as $key => $it) {
            $values['cost'][$key] = (string) $it['costCop'];
            $values['discount'][$key] = (string) $it['discountPct'];
        }
        return $values;
    }

    /** Only the known fields, always as strings. @return array<string, array<string, mixed>> */
    private static function formValues(array $post): array
    {
        $out = ['cost' => [], 'discount' => [], 'ref' => []];
        foreach (PriceItems::KEYS as $key) {
            foreach (['cost', 'discount'] as $g) {
                $v = is_array($post[$g] ?? null) ? ($post[$g][$key] ?? '') : '';
                $out[$g][$key] = is_string($v) ? mb_substr($v, 0, 40, 'UTF-8') : '';
            }
            for ($i = 0; $i < PriceValidator::REF_SLOTS; $i++) {
                $slot = is_array($post['ref'] ?? null) && is_array($post['ref'][$key] ?? null) && is_array($post['ref'][$key][$i] ?? null) ? $post['ref'][$key][$i] : [];
                foreach (['price' => 40, 'source' => 300] as $f => $max) {
                    $v = $slot[$f] ?? '';
                    $out['ref'][$key][$i][$f] = is_string($v) ? mb_substr($v, 0, $max, 'UTF-8') : '';
                }
            }
        }
        return $out;
    }

    /** @return list<array{name:string, value:string}> */
    private static function hiddenFields(array $values): array
    {
        $out = [];
        foreach (PriceItems::KEYS as $key) {
            $out[] = ['name' => "cost[$key]", 'value' => (string) $values['cost'][$key]];
            $out[] = ['name' => "discount[$key]", 'value' => (string) $values['discount'][$key]];
            foreach ($values['ref'][$key] as $i => $slot) {
                $out[] = ['name' => "ref[$key][$i][price]", 'value' => (string) $slot['price']];
                $out[] = ['name' => "ref[$key][$i][source]", 'value' => (string) $slot['source']];
            }
        }
        return $out;
    }

    /** @param array<string, array<string, mixed>> $items @return list<array<string, mixed>> */
    private function previewRows(array $items): array
    {
        $rows = [];
        foreach (PriceItems::labels() as $key => $label) {
            $it = $items[$key];
            $rows[] = [
                'label' => $label, 'count' => count($it['refs']), 'reference' => Money::cop($it['referenceCop']),
                'discount' => $it['discountPct'], 'cost' => Money::cop($it['costCop']),
                'unit' => Money::cop($it['unitCop']), 'floor' => $it['floorApplied'],
            ];
        }
        return $rows;
    }
}
