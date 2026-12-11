'use client';

import { useEffect, useRef, useState } from 'react';
import { type ReviewPayload, submitReview } from '../../lib/api';
import { POLICY_PATH, POLICY_VERSION } from '../../lib/policy';
import { siteConfig } from '../../lib/site';
import { Turnstile } from '../quoter/Turnstile';
import { Star } from '../ui/Stars';

const MAX_TEXT = 400;
const categories: { value: ReviewPayload['category']; label: string }[] = [
  { value: 'hogar', label: 'Hogar' },
  { value: 'negocios', label: 'Negocio' },
  { value: 'constructoras', label: 'Edificio o conjunto' },
];

const field =
  'mt-1 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-on-surface focus-visible:outline-2 focus-visible:outline-primary';
const link = 'text-primary underline underline-offset-2';

type Failure = 'rate_limited' | 'network' | 'timeout' | 'error' | null;

export function ReviewEntry() {
  const dialog = useRef<HTMLDialogElement>(null);
  const [open, setOpen] = useState(false);
  const [done, setDone] = useState(false);
  const [sending, setSending] = useState(false);
  const [failure, setFailure] = useState<Failure>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [token, setToken] = useState<string | null>(null);
  const [resetKey, setResetKey] = useState(0);
  const [rating, setRating] = useState(0);
  const [text, setText] = useState('');
  const siteKey = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY;

  useEffect(() => {
    const d = dialog.current;
    if (!d) return;
    if (open && !d.open) d.showModal();
    if (!open && d.open) d.close();
  }, [open]);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (sending) return;
    const f = new FormData(e.currentTarget);
    const local: Record<string, string> = {};
    if (rating < 1) local.rating = 'Seleccione una calificación';
    if (f.get('consent') !== 'on')
      local.consent = 'Debe autorizar la publicación de su reseña';
    if (!token) local.turnstileToken = 'Espere a que termine la verificación';
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    setSending(true);
    setFailure(null);
    const res = await submitReview({
      author: String(f.get('author') ?? '').trim(),
      detail: String(f.get('detail') ?? '').trim(),
      category: String(f.get('category')) as ReviewPayload['category'],
      rating,
      text: text.trim(),
      consent: { accepted: true, policyVersion: POLICY_VERSION },
      turnstileToken: token as string,
      website: String(f.get('website') ?? ''),
    });
    setSending(false);
    if (res.status === 'ok') {
      setDone(true);
      return;
    }
    setResetKey((k) => k + 1); // the Turnstile token is single use
    if (res.status === 'invalid') setErrors(res.errors);
    else setFailure(res.status);
  }

  function close() {
    setOpen(false);
    if (done) {
      setDone(false);
      setRating(0);
      setText('');
    }
  }

  return (
    <div className="mx-auto max-w-6xl px-margin pb-16 text-center md:px-margin-desktop">
      <div className="border-t border-outline-variant pt-10">
        <div>
          <h2 className="text-headline-sm text-on-surface">
            ¿Ya instalamos en su espacio?
          </h2>
          <p className="mt-1 text-body-md text-on-surface-variant">
            Cuéntenos cómo le fue. Publicamos su reseña después de revisarla.
          </p>
        </div>
        <button
          type="button"
          onClick={() => setOpen(true)}
          className="mt-6 inline-flex min-h-11 items-center justify-center rounded-full bg-primary-container px-6 py-3 text-label-md text-on-primary hover:bg-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
          Deje su reseña
        </button>

        <dialog
          ref={dialog}
          onClose={() => setOpen(false)}
          aria-labelledby="review-title"
          className="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-lg bg-surface-container-lowest p-6 text-on-surface backdrop:bg-black/50"
        >
          {done ? (
            <div role="status">
              <h2 id="review-title" className="text-headline-sm">
                Gracias por su reseña
              </h2>
              <p className="mt-2 text-body-md text-on-surface-variant">
                La recibimos. La publicaremos en el sitio después de revisarla.
              </p>
              <button
                type="button"
                onClick={close}
                className="mt-6 rounded-full bg-primary-container px-6 py-3 text-label-md text-on-primary"
              >
                Cerrar
              </button>
            </div>
          ) : (
            <form
              onSubmit={onSubmit}
              noValidate
              className="space-y-4 text-left"
            >
              <div>
                <h2 id="review-title" className="text-headline-sm">
                  Cuéntenos su experiencia
                </h2>
                <p className="text-body-md text-on-surface-variant">
                  La publicaremos después de revisarla.
                </p>
              </div>
              <label className="block text-label-md">
                Nombre (no se publica)
                <input
                  name="author"
                  required
                  maxLength={120}
                  autoComplete="name"
                  className={field}
                  aria-invalid={errors.author ? true : undefined}
                />
                {errors.author && (
                  <span role="alert" className="text-body-sm text-error">
                    {errors.author}
                  </span>
                )}
              </label>
              <label className="block text-label-md">
                Municipio (opcional, se publica)
                <input name="detail" maxLength={120} className={field} />
                {errors.detail && (
                  <span role="alert" className="text-body-sm text-error">
                    {errors.detail}
                  </span>
                )}
              </label>
              <label className="block text-label-md">
                ¿Qué instalamos?
                <select name="category" defaultValue="hogar" className={field}>
                  {categories.map((c) => (
                    <option key={c.value} value={c.value}>
                      {c.label}
                    </option>
                  ))}
                </select>
              </label>
              <fieldset>
                <legend className="text-label-md">Calificación</legend>
                <div className="mt-1 flex gap-1">
                  {[1, 2, 3, 4, 5].map((n) => (
                    <label key={n} className="cursor-pointer p-1">
                      <input
                        type="radio"
                        name="rating"
                        value={n}
                        checked={rating === n}
                        onChange={() => setRating(n)}
                        className="sr-only"
                      />
                      <span className="sr-only">
                        {n} {n === 1 ? 'estrella' : 'estrellas'}
                      </span>
                      <span className="text-primary-container">
                        <Star filled={n <= rating} size={28} />
                      </span>
                    </label>
                  ))}
                </div>
                {errors.rating && (
                  <span role="alert" className="text-body-sm text-error">
                    {errors.rating}
                  </span>
                )}
              </fieldset>
              <label className="block text-label-md">
                Su reseña
                <textarea
                  name="text"
                  required
                  rows={4}
                  maxLength={MAX_TEXT}
                  value={text}
                  onChange={(e) => setText(e.target.value)}
                  className={field}
                  aria-invalid={errors.text ? true : undefined}
                />
                <span className="text-body-sm text-on-surface-variant">
                  {text.length} / {MAX_TEXT}
                </span>
                {errors.text && (
                  <span role="alert" className="block text-body-sm text-error">
                    {errors.text}
                  </span>
                )}
              </label>
              <p
                data-testid="review-privacy-notice"
                className="text-body-sm text-on-surface-variant"
              >
                {siteConfig.name} es responsable de sus datos. Usamos su nombre
                solo para verificar la reseña y no lo publicamos. Si la
                aprobamos, se publica sin su nombre hasta que pida retirarla; si
                no, la eliminamos. Los datos se guardan en un servidor en
                Alemania. Responder es voluntario y no pedimos datos sensibles.
                Puede consultar, corregir o suprimir sus datos y revocar su
                autorización{' '}
                {siteConfig.email
                  ? `escribiendo a ${siteConfig.email}`
                  : 'escribiéndonos'}
                .
              </p>
              <div>
                <div className="flex items-start gap-3">
                  <input
                    id="review-consent"
                    name="consent"
                    type="checkbox"
                    className="mt-1 size-5 shrink-0 accent-primary"
                  />
                  <label htmlFor="review-consent" className="text-body-md">
                    Autorizo publicar mi reseña en este sitio sin mi nombre, y
                    el tratamiento de mis datos según la{' '}
                    <a href={POLICY_PATH} className={link}>
                      política de datos
                    </a>
                    .
                  </label>
                </div>
                {errors.consent && (
                  <span role="alert" className="text-body-sm text-error">
                    {errors.consent}
                  </span>
                )}
              </div>
              {/* Honeypot: off-screen, hidden from assistive tech. */}
              <div
                aria-hidden="true"
                className="pointer-events-none absolute -left-[9999px] h-px w-px overflow-hidden"
              >
                <input name="website" tabIndex={-1} autoComplete="off" />
              </div>
              {siteKey ? (
                <div>
                  <Turnstile
                    siteKey={siteKey}
                    onToken={setToken}
                    resetKey={resetKey}
                  />
                  {errors.turnstileToken && (
                    <span role="alert" className="text-body-sm text-error">
                      {errors.turnstileToken}
                    </span>
                  )}
                </div>
              ) : (
                <p role="alert" className="text-body-sm text-error">
                  El formulario no está disponible por ahora.
                </p>
              )}
              {failure && (
                <p role="alert" className="text-body-md text-error">
                  {failure === 'rate_limited'
                    ? 'Hizo demasiados intentos. Inténtelo más tarde.'
                    : 'No pudimos enviar su reseña. Revise su conexión e inténtelo de nuevo.'}
                </p>
              )}
              <div className="flex flex-wrap items-center gap-4">
                <button
                  type="submit"
                  disabled={sending || !siteKey}
                  aria-busy={sending}
                  className="inline-flex min-h-11 items-center justify-center rounded-full bg-primary-container px-6 py-3 text-label-md text-on-primary hover:bg-primary disabled:opacity-60"
                >
                  {sending ? 'Enviando...' : 'Enviar reseña'}
                </button>
                <button
                  type="button"
                  onClick={close}
                  className="text-label-md text-on-surface-variant underline underline-offset-2"
                >
                  Cancelar
                </button>
              </div>
            </form>
          )}
        </dialog>
      </div>
    </div>
  );
}
