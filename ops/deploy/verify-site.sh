#!/bin/sh
# Verificacion post-despliegue: recorre el sitemap.xml del sitio publicado.
# Uso: verify-site.sh <url-del-sitio>   (ALLOW_HTTP=1 permite http:// solo para pruebas locales)
set -eu

base="${1:-}"
if [ -z "$base" ]; then
  echo "Uso: verify-site.sh <url-del-sitio>" >&2
  exit 2
fi
base="${base%/}"

command -v curl >/dev/null 2>&1 || { echo "Falta curl" >&2; exit 2; }

proto='=https'
case "$base" in
  https://*) ;;
  http://*)
    if [ "${ALLOW_HTTP:-}" != "1" ]; then
      echo "Se rechaza $base: solo https (ALLOW_HTTP=1 es solo para pruebas locales)" >&2
      exit 2
    fi
    proto='=http,https'
    ;;
  *) echo "La URL debe empezar por https://" >&2; exit 2 ;;
esac

fetch() {
  curl --fail --silent --show-error --location --max-redirs 5 --proto "$proto" --max-time 30 "$1"
}

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

if ! fetch "$base/sitemap.xml" >"$tmp/sitemap.xml"; then
  echo "FALLO: no se pudo descargar $base/sitemap.xml" >&2
  exit 1
fi

grep -o '<loc>[^<]*</loc>' "$tmp/sitemap.xml" | sed 's#<loc>\(.*\)</loc>#\1#' >"$tmp/locs" || true
if [ ! -s "$tmp/locs" ]; then
  echo "FALLO: el sitemap no tiene ningun <loc> (falta NEXT_PUBLIC_SITE_URL en el build?)" >&2
  exit 1
fi

fail=0
if grep -q 'sin-productos' "$tmp/sitemap.xml"; then
  echo "FALLO: el sitemap contiene sin-productos" >&2
  fail=1
fi
if grep -q '/cotizar/' "$tmp/sitemap.xml"; then
  echo "FALLO: el sitemap contiene /cotizar/" >&2
  fail=1
fi

count=0
while IFS= read -r loc; do
  # Se reescribe el origen al host indicado en la linea de comandos.
  path="$(printf '%s' "$loc" | sed 's#^[a-zA-Z][a-zA-Z]*://[^/]*##')"
  url="$base$path"
  count=$((count + 1))
  if ! fetch "$url" >"$tmp/body" 2>"$tmp/err"; then
    echo "FALLO: $url no devolvio 200: $(cat "$tmp/err")" >&2
    fail=1
    continue
  fi
  if grep -q '{{' "$tmp/body"; then
    echo "FALLO: $url contiene {{ (marcador pendiente)" >&2
    fail=1
    continue
  fi
  echo "OK $url"
done <"$tmp/locs"

if [ "$fail" -ne 0 ]; then
  echo "Verificacion FALLIDA ($count URLs revisadas)" >&2
  exit 1
fi
echo "Verificacion OK: $count URLs sin errores"
