#!/usr/bin/env bash
# Validates deploy secrets and variables. Never prints values of secrets.
set -euo pipefail

for name in DEPLOY_HOST DEPLOY_USER DEPLOY_PASSWORD; do
  if [ -z "${!name:-}" ]; then
    echo "Missing deploy secret: ${name}" >&2
    exit 1
  fi
done

for name in DEPLOY_WEB_DIR SITE_URL; do
  if [ -z "${!name:-}" ]; then
    echo "Missing deploy variable: ${name}" >&2
    exit 1
  fi
done

case "${DEPLOY_WEB_DIR}" in
  */) ;;
  *)
    echo "Invalid deploy variable: DEPLOY_WEB_DIR must end with /" >&2
    exit 1
    ;;
esac

echo "Deploy environment OK"
