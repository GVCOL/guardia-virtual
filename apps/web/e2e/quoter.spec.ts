import { readFileSync } from 'node:fs';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import {
  type APIRequestContext,
  expect,
  type Page,
  type Route,
  test,
} from '@playwright/test';

const TURNSTILE_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
const WA_PREFIX = 'https://wa.me/573001234567';

// Minimal stand-in for Cloudflare's explicit-render API.
const FAKE_TURNSTILE = `
window.__tsRenders = 0;
window.turnstile = {
  render: function (el, o) {
    window.__tsOpts = o;
    window.__tsRenders += 1;
    el.setAttribute('data-fake-turnstile', '1');
    var n = window.__tsRenders;
    setTimeout(function () { o.callback('TEST.TOKEN.' + n); }, 0);
    return 'w' + n;
  },
  reset: function () {
    window.__tsRenders += 1;
    var n = window.__tsRenders;
    setTimeout(function () { window.__tsOpts.callback('TEST.TOKEN.' + n); }, 0);
  },
  remove: function () {}
};`;

const UNITS: Record<string, number> = JSON.parse(
  readFileSync(
    path.join(
      process.cwd(),
      '../../packages/pricing/fixtures/cameras-prices.json',
    ),
    'utf8',
  ),
);

/** What GET /api/prices answers; `items` can be partly overridden. */
const PRICES_BODY = (items: Record<string, number> = {}) => ({
  ok: true,
  snapshotId: 5,
  publishedAt: '2026-12-05T09:00:00Z',
  items: { ...UNITS, ...items },
});

const OK_BODY = (notified: boolean) => ({
  ok: true,
  quoteId: 'abc123',
  notified,
  estimate: {
    totalCop: 1470000,
    rulesVersion: 'test',
    breakdown: [
      { label: 'Cámaras y equipos', amountCop: 900000 },
      { label: 'Instalación (incluida)', amountCop: 90000 },
      { label: 'Grabador', amountCop: 480000 },
    ],
  },
});

type Api = { bodies: unknown[]; requests: number; priceRequests: number };

/** Intercepts Turnstile and /api/quote: nothing here ever reaches the network. */
async function stub(
  page: Page,
  handler: (route: Route) => Promise<void> | void = (route) =>
    route.fulfill({ status: 201, json: OK_BODY(false) }),
  prices: (route: Route) => Promise<void> | void = (route) =>
    route.fulfill({ status: 200, json: PRICES_BODY() }),
) {
  const api: Api = { bodies: [], requests: 0, priceRequests: 0 };
  const external: string[] = [];
  await page.route(`${TURNSTILE_URL}**`, (route) =>
    route.fulfill({ contentType: 'text/javascript', body: FAKE_TURNSTILE }),
  );
  await page.route('**/api/prices', async (route) => {
    api.priceRequests += 1;
    await prices(route);
  });
  await page.route('**/api/quote', async (route) => {
    api.requests += 1;
    api.bodies.push(route.request().postDataJSON());
    await handler(route);
  });
  page.on('request', (r) => {
    const host = new URL(r.url()).host;
    if (!host.startsWith('localhost')) external.push(r.url());
  });
  return { api, external };
}

const price = (page: Page) => page.getByTestId('price');
const priceValue = async (page: Page) => {
  await expect(price(page)).toHaveText(/^\$[\d.]+$/);
  return (await price(page).textContent()) ?? '';
};

/** Continuar / Continuar a zonas / Continuar al resumen: always the primary action. */
const next = (page: Page) =>
  page.getByRole('button', { name: /^Continuar/ }).click();

/** Ends on the zones step with a running price. */
async function pickPrice(page: Page) {
  await page.goto('/cotizar/');
  // The saved state is restored right after mount; wait for it before clicking.
  await expect(
    page.getByRole('heading', { name: '¿Qué desea cotizar?' }),
  ).toBeVisible();
  await page.getByRole('radio', { name: /Cámaras de seguridad/ }).click();
  await next(page);
  await page.getByRole('radio', { name: /^Casa\b/ }).click();
  await next(page);
  await page.getByRole('checkbox', { name: /^Patio/ }).click();
  await expect(price(page)).toBeVisible();
}

/** From the zones step to the summary (level step in between). */
async function openContact(page: Page) {
  await next(page);
  await next(page);
  await waitSummary(page);
}

async function waitSummary(page: Page) {
  await expect(
    page.getByRole('heading', { name: 'Su cotización estimada' }),
  ).toBeFocused();
  await page.waitForFunction(
    () => (window as unknown as { __tsRenders: number }).__tsRenders > 0,
  );
}

async function fillContact(page: Page, consent = true) {
  await page.getByLabel('Nombre').fill('Ana Pérez');
  await page.getByLabel('Correo electrónico').fill('ana@example.com');
  await page.getByLabel('Teléfono o WhatsApp').fill('300 123 4567');
  await page.getByLabel('Municipio').selectOption('Bello');
  if (consent) await page.getByRole('checkbox', { name: /Autorizo/ }).check();
}

async function axeViolations(page: Page) {
  const r = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
    .analyze();
  return r.violations
    .filter((v) => v.impact === 'serious' || v.impact === 'critical')
    .map(
      (v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`,
    );
}

/** The version the policy page prints (generated at build time from the text). */
async function generatedVersion(request: APIRequestContext): Promise<string> {
  const html = await (await request.get('/politica-de-datos/')).text();
  const m = /Versión: (?:<!-- -->)?(\d{4}-\d{2}-\d{2}-[0-9a-f]{8})/.exec(html);
  expect(m, 'policy page shows its version').not.toBeNull();
  return (m as RegExpExecArray)[1];
}

test.describe('default project: quoter is off', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'default');
  });

  test('/cotizar/ is the provisional page with no quoter code', async ({
    page,
  }) => {
    const scripts: string[] = [];
    page.on('response', async (r) => {
      if (r.url().endsWith('.js')) scripts.push(await r.text());
    });
    await page.goto('/cotizar/');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Cotizar');
    await expect(
      page.getByText('Estamos preparando el cotizador'),
    ).toBeVisible();
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
      'content',
      /noindex/,
    );
    await expect(page.locator('[data-quoter]')).toHaveCount(0);
    await expect(page.getByRole('radio')).toHaveCount(0);
    const html = await page.content();
    for (const marker of [
      'gv-quoter-flow-v1',
      'installPerCameraCop',
      'challenges.cloudflare.com',
    ]) {
      expect(html).not.toContain(marker);
      for (const js of scripts) expect(js).not.toContain(marker);
    }
  });

  test('no policy page, footer link or sitemap entry', async ({
    page,
    request,
  }) => {
    expect((await request.get('/politica-de-datos/')).status()).toBe(404);
    await page.goto('/');
    await expect(
      page
        .getByRole('contentinfo')
        .getByRole('link', { name: 'Política de datos' }),
    ).toHaveCount(0);
    const xml = await (await request.get('/sitemap.xml')).text();
    expect(xml).not.toContain('politica-de-datos');
  });
});

test.describe('quoter', () => {
  test.beforeEach(() => {
    test.skip(test.info().project.name !== 'quoter');
  });

  test('shows a running price and the recommended level preselected', async ({
    page,
  }) => {
    const { external } = await stub(page);
    await pickPrice(page);
    await expect(page.getByTestId('cameras')).toHaveText('2');
    await priceValue(page);
    await expect(page.getByText('Instalación incluida').first()).toBeVisible();
    await next(page);
    await expect(page.getByRole('radio', { name: /^Estándar/ })).toBeChecked();
    // Turnstile only loads once the contact form is shown.
    expect(external).toEqual([]);
    await next(page);
    await expect(
      page.getByText('La instalación está incluida.').first(),
    ).toBeVisible();
    await expect(
      page.getByText(/Este valor es un estimado/).first(),
    ).toBeVisible();
  });

  test('cameras start selected without touching the URL until Continuar', async ({
    page,
  }) => {
    await stub(page);
    await page.goto('/cotizar/');
    await expect(
      page.getByRole('radio', { name: /Cámaras de seguridad/ }),
    ).toBeChecked();
    await expect(
      page.getByRole('button', { name: /^Continuar/ }),
    ).toBeEnabled();
    expect(new URL(page.url()).search).toBe('');
    await next(page);
    await expect(page).toHaveURL(/tipo=camaras/);
    // Picking internet instead is still possible and is remembered when going back.
    await page.getByRole('button', { name: /Atrás/ }).click();
    await page.getByRole('radio', { name: /Internet satelital/ }).click();
    await next(page);
    await page.getByRole('button', { name: /Atrás/ }).click();
    await expect(
      page.getByRole('radio', { name: /Internet satelital/ }),
    ).toBeChecked();
  });

  test('Continuar is disabled until each step is complete, and Atrás goes back', async ({
    page,
  }) => {
    await stub(page);
    await page.goto('/cotizar/');
    const go = page.getByRole('button', { name: /^Continuar/ });
    await expect(go).toBeEnabled();
    await go.click();
    await expect(go).toBeDisabled();
    await page.getByRole('radio', { name: /^Casa\b/ }).click();
    await go.click();
    await expect(go).toBeDisabled();
    await page.getByRole('checkbox', { name: /^Patio/ }).click();
    await expect(go).toBeEnabled();
    await page.getByRole('button', { name: /Atrás/ }).click();
    await expect(page.getByRole('radio', { name: /^Casa\b/ })).toBeChecked();
  });

  test('tipo=camaras in the URL skips the first step', async ({ page }) => {
    await stub(page);
    await page.goto('/cotizar/?tipo=camaras');
    await expect(
      page.getByRole('heading', { name: '¿Qué desea proteger?' }),
    ).toBeVisible();
    await page.getByRole('radio', { name: 'Local comercial' }).click();
    await next(page);
    await page.getByRole('checkbox', { name: /^Entrada/ }).click();
    await expect(price(page)).toBeVisible();
  });

  test('price changes with the level', async ({ page }) => {
    await stub(page);
    await pickPrice(page);
    await next(page);
    const base = await priceValue(page);
    await page.getByRole('radio', { name: /^Premium/ }).click();
    await expect.poll(() => price(page).textContent()).not.toBe(base);
    const premium = await priceValue(page);
    await page.getByRole('radio', { name: /^Básico/ }).click();
    await expect.poll(() => price(page).textContent()).not.toBe(premium);
  });

  test('manual camera count is not overwritten by new zones', async ({
    page,
  }) => {
    await stub(page);
    await pickPrice(page);
    await page.getByRole('button', { name: 'Más cámaras' }).click();
    await expect(page.getByTestId('cameras')).toHaveText('3');
    await page.getByRole('checkbox', { name: /^Bodega/ }).click();
    await expect(page.getByTestId('cameras')).toHaveText('3');
  });

  test('internet shows Próximamente and a WhatsApp button', async ({
    page,
  }) => {
    await stub(page);
    await page.goto('/cotizar/');
    await page.getByRole('radio', { name: /Internet satelital/ }).click();
    await next(page);
    await expect(page.getByText('Próximamente', { exact: true })).toBeVisible();
    const wa = page.getByRole('main').getByRole('link', { name: /WhatsApp/ });
    await expect(wa).toHaveAttribute('href', new RegExp(`^${WA_PREFIX}`));
    await expect(page.getByRole('radio', { name: 'Casa' })).toHaveCount(0);
  });

  test('contact step needs consent and loads Turnstile only when shown', async ({
    page,
  }) => {
    const { api, external } = await stub(page);
    await pickPrice(page);
    expect(external).toEqual([]);
    await expect(page.getByLabel('Nombre')).toHaveCount(0);
    await openContact(page);
    expect(external.some((u) => u.startsWith(TURNSTILE_URL))).toBe(true);
    await fillContact(page, false);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    const consent = page.getByRole('checkbox', { name: /Autorizo/ });
    await expect(consent).toBeFocused();
    await expect(consent).toHaveAttribute('aria-invalid', 'true');
    await expect(
      page
        .getByText('Debe autorizar el tratamiento de sus datos para continuar')
        .first(),
    ).toBeVisible();
    expect(api.requests).toBe(0);
    await expect(
      page.locator('label[for="consent"]').getByRole('link'),
    ).toHaveAttribute('href', '/politica-de-datos/');
    await expect(page.getByTestId('privacy-notice')).toContainText(
      'Guardia Virtual es responsable',
    );
    await expect(page.getByTestId('privacy-notice')).toContainText('12 meses');
    await expect(
      page.getByTestId('privacy-notice').getByRole('link'),
    ).toHaveAttribute('href', '/politica-de-datos/');
    await expect(page.locator('input[name="website"]')).toHaveAttribute(
      'tabindex',
      '-1',
    );
    await expect(page.locator('input[name="website"]')).toHaveAttribute(
      'autocomplete',
      'off',
    );
  });

  test('submits, shows the summary and never claims an email when not notified', async ({
    page,
    request,
  }) => {
    const { api } = await stub(page);
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    const heading = page.getByRole('heading', {
      name: 'Recibimos su solicitud',
    });
    await expect(heading).toBeFocused();
    await expect(page.getByTestId('final-total')).toHaveText('$1.470.000');
    await expect(page.getByText('La instalación está incluida.')).toBeVisible();
    await expect(page.getByText(/Este valor es un estimado/)).toBeVisible();
    await expect(page.getByText(/le contactará pronto/)).toBeVisible();
    await expect(page.getByText(/Le enviamos/)).toHaveCount(0);
    await expect(
      page.getByRole('main').getByRole('link', { name: /WhatsApp/ }),
    ).toBeVisible();
    await expect(
      page.getByRole('main').getByRole('link', { name: 'Volver al inicio' }),
    ).toHaveAttribute('href', '/');
    expect(api.requests).toBe(1);
    expect(api.bodies[0]).toMatchObject({
      kind: 'cameras',
      details: {
        property: 'casa',
        zones: ['patio'],
        cameras: 2,
        level: 'estandar',
      },
      municipio: 'Bello',
      contact: {
        name: 'Ana Pérez',
        email: 'ana@example.com',
        phone: '300 123 4567',
      },
      consent: {
        accepted: true,
        policyVersion: await generatedVersion(request),
      },
      website: '',
    });
    expect(
      (api.bodies[0] as { turnstileToken: string }).turnstileToken,
    ).toMatch(/^TEST\.TOKEN\./);
  });

  test('notified success says the email was sent', async ({ page }) => {
    await stub(page, (r) => r.fulfill({ status: 201, json: OK_BODY(true) }));
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(
      page.getByRole('heading', { name: 'Le enviamos su cotización' }),
    ).toBeFocused();
    // The page does not end here: the visitor can keep exploring.
    const main = page.getByRole('main');
    await expect(
      main.getByRole('link', { name: 'Volver al inicio' }),
    ).toHaveAttribute('href', '/');
    await expect(
      main.getByRole('link', { name: 'Ver proyectos' }),
    ).toHaveAttribute('href', '/proyectos/');
    await expect(main.getByRole('link', { name: /WhatsApp/ })).toHaveCount(0);
  });

  test('the price comes from /api/prices and the snapshot id travels with the quote', async ({
    page,
  }) => {
    const { api } = await stub(page, undefined, (r) =>
      r.fulfill({
        status: 200,
        json: PRICES_BODY({ camara_estandar: UNITS.camara_estandar + 100000 }),
      }),
    );
    await pickPrice(page);
    await next(page);
    await expect(page.getByRole('radio', { name: /^Estándar/ })).toBeChecked();
    // 2 cameras: fixture units give (260000 + 550000) * 2 + 480000 = 2.100.000; with +100000 per camera it is 2.300.000.
    await expect(price(page)).toHaveText('$2.300.000');
    await next(page);
    await waitSummary(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(page.getByTestId('final-total')).toBeVisible();
    expect(api.priceRequests).toBeGreaterThan(0);
    expect(api.bodies[0]).toMatchObject({ snapshotId: 5 });
  });

  test('without prices there is no total, only the notice and WhatsApp', async ({
    page,
  }) => {
    await stub(page, undefined, (r) =>
      r.fulfill({
        status: 503,
        json: { ok: false, error: 'prices_unavailable' },
      }),
    );
    await page.goto('/cotizar/?tipo=camaras&inmueble=casa&zonas=patio');
    await expect(
      page.getByText('Los precios se están actualizando'),
    ).toBeVisible();
    await expect(page.getByTestId('price')).toHaveCount(0);
    await expect(
      page.getByRole('main').getByRole('link', { name: /WhatsApp/ }),
    ).toBeVisible();
  });

  test('while prices load there is a loading message, then the quote', async ({
    page,
  }) => {
    let release: () => void = () => {};
    const gate = new Promise<void>((r) => {
      release = r;
    });
    await stub(page, undefined, async (r) => {
      await gate;
      await r.fulfill({ status: 200, json: PRICES_BODY() });
    });
    await page.goto('/cotizar/?tipo=camaras&inmueble=casa&zonas=patio');
    await expect(page.getByText('Cargando precios')).toBeVisible();
    await expect(page.getByTestId('price')).toHaveCount(0);
    release();
    await expect(page.getByText('Cargando precios')).toHaveCount(0);
    await expect(page.getByTestId('price').first()).toBeVisible();
  });

  test('a network error on /api/prices also shows the notice', async ({
    page,
  }) => {
    await stub(page, undefined, (r) => r.abort());
    await page.goto('/cotizar/?tipo=camaras&inmueble=casa&zonas=patio');
    await expect(
      page.getByText('Los precios se están actualizando'),
    ).toBeVisible();
    await expect(page.getByTestId('price')).toHaveCount(0);
  });

  test('a 409 prices_changed swaps the prices, warns and does not resend by itself', async ({
    page,
  }) => {
    let first = true;
    const { api } = await stub(page, (r) => {
      if (first) {
        first = false;
        return r.fulfill({
          status: 409,
          json: {
            ...PRICES_BODY({ camara_estandar: UNITS.camara_estandar + 50000 }),
            ok: false,
            error: 'prices_changed',
            snapshotId: 6,
          },
        });
      }
      return r.fulfill({ status: 201, json: OK_BODY(false) });
    });
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(page.getByText(/Los precios cambiaron/)).toBeVisible();
    expect(api.requests).toBe(1);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(page.getByTestId('final-total')).toBeVisible();
    expect(api.requests).toBe(2);
    expect(api.bodies[1]).toMatchObject({ snapshotId: 6 });
  });

  test('a 503 when sending shows the updating notice and WhatsApp', async ({
    page,
  }) => {
    await stub(page, (r) =>
      r.fulfill({
        status: 503,
        json: { ok: false, error: 'prices_unavailable' },
      }),
    );
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(
      page.getByText(/Los precios se están actualizando/),
    ).toBeVisible();
  });

  test('a 422 on municipio shows the message and WhatsApp', async ({
    page,
  }) => {
    await stub(page, (r) =>
      r.fulfill({
        status: 422,
        json: {
          ok: false,
          errors: { municipio: 'Ese municipio no está en nuestra cobertura' },
        },
      }),
    );
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(
      page.getByRole('combobox', { name: 'Municipio' }),
    ).toBeFocused();
    await expect(
      page.getByText('Ese municipio no está en nuestra cobertura').first(),
    ).toBeVisible();
    await expect(
      page
        .getByTestId('coverage-notice')
        .getByRole('link', { name: /WhatsApp/ }),
    ).toBeVisible();
  });

  test('a 422 on email is mapped to the field', async ({ page }) => {
    await stub(page, (r) =>
      r.fulfill({
        status: 422,
        json: { ok: false, errors: { email: 'Escriba un correo válido' } },
      }),
    );
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    const email = page.getByLabel('Correo electrónico');
    await expect(email).toBeFocused();
    await expect(email).toHaveAttribute('aria-invalid', 'true');
    await expect(email).toHaveAccessibleDescription('Escriba un correo válido');
  });

  test('429 shows a friendly message with WhatsApp', async ({ page }) => {
    await stub(page, (r) =>
      r.fulfill({ status: 429, json: { ok: false, error: 'rate_limited' } }),
    );
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(
      page
        .getByRole('alert')
        .filter({ hasText: 'demasiados intentos' })
        .getByRole('link', { name: /WhatsApp/ }),
    ).toBeVisible();
  });

  test('network failure offers retry and WhatsApp, and retry works', async ({
    page,
  }) => {
    let fail = true;
    await stub(page, (r) =>
      fail
        ? r.abort('failed')
        : r.fulfill({ status: 201, json: OK_BODY(false) }),
    );
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByRole('button', { name: 'Enviar cotización' }).click();
    await expect(
      page
        .getByRole('alert')
        .filter({ hasText: 'No pudimos enviar' })
        .getByRole('link', { name: /WhatsApp/ }),
    ).toBeVisible();
    fail = false;
    await page.getByRole('button', { name: 'Reintentar' }).click();
    await expect(
      page.getByRole('heading', { name: 'Recibimos su solicitud' }),
    ).toBeVisible();
  });

  test('Otro departamento shows the coverage notice and does not submit', async ({
    page,
  }) => {
    const { api } = await stub(page);
    await pickPrice(page);
    await openContact(page);
    await fillContact(page);
    await page.getByLabel('Municipio').selectOption('Otro departamento');
    const notice = page.getByTestId('coverage-notice');
    await expect(notice).toContainText('solo atendemos en Antioquia');
    await expect(notice.getByRole('link', { name: /WhatsApp/ })).toBeVisible();
    await expect(
      page.getByRole('button', { name: 'Enviar cotización' }),
    ).toBeDisabled();
    expect(api.requests).toBe(0);
  });

  test('selection survives reload; personal data never reaches URL or storage', async ({
    page,
  }) => {
    await stub(page);
    await pickPrice(page);
    await next(page);
    await page.getByRole('radio', { name: /^Premium/ }).click();
    await next(page);
    await waitSummary(page);
    await fillContact(page);
    await expect(page).toHaveURL(
      /tipo=camaras.*inmueble=casa.*zonas=patio.*nivel=premium/,
    );
    const url = page.url();
    expect(url).not.toMatch(/Ana|ana%40|example\.com|300|consent/i);
    const stored = await page.evaluate(() =>
      JSON.stringify(window.localStorage),
    );
    expect(stored).not.toMatch(/Ana|example\.com|300 123|consent/i);
    expect(stored).toContain('premium');
    const historyBefore = await page.evaluate(() => history.length);
    await page.reload();
    // Restored choices resume at the level step.
    await expect(page.getByRole('radio', { name: /^Premium/ })).toBeChecked();
    await priceValue(page);
    await page.getByRole('button', { name: /Atrás/ }).click();
    await expect(page.getByRole('checkbox', { name: /^Patio/ })).toBeChecked();
    await page.getByRole('button', { name: /Atrás/ }).click();
    await expect(page.getByRole('radio', { name: /^Casa\b/ })).toBeChecked();
    expect(await page.evaluate(() => history.length)).toBe(historyBefore);
  });

  test('restores from localStorage on a bare URL, and ignores invalid query values', async ({
    page,
  }) => {
    await stub(page);
    await pickPrice(page);
    await page.goto('/cotizar/');
    await expect(page.getByRole('radio', { name: /^Estándar/ })).toBeChecked();
    await page.getByRole('button', { name: /Atrás/ }).click();
    await expect(page.getByRole('checkbox', { name: /^Patio/ })).toBeChecked();
    await page.goto(
      '/cotizar/?tipo=camaras&nivel=lujo&inmueble=castillo&zonas=nave&camaras=99',
    );
    await expect(
      page.getByRole('radio', { name: /^Casa\b/ }),
    ).not.toBeChecked();
    await expect(price(page)).toHaveCount(0);
    await page.getByRole('radio', { name: /^Casa\b/ }).click();
    await next(page);
    await page.getByRole('checkbox', { name: /^Patio/ }).click();
    await next(page);
    await expect(page.getByRole('radio', { name: /^Estándar/ })).toBeChecked();
  });

  test('works with disabled localStorage', async ({ page }) => {
    await stub(page);
    await page.addInitScript(() => {
      Object.defineProperty(window, 'localStorage', {
        get() {
          throw new Error('SecurityError');
        },
      });
    });
    await pickPrice(page);
    await priceValue(page);
  });

  test('policy page: h1, version, date, indexable, footer link, in sitemap', async ({
    page,
    request,
  }) => {
    await page.goto('/politica-de-datos/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    await expect(page.getByRole('heading', { level: 2 }).first()).toBeVisible();
    await expect(
      page.getByText(/Última actualización: 1 de diciembre de 2026/),
    ).toBeVisible();
    await expect(
      page.getByText(/Versión: 2026-12-01-[0-9a-f]{8}/),
    ).toBeVisible();
    await expect(
      page.locator('meta[name="robots"][content*="noindex"]'),
    ).toHaveCount(0);
    expect(await page.locator('main script').count()).toBe(0);
    const xml = await (await request.get('/sitemap.xml')).text();
    expect(xml).toContain('<loc>https://example.test/politica-de-datos/</loc>');
    await page.goto('/');
    const link = page
      .getByRole('contentinfo')
      .getByRole('link', { name: 'Política de datos' });
    await expect(link).toHaveAttribute('href', '/politica-de-datos/');
    await link.click();
    await expect(page).toHaveURL(/\/politica-de-datos\/$/);
  });

  test('consent link resolves to the policy page', async ({
    page,
    request,
  }) => {
    await stub(page);
    await pickPrice(page);
    await openContact(page);
    const href = await page
      .locator('label[for="consent"]')
      .getByRole('link')
      .getAttribute('href');
    expect((await request.get(href ?? '')).status()).toBe(200);
  });

  test('axe: policy page has no serious or critical violations', async ({
    page,
  }) => {
    await page.goto('/politica-de-datos/');
    expect(await axeViolations(page)).toEqual([]);
  });

  test('is in the sitemap and indexable', async ({ page, request }) => {
    const xml = await (await request.get('/sitemap.xml')).text();
    expect(xml).toContain('<loc>https://example.test/cotizar/</loc>');
    await page.goto('/cotizar/');
    await expect(
      page.locator('meta[name="robots"][content*="noindex"]'),
    ).toHaveCount(0);
  });

  test('the progress line never paints over the step circles', async ({
    page,
  }) => {
    await stub(page);
    await pickPrice(page);
    await openContact(page);
    // Step 4 of 4: three circles with a check and the active one with a number.
    const circles = page.locator(
      'nav[aria-label="Progreso de la cotización"] li span.rounded-full',
    );
    await expect(circles).toHaveCount(4);
    const covered = await circles.evaluateAll((els) =>
      els.flatMap((el, i) => {
        const r = el.getBoundingClientRect();
        // Centre (where the number or check is) and both sides of it.
        return [r.width / 2 - 8, r.width / 2, r.width / 2 + 8].flatMap((dx) => {
          const top = document.elementFromPoint(
            r.left + dx,
            r.top + r.height / 2,
          );
          return top && el.contains(top) ? [] : [`circle ${i + 1} at ${dx}px`];
        });
      }),
    );
    expect(covered).toEqual([]);
  });

  test.describe('reduced motion', () => {
    test.use({ reducedMotion: 'reduce' });
    test('price jumps without animating', async ({ page }) => {
      await stub(page);
      await pickPrice(page);
      await next(page);
      const base = await priceValue(page);
      await page.getByRole('radio', { name: /^Premium/ }).click();
      await expect.poll(() => price(page).textContent()).not.toBe(base);
      const first = await price(page).textContent();
      await page.waitForTimeout(700);
      expect(await price(page).textContent()).toBe(first);
      await expect(
        page.getByRole('status').filter({ hasText: 'Precio estimado' }),
      ).toContainText(first ?? '');
    });
  });

  test.describe('axe', () => {
    test.use({ reducedMotion: 'reduce' });
    test('no serious or critical violations in each state', async ({
      page,
    }) => {
      await stub(page, (r) =>
        r.fulfill({
          status: 422,
          json: { ok: false, errors: { email: 'Escriba un correo válido' } },
        }),
      );
      const report: string[] = [];
      const check = async (name: string) => {
        await page.waitForTimeout(300);
        for (const v of await axeViolations(page)) report.push(`${name}: ${v}`);
      };
      await page.goto('/cotizar/');
      await check('initial');
      await pickPrice(page);
      await check('price');
      await openContact(page);
      await check('contact');
      await fillContact(page);
      await page.getByRole('button', { name: 'Enviar cotización' }).click();
      await expect(page.getByLabel('Correo electrónico')).toHaveAttribute(
        'aria-invalid',
        'true',
      );
      await check('error');
      await page.unroute('**/api/quote');
      await page.route('**/api/quote', (r) =>
        r.fulfill({ status: 201, json: OK_BODY(false) }),
      );
      await page.getByRole('button', { name: 'Enviar cotización' }).click();
      await expect(
        page.getByRole('heading', { name: 'Recibimos su solicitud' }),
      ).toBeVisible();
      await check('success');
      expect(report, report.join('\n')).toEqual([]);
    });
  });

  test.describe('375 px viewport', () => {
    test.use({
      viewport: { width: 375, height: 800 },
      reducedMotion: 'reduce',
    });
    test('no horizontal overflow and 44 px touch targets', async ({
      page,
    }, info) => {
      await stub(page);
      const overflow = () =>
        page.evaluate(
          () => document.documentElement.scrollWidth - window.innerWidth,
        );
      await page.goto('/cotizar/');
      expect(await overflow()).toBeLessThanOrEqual(0);
      await pickPrice(page);
      expect(await overflow()).toBeLessThanOrEqual(0);
      await info.attach('mobile-price', {
        body: await page.screenshot({ fullPage: true }),
        contentType: 'image/png',
      });
      await openContact(page);
      await fillContact(page);
      expect(await overflow()).toBeLessThanOrEqual(0);
      await info.attach('mobile-contact', {
        body: await page.screenshot({ fullPage: true }),
        contentType: 'image/png',
      });
      await page.getByRole('button', { name: 'Enviar cotización' }).click();
      await expect(
        page.getByRole('heading', { name: 'Recibimos su solicitud' }),
      ).toBeVisible();
      expect(await overflow()).toBeLessThanOrEqual(0);
      await info.attach('mobile-success', {
        body: await page.screenshot({ fullPage: true }),
        contentType: 'image/png',
      });
    });

    test('keyboard focus is never hidden under the sticky bar or header', async ({
      page,
    }) => {
      // A short phone screen: the bottom bar covers a large part of the form.
      await page.setViewportSize({ width: 375, height: 600 });
      await stub(page);
      await pickPrice(page);
      await openContact(page);
      await page.getByLabel('Nombre').focus();
      const seen = new Set<string>();
      const hidden: string[] = [];
      for (let i = 0; i < 14; i++) {
        const r = await page.evaluate(() => {
          const el = document.activeElement as HTMLElement | null;
          const bar = document.querySelector('.sticky.bottom-0');
          if (!el || el === document.body || bar?.contains(el)) return null;
          const rc = el.getBoundingClientRect();
          const head = document
            .querySelector('header')
            ?.getBoundingClientRect();
          const barRect = bar?.getBoundingClientRect();
          const under = (r?: DOMRect) =>
            r
              ? Math.max(
                  0,
                  Math.min(rc.bottom, r.bottom) - Math.max(rc.top, r.top),
                )
              : 0;
          return {
            tag: el.tagName,
            type: el.getAttribute('type'),
            px: Math.max(under(barRect), under(head)),
          };
        });
        if (r) {
          seen.add(`${r.tag}:${r.type ?? ''}`);
          if (r.px > 1) hidden.push(`${r.tag}:${r.type ?? ''} (${r.px}px)`);
        }
        await page.keyboard.press('Tab');
      }
      // The run must really have crossed the select and the submit button.
      expect([...seen]).toEqual(
        expect.arrayContaining(['SELECT:', 'BUTTON:submit']),
      );
      expect(hidden).toEqual([]);
    });

    test('interactive controls are at least 44 px high', async ({ page }) => {
      await stub(page);
      await pickPrice(page);
      const small = await page
        .locator(
          'main button, main select, main input:not([type=radio]):not([type=checkbox]), main label:has(input)',
        )
        .evaluateAll((els) =>
          els
            .filter((e) => (e as HTMLElement).offsetParent !== null)
            .map((e) => ({
              t: e.textContent?.slice(0, 30),
              h: e.getBoundingClientRect().height,
            }))
            .filter((x) => x.h < 44),
        );
      expect(small).toEqual([]);
    });
  });
});
