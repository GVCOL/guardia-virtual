#!/usr/bin/env bash
# shellcheck disable=SC2016,SC2015,SC2034 # los check() usan cadenas con eval a proposito
# Prueba de ops/deploy/assemble-api.sh y ops/deploy/check-api-deploy-env.sh con un arbol falso.
# Uso: ops/deploy/test/assemble-api.test.sh
set -uo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
assemble="$here/../assemble-api.sh"
guard="$here/../check-api-deploy-env.sh"
tree="$here/../check-api-tree.sh"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fails=0
ok() { echo "ok   - $1"; }
bad() { echo "FAIL - $1"; fails=$((fails + 1)); }
check() { if eval "$2"; then ok "$1"; else bad "$1"; fi; }

# --- arbol falso de origen ---
api="$work/api"; pricing="$work/pricing"
mkdir -p "$api/public/admin" "$api/src/Http" "$api/templates" "$api/migrations" "$api/bin" "$api/tests" \
  "$api/vendor/bin" "$api/vendor/phpmailer/phpmailer/src" "$api/rules" "$api/data" "$pricing/rules" "$pricing/data"
echo '<?php // quote' > "$api/public/quote.php"
echo '<?php // prices' > "$api/public/prices.php"
echo 'Options -Indexes' > "$api/public/.htaccess"
echo '<?php // admin' > "$api/public/admin/index.php"
echo 'Options -Indexes' > "$api/public/admin/.htaccess"
echo 'body{}' > "$api/public/admin/admin.css"
echo png > "$api/public/admin/logo.png"
echo '<?php // src' > "$api/src/Http/A.php"
# Real classes named Config*.php must pass the config*.php guard (it is case-sensitive).
echo '<?php // class' > "$api/src/Config.php"; echo '<?php // class' > "$api/src/ConfigException.php"
echo 'tpl' > "$api/templates/a.php"
echo 'select 1;' > "$api/migrations/001_a.sql"
for f in migrate.php purge.php backup-dump.php dump-sql.php create-admin.php subject-request.php dev-serve.php dev test-db; do echo x > "$api/bin/$f"; done
echo '<?php // test' > "$api/tests/ATest.php"
echo '<?php // config' > "$api/config.example.php"
echo x > "$api/Containerfile"; echo x > "$api/phpunit.xml"; echo x > "$api/.phpunit.result.cache"
echo '{}' > "$api/composer.json"; echo '{}' > "$api/composer.lock"
echo '<?php // autoload' > "$api/vendor/autoload.php"
echo '<?php // pm' > "$api/vendor/phpmailer/phpmailer/src/PHPMailer.php"
echo 'x' > "$api/vendor/phpmailer/phpmailer/.gitignore"
echo '{"stale":true}' > "$api/rules/cameras.json"
echo '{"cameras":"from-pricing"}' > "$pricing/rules/cameras.json"
echo '["from-pricing"]' > "$pricing/data/antioquia-municipios.json"

out="$work/out"
"$assemble" "$api" "$pricing" "$out" "../../guardia-app" > "$work/asm.log" 2>&1
check "assemble produced the public tree" '[ -f "$out/public/quote.php" ]'
pub="$out/public"; app="$out/app"

for f in quote.php prices.php .htaccess app-root.php admin/index.php admin/.htaccess admin/admin.css admin/logo.png; do check "public has $f" '[ -f "$pub/$f" ]'; done
for f in src/Http/A.php vendor/autoload.php vendor/phpmailer/phpmailer/src/PHPMailer.php templates/a.php \
  migrations/001_a.sql bin/migrate.php bin/purge.php bin/backup-dump.php bin/dump-sql.php bin/create-admin.php bin/subject-request.php \
  rules/cameras.json data/antioquia-municipios.json composer.json composer.lock; do
  check "app has $f" '[ -f "$app/$f" ]'
done
check "app-root.php returns the relative path" 'grep -q "return __DIR__ . '"'"'/../../guardia-app'"'"';" "$pub/app-root.php"'
check "rules come from the pricing package" 'grep -q from-pricing "$app/rules/cameras.json"'
check "municipios come from the pricing package" 'grep -q from-pricing "$app/data/antioquia-municipios.json"'

for f in tests phpunit.xml .phpunit.result.cache config.php config.example.php Containerfile bin/dev bin/test-db bin/dev-serve.php vendor/bin/phpunit; do
  check "app lacks $f" '[ ! -e "$app/$f" ]'
  check "public lacks $f" '[ ! -e "$pub/$f" ]'
done
check "keeps the Config classes" '[ -f "$app/src/Config.php" ] && [ -f "$app/src/ConfigException.php" ]'
check "no config.php anywhere" '[ -z "$(find "$out" -name config.php)" ]'
check "no dotfiles except the two .htaccess" '[ -z "$(find "$out" -name ".*" ! -name . ! -path "$pub/.htaccess" ! -path "$pub/admin/.htaccess")" ]'
check "admin has no app-root.php" '[ ! -e "$pub/admin/app-root.php" ]'
check "no symlinks" '[ -z "$(find "$out" -type l)" ]'
check "no group/world writable" '[ -z "$(find "$out" -perm /022)" ]'
check "files 644 and dirs 755" '[ -z "$(find "$out" -type f ! -perm 644)" ] && [ -z "$(find "$out" -type d ! -perm 755)" ]'

# --- negativos del ensamblado ---
fails_with() { # nombre, comando que debe fallar
  if eval "$2" > /dev/null 2>&1; then bad "$1"; else ok "$1"; fi
}
fails_with "rejects app-relative path with spaces" '"$assemble" "$api" "$pricing" "$work/o1" "../my app"'
fails_with "rejects app-relative path with shell metacharacters" '"$assemble" "$api" "$pricing" "$work/o2" "../a;rm"'
fails_with "rejects .. in the middle" '"$assemble" "$api" "$pricing" "$work/o3" "../a/../b"'
fails_with "rejects absolute app-relative path" '"$assemble" "$api" "$pricing" "$work/o4" "/etc"'
fails_with "rejects empty app-relative path" '"$assemble" "$api" "$pricing" "$work/o5" ""'
fails_with "rejects non-empty output dir" 'mkdir -p "$work/o6" && touch "$work/o6/x" && "$assemble" "$api" "$pricing" "$work/o6" "../../a"'
echo x > "$api/vendor/bin/phpunit"
fails_with "rejects dev packages (vendor/bin/phpunit)" '"$assemble" "$api" "$pricing" "$work/o7" "../../a"'
rm "$api/vendor/bin/phpunit"
echo x > "$api/public/config.php"
fails_with "rejects config.php in the public source" '"$assemble" "$api" "$pricing" "$work/o8" "../../a"'
rm "$api/public/config.php"
ln -s /etc/passwd "$api/src/link"
fails_with "rejects symlinks in the source" '"$assemble" "$api" "$pricing" "$work/o9" "../../a"'
rm "$api/src/link"
echo x > "$api/public/app-root.php"
fails_with "rejects a committed app-root.php" '"$assemble" "$api" "$pricing" "$work/o10" "../../a"'
rm "$api/public/app-root.php"
rm "$api/public/admin/index.php"
fails_with "rejects a source without admin/index.php" '"$assemble" "$api" "$pricing" "$work/o11" "../../a"'
echo '<?php // admin' > "$api/public/admin/index.php"


# --- guardia de salida, sola, sobre una copia del arbol ensamblado ---
check "tree guard accepts the assembled tree" '"$tree" "$out" > /dev/null'
inject() { # nombre, comando que modifica la copia; la guardia debe fallar
  rm -rf "$work/t"; cp -a "$out" "$work/t"; eval "$2"
  if "$tree" "$work/t" > /dev/null 2>&1; then bad "tree guard rejects $1"; else ok "tree guard rejects $1"; fi
}
inject "config.php in app" 'touch "$work/t/app/vendor/config.php"'
inject "Config.PHP (case-insensitive)" 'touch "$work/t/app/src/Config.PHP"'
inject "config.local.php" 'touch "$work/t/public/config.local.php"'
inject "a .key file" 'touch "$work/t/app/vendor/secret.key"'
inject "a .age file" 'touch "$work/t/app/x.age"'
inject "a .bak file" 'touch "$work/t/app/x.bak"'
inject "a backup~ file" 'touch "$work/t/app/x~"'
inject "a .env file" 'touch "$work/t/app/prod.env"'
inject "a .sql outside migrations" 'touch "$work/t/app/dump.sql"'
inject "a symlink in vendor" 'ln -s /etc/passwd "$work/t/app/vendor/l"'
inject "a dotfile in vendor" 'touch "$work/t/app/vendor/.gitignore"'
inject "a .git directory" 'mkdir "$work/t/app/.git"'
inject "vendor/bin/phpunit" 'touch "$work/t/app/vendor/bin/phpunit"'
inject "missing app-root.php" 'rm "$work/t/public/app-root.php"'
inject "missing admin/.htaccess" 'rm "$work/t/public/admin/.htaccess"'
inject "missing admin/index.php" 'rm "$work/t/public/admin/index.php"'
inject "missing bin/create-admin.php" 'rm "$work/t/app/bin/create-admin.php"'
inject "missing bin/subject-request.php" 'rm "$work/t/app/bin/subject-request.php"'
inject "a dotfile in public/admin" 'touch "$work/t/public/admin/.user.ini"'
inject "app-root.php in public/admin" 'touch "$work/t/public/admin/app-root.php"'
check "tree guard allows .sql in migrations" 'rm -rf "$work/t"; cp -a "$out" "$work/t"; touch "$work/t/app/migrations/002_b.sql"; "$tree" "$work/t" > /dev/null'

# --- guardia de variables ---
run_guard() { # PUBLIC APP REL WEB
  DEPLOY_API_PUBLIC_DIR="$1" DEPLOY_API_APP_DIR="$2" DEPLOY_API_APP_RELATIVE_PATH="$3" DEPLOY_WEB_DIR="$4" "$guard"
}
check "guard accepts the documented layout" 'run_guard public_html/api/ guardia-app/ ../../guardia-app public_html/'
fails_with "guard: missing public dir" 'run_guard "" guardia-app/ ../../guardia-app public_html/'
fails_with "guard: missing app dir" 'run_guard public_html/api/ "" ../../guardia-app public_html/'
fails_with "guard: missing web dir" 'run_guard public_html/api/ guardia-app/ ../../guardia-app ""'
fails_with "guard: public dir without trailing slash" 'run_guard public_html/api guardia-app/ ../../guardia-app public_html/'
fails_with "guard: app dir without trailing slash" 'run_guard public_html/api/ guardia-app ../../guardia-app public_html/'
fails_with "guard: same dir" 'run_guard public_html/api/ public_html/api/ ../../guardia-app public_html/'
fails_with "guard: app dir equals web dir" 'run_guard public_html/api/ public_html/ ../ public_html/'
fails_with "guard: app dir inside web dir" 'run_guard public_html/api/ public_html/guardia-app/ ../guardia-app public_html/'
fails_with "guard: app dir contains web dir" 'run_guard home/public_html/api/ home/ ../../ home/public_html/'
fails_with "guard: public dir outside web dir" 'run_guard other/api/ guardia-app/ ../../guardia-app public_html/'
fails_with "guard: public dir equals web dir" 'run_guard public_html/ guardia-app/ ../guardia-app public_html/'
fails_with "guard: app dir is a prefix of the public dir" 'run_guard guardia-app/public/ guardia-app/ ../ guardia-app/'
fails_with "guard: relative path does not point to the app dir" 'run_guard public_html/api/ guardia-app/ ../guardia-app public_html/'
fails_with "guard: absolute dir" 'run_guard /public_html/api/ guardia-app/ ../../guardia-app /public_html/'
fails_with "guard: dir with .." 'run_guard public_html/../api/ guardia-app/ ../guardia-app public_html/'
fails_with "guard: dir with spaces" 'run_guard "public html/api/" guardia-app/ ../../guardia-app "public html/"'

echo
if [ "$fails" -eq 0 ]; then echo "All checks passed"; else echo "$fails check(s) failed"; exit 1; fi
