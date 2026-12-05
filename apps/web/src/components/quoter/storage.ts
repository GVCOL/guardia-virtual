import { QUERY_KEYS } from './state';

const KEY = 'gv-quoter';

/** Last saved non-personal selection as a query string; '' when unavailable. */
export function loadStoredQuery(): string {
  try {
    const raw = window.localStorage.getItem(KEY);
    if (!raw) return '';
    const data: unknown = JSON.parse(raw);
    if (
      data !== null &&
      typeof data === 'object' &&
      typeof (data as { q?: unknown }).q === 'string'
    )
      return (data as { q: string }).q;
  } catch {
    // Storage disabled or corrupt: start fresh.
  }
  return '';
}

export function saveStoredQuery(query: string): void {
  try {
    const clean = new URLSearchParams();
    for (const [k, v] of new URLSearchParams(query)) {
      if ((QUERY_KEYS as readonly string[]).includes(k)) clean.set(k, v);
    }
    window.localStorage.setItem(
      KEY,
      JSON.stringify({ v: 1, q: clean.toString() }),
    );
  } catch {
    // Quota or disabled storage: the URL still holds the selection.
  }
}
