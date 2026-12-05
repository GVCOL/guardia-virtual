#!/bin/sh
# Verificacion post-despliegue: recorre el sitemap.xml del sitio publicado.
# Uso: verify-site.sh <origen-del-sitio>
#   El argumento debe ser un ORIGEN (https://dominio), sin ruta: si lleva ruta
#   se rechaza (salida 2). Una barra final se ignora.
# Entorno (solo para pruebas locales, el flujo NO los define):
#   ALLOW_HTTP=1             permite http://
#   ALLOW_ORIGIN_MISMATCH=1  el origen distinto en un <loc> solo avisa
# Salida: 0 todo bien; 1 fallo de verificacion; 2 uso o entorno incorrecto.
set -eu

base="${1:-}"
if [ -z "$base" ]; then
  echo "Uso: verify-site.sh <origen-del-sitio>" >&2
  exit 2
fi
base="${base%/}"

command -v curl >/dev/null 2>&1 || { echo "Falta curl" >&2; exit 2; }

proto='=https'
proto_redir='=https'
case "$base" in
  https://*) ;;
  http://*)
    if [ "${ALLOW_HTTP:-}" != "1" ]; then
      echo "Se rechaza $base: solo https (ALLOW_HTTP=1 es solo para pruebas locales)" >&2
      exit 2
    fi
    proto='=http,https'
    proto_redir='=http,https'
    ;;
  *) echo "La URL debe empezar por https://" >&2; exit 2 ;;
esac
case "$base" in
  *://*/*) echo "Se rechaza $base: debe ser un origen sin ruta" >&2; exit 2 ;;
esac

fetch() {
  curl --fail --silent --show-error --globoff --location --max-redirs 5 \
    --proto "$proto" --proto-redir "$proto_redir" --max-time 30 "$1"
}

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT INT TERM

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
# QUOTER_ENABLED=true (as in the build): /cotizar/ is a real page and must be listed.
if [ "${QUOTER_ENABLED:-}" != "true" ] && grep -q '/cotizar/' "$tmp/sitemap.xml"; then
  echo "FALLO: el sitemap contiene /cotizar/" >&2
  fail=1
fi

ctrl="$(printf '\001-\037\177')"
count=0
while IFS= read -r loc; do
  count=$((count + 1))
  # Origen (esquema + host) y ruta del <loc>; la ruta se reescribe sobre $base.
  origin="$(printf '%s' "$loc" | sed -n 's#^\([a-zA-Z][a-zA-Z]*://[^/]*\).*#\1#p')"
  path="$(printf '%s' "$loc" | sed 's#^[a-zA-Z][a-zA-Z]*://[^/]*##')"
  case "$path" in
    /*) ;;
    *) echo "FALLO: <loc> con ruta invalida (no empieza por /): $loc" >&2; fail=1; continue ;;
  esac
  if printf '%s' "$path" | grep -q "[[:space:]$ctrl\\\\]"; then
    echo "FALLO: <loc> con espacios, caracteres de control o barra invertida: $loc" >&2
    fail=1
    continue
  fi
  if [ "${origin%/}" != "$base" ]; then
    if [ "${ALLOW_ORIGIN_MISMATCH:-}" = "1" ]; then
      echo "AVISO: origen del sitemap ($origin) distinto de $base" >&2
    else
      echo "FALLO: origen del sitemap ($origin) distinto de $base: NEXT_PUBLIC_SITE_URL y SITE_URL deben ser iguales" >&2
      fail=1
      continue
    fi
  fi
  url="$base$path"
  if ! fetch "$url" >"$tmp/body" 2>"$tmp/err"; then
    echo "FALLO: $url no devolvio 200: $(cat "$tmp/err")" >&2
    fail=1
    continue
  fi
  if [ ! -s "$tmp/body" ]; then
    echo "FALLO: $url devolvio un cuerpo vacio" >&2
    fail=1
    continue
  fi
  if ! grep -qi '<html' "$tmp/body"; then
    echo "FALLO: $url no parece una pagina HTML (sin <html)" >&2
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
