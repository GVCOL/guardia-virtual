#!/usr/bin/env bash
# shellcheck disable=SC2015 # "A && B || die" is intended
# Output guard for an assembled API deploy dir (<dir>/public and <dir>/app). Used by assemble-api.sh,
# by the build and deploy jobs, and by the tests. Usage: check-api-tree.sh <dir>
set -euo pipefail
d="${1:?Usage: $0 <dir>}"
die() { echo "check-api-tree: $*" >&2; exit 1; }

[ -d "$d/public" ] && [ -d "$d/app" ] || die "missing public/ or app/ in $d"
[ -z "$(find "$d" -type l)" ] || die "symlinks in the tree"
[ -z "$(find "$d" -iname 'config*.php')" ] || die "config*.php in the tree"
[ -z "$(find "$d" \( -iname '*.key' -o -iname '*.age' -o -iname '*.bak' -o -name '*~' -o -iname '*.env' \))" ] || die "key, backup or env file in the tree"
[ -z "$(find "$d" -iname '*.sql' ! -path "$d/app/migrations/*")" ] || die "*.sql outside migrations/"
[ -z "$(find "$d" -name '.*' ! -name . ! -path "$d/public/.htaccess")" ] || die "unexpected dotfiles (only public/.htaccess is allowed)"
for f in public/.htaccess public/quote.php public/app-root.php app/vendor/autoload.php app/rules/cameras.json app/data/antioquia-municipios.json; do
  [ -f "$d/$f" ] || die "missing $f"
done
for f in app/tests app/phpunit.xml app/Containerfile app/bin/dev app/bin/test-db app/bin/dev-serve.php app/vendor/bin/phpunit app/vendor/phpunit; do
  [ ! -e "$d/$f" ] || die "forbidden path: $f"
done
echo "API tree OK"
