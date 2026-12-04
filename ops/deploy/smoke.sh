#!/usr/bin/env bash
# Post-deploy smoke test. Usage: smoke.sh <url>
set -euo pipefail

url="${1:-}"
if [ -z "$url" ]; then
  echo "Usage: smoke.sh <url>" >&2
  exit 2
fi
url="${url%/}"

status() {
  curl --silent --show-error --head --location --proto '=http,https' --proto-redir '=https' \
    --max-time 20 --output /dev/null --write-out '%{http_code}' "$1"
}

home="$(status "$url/")" || { echo "Smoke test failed: cannot reach $url/" >&2; exit 1; }
if [ "$home" != "200" ]; then
  echo "Smoke test failed: $url/ returned HTTP $home (expected 200)" >&2
  exit 1
fi

missing="$(status "$url/__smoke-unknown-route__")" || { echo "Smoke test failed: cannot reach unknown route" >&2; exit 1; }
if [ "$missing" != "404" ]; then
  echo "Smoke test failed: unknown route returned HTTP $missing (expected 404)" >&2
  exit 1
fi

echo "Smoke test OK: $url/ is 200 and unknown route is 404"
