'use client';

import { antioquiaMunicipios } from '@guardia/pricing';
import { useEffect, useRef, useState } from 'react';
import { useForm } from 'react-hook-form';
import {
  type QuotePayload,
  type QuoteResponse,
  submitQuote,
} from '../../lib/api';
import { POLICY_PATH, POLICY_VERSION } from '../../lib/policy';
import { siteConfig } from '../../lib/site';
import { FallbackActions } from './FallbackActions';
import { summaryMessage } from './labels';
import { OTHER_DEPARTMENT, type QuoterState } from './state';
import { Turnstile } from './Turnstile';

type Values = {
  name: string;
  email: string;
  phone: string;
  consent: boolean;
  website: string;
};

type Props = {
  state: QuoterState;
  onMunicipio: (m: string | undefined) => void;
  onSuccess: (r: Extract<QuoteResponse, { status: 'ok' }>) => void;
  /** The prices the user saw. */
  snapshotId: number;
  /** The server answered 409: show the new prices before the user sends again. */
  onPricesChanged: (
    r: Extract<QuoteResponse, { status: 'prices_changed' }>,
  ) => void;
};

const FIELD_ORDER = [
  'name',
  'email',
  'phone',
  'municipio',
  'consent',
  'turnstile',
] as const;
type FieldId = (typeof FIELD_ORDER)[number];

const FIELD_LABELS: Record<FieldId, string> = {
  name: 'Nombre',
  email: 'Correo',
  phone: 'Teléfono',
  municipio: 'Municipio',
  consent: 'Autorización',
  turnstile: 'Verificación de seguridad',
};

const SERVER_KEY_TO_FIELD: Record<string, FieldId> = {
  name: 'name',
  email: 'email',
  phone: 'phone',
  municipio: 'municipio',
  consent: 'consent',
  policyVersion: 'consent',
  turnstileToken: 'turnstile',
};

// An element with id="turnstile" would shadow window.turnstile (named access).
const domId = (f: string) => (f === 'turnstile' ? 'turnstile-field' : f);

const inputClass =
  'mt-1 block min-h-11 w-full rounded-lg border border-outline bg-surface-container-lowest px-4 py-2 text-body-md text-on-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary aria-[invalid=true]:border-error';

const policyLinkClass =
  'text-primary underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';

function FieldError({ id, message }: { id: string; message?: string }) {
  return message ? (
    <p id={`${id}-error`} className="mt-1 text-body-sm text-error">
      {message}
    </p>
  ) : null;
}

export function ContactStep(props: Props) {
  const siteKey = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY;
  return (
    <section
      aria-labelledby="contact-title"
      className="rounded-lg border border-outline-variant bg-surface-container-low p-6"
    >
      <h2
        id="contact-title"
        tabIndex={-1}
        className="text-headline-sm text-on-surface outline-none"
      >
        Tus datos de contacto
      </h2>
      {siteKey ? (
        <ContactForm {...props} siteKey={siteKey} />
      ) : (
        <div role="status" className="mt-4">
          <p className="text-body-md text-on-surface">
            El envío en línea no está disponible en este momento.
          </p>
          <p className="mt-1 text-body-md text-on-surface-variant">
            Puedes recibir tu cotización escribiéndonos por WhatsApp.
          </p>
          <div className="mt-4">
            <FallbackActions message={summaryMessage(props.state)} />
          </div>
        </div>
      )}
    </section>
  );
}

function ContactForm({
  state,
  onMunicipio,
  onSuccess,
  snapshotId,
  onPricesChanged,
  siteKey,
}: Props & { siteKey: string }) {
  const {
    register,
    handleSubmit,
    formState: { errors: rhfErrors },
  } = useForm<Values>({
    defaultValues: {
      name: '',
      email: '',
      phone: '',
      consent: false,
      website: '',
    },
  });
  const [token, setToken] = useState<string | null>(null);
  const [resetKey, setResetKey] = useState(0);
  const [extra, setExtra] = useState<Partial<Record<FieldId, string>>>({});
  const [server, setServer] = useState<Record<string, string>>({});
  const [general, setGeneral] = useState<string[]>([]);
  const [sending, setSending] = useState(false);
  const [failure, setFailure] = useState<
    | 'rate_limited'
    | 'network'
    | 'timeout'
    | 'error'
    | 'prices_changed'
    | 'unavailable'
    | null
  >(null);
  const [focusReq, setFocusReq] = useState<{ id: string; n: number }>();
  const submitting = useRef(false);

  useEffect(() => {
    if (focusReq) document.getElementById(focusReq.id)?.focus();
  }, [focusReq]);

  const otherDept = state.municipio === OTHER_DEPARTMENT;

  const errors: Partial<Record<FieldId, string>> = {
    name: rhfErrors.name?.message,
    email: rhfErrors.email?.message,
    phone: rhfErrors.phone?.message,
    consent: rhfErrors.consent?.message,
    ...Object.fromEntries(
      Object.entries(server).map(([k, v]) => [SERVER_KEY_TO_FIELD[k], v]),
    ),
    ...extra,
  };
  const orderedErrors = FIELD_ORDER.filter((f) => errors[f]);

  function focusFirst(ids: readonly FieldId[]) {
    const first = FIELD_ORDER.find((f) => ids.includes(f));
    if (first) setFocusReq((r) => ({ id: domId(first), n: (r?.n ?? 0) + 1 }));
  }

  function extraErrors(): Partial<Record<FieldId, string>> {
    const e: Partial<Record<FieldId, string>> = {};
    if (!state.municipio) e.municipio = 'Selecciona tu municipio';
    else if (otherDept)
      e.municipio = 'Solo cotizamos en línea para municipios de Antioquia';
    if (!token)
      e.turnstile =
        'Espera a que termine la verificación de seguridad o recarga la página';
    return e;
  }

  async function send(values: Values) {
    if (submitting.current) return;
    const ex = extraErrors();
    setExtra(ex);
    setServer({});
    setGeneral([]);
    if (Object.keys(ex).length > 0) {
      focusFirst(Object.keys(ex) as FieldId[]);
      return;
    }
    if (!state.property || state.zones.length === 0 || !state.municipio) return;
    const payload: QuotePayload = {
      kind: 'cameras',
      details: {
        property: state.property,
        zones: state.zones,
        cameras: state.cameras,
        level: state.level,
      },
      municipio: state.municipio,
      contact: {
        name: values.name.trim(),
        email: values.email.trim(),
        phone: values.phone.trim(),
      },
      consent: { accepted: true, policyVersion: POLICY_VERSION },
      snapshotId,
      turnstileToken: token as string,
      website: values.website,
    };
    submitting.current = true;
    setSending(true);
    setFailure(null);
    const res = await submitQuote(payload);
    submitting.current = false;
    setSending(false);
    if (res.status === 'ok') {
      onSuccess(res);
      return;
    }
    // The Turnstile token is single use: always ask for a fresh one.
    setResetKey((k) => k + 1);
    if (res.status === 'invalid') {
      const known: Record<string, string> = {};
      const other: string[] = [];
      for (const [k, v] of Object.entries(res.errors)) {
        if (SERVER_KEY_TO_FIELD[k]) known[k] = v;
        else other.push(v);
      }
      setServer(known);
      setGeneral(other);
      const ids = Object.keys(known).map((k) => SERVER_KEY_TO_FIELD[k]);
      if (ids.length > 0) focusFirst(ids);
      else setFocusReq((r) => ({ id: 'form-errors', n: (r?.n ?? 0) + 1 }));
      return;
    }
    if (res.status === 'prices_changed') onPricesChanged(res);
    setFailure(res.status);
    setFocusReq((r) => ({ id: 'form-failure', n: (r?.n ?? 0) + 1 }));
  }

  const onSubmit = handleSubmit(send, () => {
    const ex = extraErrors();
    setExtra(ex);
    setServer({});
    setGeneral([]);
    focusFirst([
      ...(['name', 'email', 'phone'] as const).filter((f) => rhfErrors[f]),
      ...(Object.keys(ex) as FieldId[]),
    ]);
  });

  const describe = (id: FieldId) => (errors[id] ? `${id}-error` : undefined);
  const whatsapp = summaryMessage(state);
  const showSummary = orderedErrors.length > 0 || general.length > 0;

  return (
    <form onSubmit={onSubmit} noValidate className="mt-4 space-y-5">
      {showSummary && (
        <div
          id="form-errors"
          tabIndex={-1}
          className="rounded-lg border border-error bg-error-container p-4 text-on-error-container outline-none"
        >
          <p id="form-errors-title" className="text-label-md">
            Revisa estos datos para continuar
          </p>
          <ul className="mt-2 list-disc space-y-1 pl-5 text-body-sm">
            {orderedErrors.map((f) => (
              <li key={f}>
                <a
                  href={`#${domId(f)}`}
                  className="underline"
                  onClick={(e) => {
                    e.preventDefault();
                    document.getElementById(domId(f))?.focus();
                  }}
                >
                  {FIELD_LABELS[f]}: {errors[f]}
                </a>
              </li>
            ))}
            {general.map((m) => (
              <li key={m}>{m}</li>
            ))}
          </ul>
        </div>
      )}

      <div>
        <label htmlFor="name" className="text-label-md text-on-surface">
          Nombre
        </label>
        <input
          id="name"
          type="text"
          autoComplete="name"
          className={inputClass}
          aria-invalid={errors.name ? true : undefined}
          aria-describedby={describe('name')}
          {...register('name', {
            validate: (v) =>
              v.trim().length >= 2 || 'Escribe tu nombre completo',
          })}
        />
        <FieldError id="name" message={errors.name} />
      </div>

      <div>
        <label htmlFor="email" className="text-label-md text-on-surface">
          Correo electrónico
        </label>
        <input
          id="email"
          type="email"
          autoComplete="email"
          className={inputClass}
          aria-invalid={errors.email ? true : undefined}
          aria-describedby={describe('email')}
          {...register('email', {
            validate: (v) =>
              /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ||
              'Escribe un correo válido',
          })}
        />
        <FieldError id="email" message={errors.email} />
      </div>

      <div>
        <label htmlFor="phone" className="text-label-md text-on-surface">
          Teléfono o WhatsApp
        </label>
        <input
          id="phone"
          type="tel"
          autoComplete="tel"
          className={inputClass}
          aria-invalid={errors.phone ? true : undefined}
          aria-describedby={describe('phone')}
          {...register('phone', {
            validate: (v) => {
              const digits = v.replace(/\D/g, '');
              return (
                (/^\+?[\d\s()-]+$/.test(v.trim()) &&
                  digits.length >= 7 &&
                  digits.length <= 15) ||
                'Escribe un teléfono válido'
              );
            },
          })}
        />
        <FieldError id="phone" message={errors.phone} />
      </div>

      <div>
        <label htmlFor="municipio" className="text-label-md text-on-surface">
          Municipio
        </label>
        <select
          id="municipio"
          className={inputClass}
          value={state.municipio ?? ''}
          aria-invalid={errors.municipio ? true : undefined}
          aria-describedby={describe('municipio')}
          onChange={(e) => {
            setExtra((x) => ({ ...x, municipio: undefined }));
            setServer((s) => ({ ...s, municipio: '' }));
            onMunicipio(e.target.value || undefined);
          }}
        >
          <option value="" disabled>
            Selecciona tu municipio
          </option>
          {antioquiaMunicipios.map((m) => (
            <option key={m} value={m}>
              {m}
            </option>
          ))}
          <option value={OTHER_DEPARTMENT}>{OTHER_DEPARTMENT}</option>
        </select>
        <FieldError id="municipio" message={errors.municipio} />
        {(otherDept || server.municipio) && (
          <div
            role="status"
            data-testid="coverage-notice"
            className="mt-3 rounded-lg border border-outline-variant bg-surface-container-lowest p-4"
          >
            <p className="text-body-md text-on-surface">
              Por ahora solo atendemos en Antioquia. Escríbenos y revisamos tu
              caso.
            </p>
            <div className="mt-3">
              <FallbackActions message={whatsapp} />
            </div>
          </div>
        )}
      </div>

      <p
        id="privacy-notice"
        data-testid="privacy-notice"
        className="text-body-sm text-on-surface-variant"
      >
        {siteConfig.name} es responsable de tus datos. Los usamos solo para
        preparar y enviarte esta cotización y para contactarte sobre ella; te
        pedimos únicamente los datos mínimos necesarios, no pedimos datos
        sensibles y los conservamos 12 meses en un servidor en Alemania.
        Responder es voluntario. Puedes consultar, corregir o suprimir tus datos
        y revocar tu autorización{' '}
        {siteConfig.email
          ? `escribiendo a ${siteConfig.email}`
          : 'escribiéndonos'}
        ; el detalle está en la{' '}
        <a href={POLICY_PATH} className={policyLinkClass}>
          política de datos
        </a>
        .
      </p>

      <div>
        <div className="flex items-start gap-3">
          <input
            id="consent"
            type="checkbox"
            className="mt-1 size-5 shrink-0 accent-primary"
            aria-invalid={errors.consent ? true : undefined}
            aria-describedby={[describe('consent'), 'privacy-notice']
              .filter(Boolean)
              .join(' ')}
            {...register('consent', {
              validate: (v) =>
                v ||
                'Debes autorizar el tratamiento de tus datos para continuar',
            })}
          />
          <label htmlFor="consent" className="text-body-md text-on-surface">
            Autorizo el tratamiento de mis datos personales para recibir esta
            cotización, según la{' '}
            <a href={POLICY_PATH} className={policyLinkClass}>
              política de datos
            </a>
            .
          </label>
        </div>
        <FieldError id="consent" message={errors.consent} />
      </div>

      {/* Honeypot: off-screen (not display:none), hidden from assistive tech. */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -left-[9999px] top-auto h-px w-px overflow-hidden"
      >
        <input
          type="text"
          tabIndex={-1}
          autoComplete="off"
          {...register('website')}
        />
      </div>

      <div>
        <div id="turnstile-field" tabIndex={-1} className="outline-none">
          <Turnstile siteKey={siteKey} onToken={setToken} resetKey={resetKey} />
        </div>
        <FieldError id="turnstile" message={errors.turnstile} />
      </div>

      {failure && (
        <div
          id="form-failure"
          tabIndex={-1}
          role="alert"
          className="rounded-lg border border-error bg-error-container p-4 text-on-error-container outline-none"
        >
          <p className="text-body-md">
            {failure === 'rate_limited'
              ? 'Hiciste demasiados intentos. Espera un rato e inténtalo de nuevo, o escríbenos por WhatsApp.'
              : failure === 'prices_changed'
                ? 'Los precios cambiaron mientras llenabas el formulario. Revisa el nuevo valor arriba y vuelve a enviar.'
                : failure === 'unavailable'
                  ? 'Los precios se están actualizando. Escríbenos por WhatsApp y te cotizamos enseguida.'
                  : 'No pudimos enviar tu cotización. Revisa tu conexión e inténtalo de nuevo, o escríbenos por WhatsApp.'}
          </p>
          <div className="mt-3">
            <FallbackActions message={whatsapp} />
          </div>
        </div>
      )}

      <button
        type="submit"
        disabled={sending || otherDept}
        aria-busy={sending}
        className="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-primary-container px-6 py-3 text-label-md text-on-primary hover:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:opacity-60 sm:w-auto"
      >
        {sending
          ? 'Enviando...'
          : failure &&
              failure !== 'rate_limited' &&
              failure !== 'prices_changed'
            ? 'Reintentar'
            : 'Enviar cotización'}
      </button>
    </form>
  );
}
