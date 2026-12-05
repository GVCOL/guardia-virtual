#!/usr/bin/env bash
# shellcheck disable=SC2016,SC2034,SC2012,SC2015 # los check() usan cadenas con eval a proposito
# Prueba de backup.sh con binarios falsos (mysqldump, age, rclone) y un "remoto" que es una carpeta.
# Uso: ops/backup/test/backup.test.sh
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
script="$here/../backup.sh"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fails=0
ok() { echo "ok   - $1"; }
bad() { echo "FAIL - $1"; fails=$((fails + 1)); }
check() { if eval "$2"; then ok "$1"; else bad "$1"; fi; }

bin="$work/bin"; mkdir -p "$bin"
calls="$work/calls.log"
cat > "$bin/mysqldump" <<'S'
#!/usr/bin/env bash
echo "mysqldump $*" >> "$CALLS"
echo "-- PLAINTEXT-MARKER-ana@example.com"
echo "INSERT INTO quotes VALUES ('x');"
[ "${FAKE_DUMP_FAIL:-0}" = 1 ] && exit 3
exit 0
S
cat > "$bin/age" <<'S'
#!/usr/bin/env bash
echo "age $*" >> "$CALLS"
out=""; while [ $# -gt 0 ]; do [ "$1" = "-o" ] && out="$2"; shift; done
{ if [ "${FAKE_AGE_BADHEADER:-0}" = 1 ]; then echo "garbage"; else echo "age-encryption.org/v1"; fi; base64; } > "$out"
S
cat > "$bin/rclone" <<'S'
#!/usr/bin/env bash
echo "rclone $*" >> "$CALLS"
case "$1" in
  lsf)
    if [ "$2" != "--format" ] && [ "${FAKE_LSF_FAIL:-0}" = 1 ]; then echo "boom" >&2; exit 1; fi
    if [ "$2" = "--format" ]; then dir="${7}"; for f in $(ls -1 "$dir" 2>/dev/null); do echo "$(stat -c %s "$dir/$f");$f"; done
    else ls -1 "$2" 2>/dev/null || true; fi ;;
  copyto) [ "$2" = "--immutable" ] || exit 9; [ -e "$4" ] && { echo "exists" >&2; exit 1; }; mkdir -p "$(dirname "$4")"; cp "$3" "$4"
    [ "${FAKE_COPY_TRUNC:-0}" = 1 ] && truncate -s 3 "$4"; exit 0 ;;
  deletefile) rm -f "$2" ;;
  *) exit 9 ;;
esac
S
chmod +x "$bin"/*

run() { # args... ; env prepared by caller
  PATH="$bin:$PATH" CALLS="$calls" "$script" "$@"
}
fresh() {
  rm -rf "$work/remote" "$work/stage"; mkdir -p "$work/remote/daily" "$work/remote/monthly"; : > "$calls"
  export BACKUP_DB_HOST=db.example.invalid BACKUP_DB_NAME=appdb BACKUP_DB_USER=ro
  export BACKUP_AGE_RECIPIENT=age1testpublickeyonly BACKUP_RCLONE_REMOTE="$work/remote" BACKUP_DIR="$work/stage"
  export MYSQL_PWD=SECRET-DB-PASSWORD-123
  unset BACKUP_NOW FAKE_DUMP_FAIL FAKE_AGE_BADHEADER FAKE_LSF_FAIL FAKE_COPY_TRUNC BACKUP_STATUS_FILE || true
}

# 1. Missing variables: names only, never values
fresh; unset BACKUP_DB_NAME BACKUP_RCLONE_REMOTE
out="$(run 2>&1 || true)"
check "missing vars are named" '[[ "$out" == *BACKUP_DB_NAME* && "$out" == *BACKUP_RCLONE_REMOTE* ]]'
check "no value leaked on missing vars" '[[ "$out" != *SECRET-DB-PASSWORD-123* && "$out" != *age1testpublickeyonly* ]]'
check "nothing executed on missing vars" '[ ! -s "$calls" ]'
fresh; unset MYSQL_PWD
out="$(run 2>&1 || true)"
check "password source required" '[[ "$out" == *MYSQL_PWD* ]]'

# 2. Normal run on the 1st: daily + monthly, order and flags
fresh; export BACKUP_NOW=20261201T030000Z
for d in $(seq 1 31); do touch "$work/remote/daily/guardia-202610$(printf %02d "$d")T030000Z.sql.age"; done
touch "$work/remote/daily/guardia-20260101T000000Z.sql.age.bak" "$work/remote/daily/notes.txt" "$work/remote/other.sql.age"
for m in $(seq 1 12); do touch "$work/remote/monthly/guardia-2025$(printf %02d "$m")01T030000Z.sql.age"; done
touch -d '2030-01-01' "$work/remote/daily/guardia-20261001T030000Z.sql.age" # newest mtime, oldest name
out="$(run 2>&1)"; rc=$?
check "exit 0" '[ "$rc" -eq 0 ]'
check "uploaded daily" '[ -f "$work/remote/daily/guardia-20261201T030000Z.sql.age" ]'
check "uploaded monthly on day 1" '[ -f "$work/remote/monthly/guardia-20261201T030000Z.sql.age" ]'
check "daily kept = 30" '[ "$(ls "$work/remote/daily" | grep -cE "^guardia-[0-9]{8}T[0-9]{6}Z\.sql\.age$")" -eq 30 ]'
check "oldest daily by NAME removed despite newest mtime" '[ ! -e "$work/remote/daily/guardia-20261001T030000Z.sql.age" ] && [ ! -e "$work/remote/daily/guardia-20261002T030000Z.sql.age" ]'
check "monthly kept = 12" '[ "$(ls "$work/remote/monthly" | wc -l)" -eq 12 ] && [ ! -e "$work/remote/monthly/guardia-20250101T030000Z.sql.age" ]'
check "unrelated objects untouched" '[ -f "$work/remote/daily/notes.txt" ] && [ -f "$work/remote/daily/guardia-20260101T000000Z.sql.age.bak" ] && [ -f "$work/remote/other.sql.age" ]'
check "command order: dump+encrypt pipe first, then upload, list, delete" '[ "$(head -2 "$calls" | cut -d" " -f1 | sort | tr "\n" " ")" = "age mysqldump " ] && [ "$(sed -n 3p "$calls" | cut -d" " -f1-2)" = "rclone copyto" ] && grep -n "^rclone lsf" "$calls" | head -1 | grep -qv "^[12]:"'
check "dump flags" 'grep -q -- "--single-transaction --no-tablespaces --routines=false" "$calls" && grep -q -- "--routines=false appdb$" "$calls" && ! grep -q -- "--databases" "$calls"'
check "age uses recipient flag" 'grep -q -- "^age -r age1testpublickeyonly -o " "$calls"'
check "copyto is immutable" 'grep -q "^rclone copyto --immutable" "$calls"'
check "deletes only exact-pattern names" '! grep "^rclone deletefile" "$calls" | grep -qE "notes|\.bak|other"'
check "password never on any command line" '! grep -q SECRET-DB-PASSWORD "$calls" && [[ "$out" != *SECRET-DB-PASSWORD* ]]'
check "local dump removed, only heartbeat left" '[ "$(ls -A "$work/stage")" = backup.status ]'
check "heartbeat has ISO time and name, mode 600" 'grep -qE "^ok [0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9:]{8}Z guardia-20261201T030000Z.sql.age$" "$work/stage/backup.status" && [ "$(stat -c %a "$work/stage/backup.status")" = 600 ]'
check "staging dir is 0700" '[ "$(stat -c %a "$work/stage")" = 700 ]'
check "no plaintext on disk anywhere" '! grep -rq PLAINTEXT-MARKER "$work/remote" "$work/stage"'
check "uploaded object is age output" 'head -1 "$work/remote/daily/guardia-20261201T030000Z.sql.age" | grep -q "^age-encryption.org/v1$"'

# 3. Not the 1st: no monthly copy
fresh; export BACKUP_NOW=20261215T030000Z
run >/dev/null 2>&1
check "no monthly copy on other days" '[ -z "$(ls -A "$work/remote/monthly")" ] && [ -f "$work/remote/daily/guardia-20261215T030000Z.sql.age" ]'

# 4. Second run same timestamp: immutable refuses to overwrite
if run >/dev/null 2>&1; then bad "immutable refuses overwrite"; else ok "immutable refuses overwrite"; fi

# 5. Dry run: truly side-effect free
fresh; export BACKUP_NOW=20261201T030000Z
for d in $(seq 1 31); do touch "$work/remote/daily/guardia-202610$(printf %02d "$d")T030000Z.sql.age"; done
before="$(ls -R "$work/remote" | md5sum)"
out="$(run --dry-run 2>&1)"
check "dry-run leaves remote intact" '[ "$(ls -R "$work/remote" | md5sum)" = "$before" ]'
check "dry-run reports plan" '[[ "$out" == *"subiria a daily/"* && "$out" == *"(dry-run) borraria daily/guardia-20261001T030000Z.sql.age"* ]]'
check "dry-run never dumps, encrypts, copies or deletes" '! grep -qE "^(mysqldump|age|rclone copyto|rclone deletefile)" "$calls"'
check "dry-run creates no directory or file" '[ ! -e "$work/stage" ]'

# 5b. Rotation listing failure is loud and deletes nothing
fresh; export BACKUP_NOW=20261215T030000Z FAKE_LSF_FAIL=1
for d in $(seq 1 31); do touch "$work/remote/daily/guardia-202610$(printf %02d "$d")T030000Z.sql.age"; done
before="$(ls -R "$work/remote" | md5sum)"
if out="$(run 2>&1)"; then bad "lsf failure aborts"; else ok "lsf failure aborts"; fi
check "lsf failure deletes nothing, shows rclone stderr, names step and local file" '! grep -q "^rclone deletefile" "$calls" && [[ "$out" == *boom* && "$out" == *lsf* && "$out" == *"$work/stage/guardia-20261215T030000Z.sql.age"* && -f "$work/stage/guardia-20261215T030000Z.sql.age" ]]'
check "no heartbeat after failure" '[ ! -e "$work/stage/backup.status" ]'

# 5c. Truncated upload is detected
fresh; export BACKUP_NOW=20261215T030000Z FAKE_COPY_TRUNC=1
if out="$(run 2>&1)"; then bad "size mismatch aborts"; else ok "size mismatch aborts"; fi
check "size mismatch names the kept local file" '[[ "$out" == *"$work/stage/guardia-20261215T030000Z.sql.age"* && -f "$work/stage/guardia-20261215T030000Z.sql.age" ]]'
check "no heartbeat after size mismatch" '[ ! -e "$work/stage/backup.status" ]'

# 5d. Custom heartbeat path
fresh; export BACKUP_NOW=20261215T030000Z BACKUP_STATUS_FILE="$work/hb/backup.status"; mkdir -p "$work/hb"
run >/dev/null 2>&1
check "BACKUP_STATUS_FILE honoured" '[ -f "$work/hb/backup.status" ]'

# 6. Failures abort and leave nothing behind
fresh; export FAKE_DUMP_FAIL=1
if run >/dev/null 2>&1; then bad "dump failure aborts"; else ok "dump failure aborts"; fi
check "no upload after dump failure" '! grep -q "^rclone copyto" "$calls" && [ -z "$(ls -A "$work/stage")" ]'
fresh; export FAKE_AGE_BADHEADER=1
if run >/dev/null 2>&1; then bad "bad age header aborts"; else ok "bad age header aborts"; fi
check "no upload with bad header" '! grep -q "^rclone copyto" "$calls"'

[ "$fails" -eq 0 ] && echo "ALL OK" || { echo "$fails FAILED"; exit 1; }
