#!/usr/bin/env bash
# Validates the API deploy variables. FTP paths are relative to the FTP account home.
set -euo pipefail

die() { echo "Invalid API deploy configuration: $*" >&2; exit 1; }

for name in DEPLOY_API_PUBLIC_DIR DEPLOY_API_APP_DIR DEPLOY_API_APP_RELATIVE_PATH DEPLOY_WEB_DIR; do
  [ -n "${!name:-}" ] || die "variable ${name} is empty or missing"
done
pub="$DEPLOY_API_PUBLIC_DIR"; app="$DEPLOY_API_APP_DIR"; rel="$DEPLOY_API_APP_RELATIVE_PATH"; web="$DEPLOY_WEB_DIR"

# Relative, named segments only: no leading /, no .., no //, no spaces or shell metacharacters. Must end with /.
dir_re='^[A-Za-z0-9_][A-Za-z0-9_.-]*(/[A-Za-z0-9_][A-Za-z0-9_.-]*)*/$'
for pair in "DEPLOY_API_PUBLIC_DIR=$pub" "DEPLOY_API_APP_DIR=$app" "DEPLOY_WEB_DIR=$web"; do
  [[ "${pair#*=}" =~ $dir_re ]] || die "${pair%%=*} must be a relative path of plain names ending with / (no .., spaces or leading /)"
done
rel_re='^(\.\./)*[A-Za-z0-9_][A-Za-z0-9_.-]*(/[A-Za-z0-9_][A-Za-z0-9_.-]*)*$'
[[ "$rel" =~ $rel_re ]] || die "DEPLOY_API_APP_RELATIVE_PATH must be leading ../ segments then plain names, no trailing /"

[ "$pub" != "$app" ] || die "public and app directories must differ"
[ "$app" != "$web" ] || die "the app directory must not be the web root"
[[ "$app" != "$web"* ]] || die "the app directory must not be inside the web root"
[[ "$web" != "$app"* ]] || die "the app directory must not contain the web root"
[ "$pub" != "$web" ] || die "the public API directory must be inside the web root, not equal to it"
[[ "$pub" == "$web"* ]] || die "the public API directory must be inside the web root"

# Resolve <public dir>/<relative path> and require it to be the app dir.
IFS=/ read -r -a segs <<< "${pub%/}/${rel}"
stack=()
for s in "${segs[@]}"; do
  if [ "$s" = ".." ]; then
    [ "${#stack[@]}" -gt 0 ] || die "DEPLOY_API_APP_RELATIVE_PATH climbs above the FTP account home"
    unset 'stack[${#stack[@]}-1]'
  else
    stack+=("$s")
  fi
done
resolved="$(IFS=/; echo "${stack[*]}")/"
[ "$resolved" = "$app" ] || die "DEPLOY_API_APP_RELATIVE_PATH resolves to ${resolved}, not to DEPLOY_API_APP_DIR (${app})"

echo "API deploy variables OK"
