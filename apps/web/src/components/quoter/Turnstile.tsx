'use client';

import { useEffect, useRef, useState } from 'react';

type TurnstileApi = {
  render: (
    el: HTMLElement,
    options: {
      sitekey: string;
      callback: (token: string) => void;
      'expired-callback'?: () => void;
      'error-callback'?: () => void;
    },
  ) => string;
  reset: (widgetId?: string) => void;
  remove: (widgetId?: string) => void;
};

declare global {
  interface Window {
    turnstile?: TurnstileApi;
  }
}

const SCRIPT_SRC =
  'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

let loading: Promise<TurnstileApi> | undefined;

/** Injects the Cloudflare script on demand (never from the layout). */
function loadTurnstile(): Promise<TurnstileApi> {
  if (window.turnstile) return Promise.resolve(window.turnstile);
  loading ??= new Promise<TurnstileApi>((resolve, reject) => {
    const script = document.createElement('script');
    script.src = SCRIPT_SRC;
    script.async = true;
    script.onload = () =>
      window.turnstile
        ? resolve(window.turnstile)
        : reject(new Error('turnstile_missing'));
    script.onerror = () => reject(new Error('turnstile_failed'));
    document.head.appendChild(script);
  }).catch((e) => {
    loading = undefined;
    throw e;
  });
  return loading;
}

type Props = {
  siteKey: string;
  /** Called with a token, or null when it expires or fails. */
  onToken: (token: string | null) => void;
  /** Changing this value resets the widget (tokens are single use). */
  resetKey: number;
};

export function Turnstile({ siteKey, onToken, resetKey }: Props) {
  const box = useRef<HTMLDivElement>(null);
  const widget = useRef<string | undefined>(undefined);
  const api = useRef<TurnstileApi | undefined>(undefined);
  const cb = useRef(onToken);
  cb.current = onToken;
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    let cancelled = false;
    loadTurnstile().then(
      (t) => {
        if (cancelled || !box.current) return;
        api.current = t;
        widget.current = t.render(box.current, {
          sitekey: siteKey,
          callback: (token) => cb.current(token),
          'expired-callback': () => cb.current(null),
          'error-callback': () => cb.current(null),
        });
      },
      () => {
        if (!cancelled) setFailed(true);
      },
    );
    return () => {
      cancelled = true;
      if (widget.current) api.current?.remove(widget.current);
      widget.current = undefined;
    };
  }, [siteKey]);

  // biome-ignore lint/correctness/useExhaustiveDependencies: resetKey is the trigger
  useEffect(() => {
    if (widget.current) {
      cb.current(null);
      api.current?.reset(widget.current);
    }
  }, [resetKey]);

  return (
    <div>
      <div ref={box} data-testid="turnstile" />
      {failed && (
        <p role="alert" className="text-body-sm text-error">
          No pudimos cargar la verificación de seguridad. Revise su conexión y
          recargue la página, o escríbanos por WhatsApp.
        </p>
      )}
    </div>
  );
}
