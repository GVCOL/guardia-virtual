#!/usr/bin/env bash
# Respaldo cifrado de la base de Guardia Virtual: mysqldump | age -> rclone, con rotacion.
#
# Variables de entorno OBLIGATORIAS (si falta alguna se aborta nombrando solo la variable):
#   BACKUP_DB_HOST          host de la base (alcanzable desde esta maquina)
#   BACKUP_DB_NAME          nombre de la base de la aplicacion (solo esa se respalda)
#   BACKUP_DB_USER          usuario de solo lectura (SELECT, LOCK TABLES, SHOW VIEW)
#   BACKUP_AGE_RECIPIENT    clave PUBLICA age (age1...) del dueno; la privada nunca va aqui
#   BACKUP_RCLONE_REMOTE    destino rclone, p. ej. r2:guardia-backups (la config de rclone ya existe)
#   BACKUP_DIR              carpeta local de paso (se crea con permisos 0700)
# La clave de la base va en MYSQL_PWD o en un archivo de opciones 0600 (MYSQL_DEFAULTS_FILE);
# nunca como argumento. Opcionales: BACKUP_DB_PORT, MYSQLDUMP_BIN, AGE_BIN, RCLONE_BIN,
# BACKUP_KEEP_DAILY (30), BACKUP_KEEP_MONTHLY (12), BACKUP_NOW (AAAAmmddTHHMMSSZ, solo pruebas),
# BACKUP_STATUS_FILE (latido; por defecto $BACKUP_DIR/backup.status, 0600).
#
# Uso: backup.sh [--dry-run]    (--dry-run NO ejecuta mysqldump, no crea carpetas ni archivos, no sube ni borra:
#                                solo imprime el plan; lista el remoto en modo lectura)
set -euo pipefail
umask 077

dry=0
case "${1:-}" in
  --dry-run) dry=1 ;;
  "") ;;
  *) echo "Uso: $0 [--dry-run]" >&2; exit 2 ;;
esac

missing=()
for v in BACKUP_DB_HOST BACKUP_DB_NAME BACKUP_DB_USER BACKUP_AGE_RECIPIENT BACKUP_RCLONE_REMOTE BACKUP_DIR; do
  [ -n "${!v:-}" ] || missing+=("$v")
done
if [ -z "${MYSQL_PWD:-}" ] && [ -z "${MYSQL_DEFAULTS_FILE:-}" ]; then
  missing+=("MYSQL_PWD o MYSQL_DEFAULTS_FILE")
fi
if [ "${#missing[@]}" -gt 0 ]; then
  echo "Faltan variables de entorno: ${missing[*]}" >&2
  exit 1
fi

mysqldump_bin="${MYSQLDUMP_BIN:-mysqldump}"
age_bin="${AGE_BIN:-age}"
rclone_bin="${RCLONE_BIN:-rclone}"
keep_daily="${BACKUP_KEEP_DAILY:-30}"
keep_monthly="${BACKUP_KEEP_MONTHLY:-12}"
remote="${BACKUP_RCLONE_REMOTE%/}"

case "$BACKUP_AGE_RECIPIENT" in
  age1*) ;;
  *) echo "BACKUP_AGE_RECIPIENT no parece una clave publica age (age1...)" >&2; exit 1 ;;
esac
for bin in "$mysqldump_bin" "$age_bin" "$rclone_bin"; do
  command -v "$bin" >/dev/null 2>&1 || { echo "No se encontro el programa: $bin" >&2; exit 1; }
done

ts="${BACKUP_NOW:-$(date -u +%Y%m%dT%H%M%SZ)}"
name="guardia-$ts.sql.age"
name_re='^guardia-[0-9]{8}T[0-9]{6}Z\.sql\.age$'

# Lista los nombres validos de un prefijo remoto, orden cronologico por NOMBRE.
# Si rclone falla, se aborta (no se omite la rotacion en silencio). Solo "no hay coincidencias" es normal.
list_names() {
  local out rc=0
  out="$("$rclone_bin" lsf "$remote/$1/" --files-only)" || rc=$? # stderr de rclone visible: nombra el remoto, no credenciales
  if [ "$rc" -eq 3 ]; then return 0; fi # rclone: directorio inexistente = vacio
  if [ "$rc" -ne 0 ]; then
    echo "Error: fallo al listar $1/ en el remoto (rclone lsf, codigo $rc); rotacion abortada${file:+; el respaldo cifrado local se conserva en $file}" >&2
    exit 1
  fi
  printf '%s\n' "$out" | grep -E "$name_re" | sort || true
}

rotate() { # prefijo, conservar
  local prefix="$1" keep="$2" names total n=0
  names="$(list_names "$prefix")"
  if [ "$dry" -eq 1 ] && { [ "$prefix" = daily ] || { [ "$prefix" = monthly ] && [ "${ts:6:2}" = "01" ]; }; }; then
    names="$(printf '%s\n%s\n' "$names" "$name" | grep -v '^$' | sort -u)"
  fi
  [ -n "$names" ] || return 0
  total="$(printf '%s\n' "$names" | wc -l)"
  while IFS= read -r old; do
    n=$((n + 1))
    [ "$n" -le $((total - keep)) ] || break
    if [ "$dry" -eq 1 ]; then
      echo "  (dry-run) borraria $prefix/$old"
    else
      "$rclone_bin" deletefile "$remote/$prefix/$old"
    fi
  done <<< "$names"
}

upload() { # prefijo
  if [ "$dry" -eq 1 ]; then
    echo "  (dry-run) subiria $name a $1/"
  else
    "$rclone_bin" copyto --immutable "$file" "$remote/$1/$name"
    local want got
    want="$(wc -c < "$file" | tr -d ' ')"
    got="$("$rclone_bin" lsf --format sp --separator ';' --files-only "$remote/$1/" | awk -F';' -v n="$name" '$2 == n { print $1 }')" || { echo "Error: no se pudo verificar el objeto subido (rclone lsf); el respaldo cifrado local se conserva en $file" >&2; exit 1; }
    if [ "$got" != "$want" ]; then
      echo "Error: el objeto subido a $1/ no existe o su tamano no coincide; el respaldo cifrado local se conserva en $file" >&2
      exit 1
    fi
  fi
}

if [ "$dry" -eq 1 ]; then
  echo "(dry-run) no se ejecuta mysqldump ni se escribe nada; plan:"
  echo "  generaria $name y lo subiria a daily/"
  if [ "${ts:6:2}" = "01" ]; then echo "  dia 1: tambien a monthly/"; fi
  echo "  rotacion (diarios: $keep_daily, mensuales: $keep_monthly):"
  rotate daily "$keep_daily"
  rotate monthly "$keep_monthly"
  exit 0
fi

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
file="$BACKUP_DIR/$name"
part="$file.part"
cleanup() { rm -f "$part"; }
trap cleanup EXIT

dump_args=()
[ -n "${MYSQL_DEFAULTS_FILE:-}" ] && dump_args+=("--defaults-extra-file=$MYSQL_DEFAULTS_FILE") # debe ir primero
dump_args+=(--host="$BACKUP_DB_HOST" --user="$BACKUP_DB_USER" --single-transaction --no-tablespaces --routines=false)
[ -n "${BACKUP_DB_PORT:-}" ] && dump_args+=(--port="$BACKUP_DB_PORT")
dump_args+=("$BACKUP_DB_NAME") # sin --databases: el volcado no trae CREATE DATABASE ni USE, asi se restaura en cualquier base vacia

echo "[1/5] volcado cifrado -> $name"
# El volcado en claro solo existe en la tuberia; a disco solo llega el cifrado.
"$mysqldump_bin" "${dump_args[@]}" | "$age_bin" -r "$BACKUP_AGE_RECIPIENT" -o "$part"

[ -s "$part" ] || { echo "El respaldo quedo vacio; se aborta" >&2; exit 1; }
if [ "$(head -c 21 "$part")" != "age-encryption.org/v1" ]; then
  echo "La salida no tiene la cabecera de age; se aborta" >&2
  exit 1
fi
mv "$part" "$file"

echo "[2/5] subida a daily/"
upload daily
if [ "${ts:6:2}" = "01" ]; then
  echo "[3/5] dia 1: copia a monthly/"
  upload monthly
else
  echo "[3/5] no es dia 1: sin copia mensual"
fi
echo "[4/5] rotacion (diarios: $keep_daily, mensuales: $keep_monthly)"
rotate daily "$keep_daily"
rotate monthly "$keep_monthly"

echo "[5/5] limpieza local y latido"
rm -f "$file"
status_file="${BACKUP_STATUS_FILE:-$BACKUP_DIR/backup.status}"
printf 'ok %s %s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "$name" > "$status_file.tmp"
mv "$status_file.tmp" "$status_file"
echo "Respaldo completado: $name"
