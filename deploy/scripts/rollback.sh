#!/usr/bin/env bash
set -euo pipefail
# shellcheck source=deploy/scripts/common.sh
source "$(dirname "$0")/common.sh"
configure "${1:-}"
if [[ "${DEPLOY_LOCK_HELD:-}" != 1 ]]; then lock_environment; fi
load_current
test -s state/previous.image || { echo 'No previous application image' >&2; exit 1; }
previous="$(cat state/previous.image)"
[[ "$previous" =~ ^ghcr.io/trikarsa/dapurvilla-kelompok-2@sha256:[a-f0-9]{64}$ ]] || exit 1
current="$APP_IMAGE"
APP_IMAGE="$previous"
export APP_IMAGE
compose up -d --no-deps --force-recreate --wait --wait-timeout 150 app web
bash "$root/deploy/scripts/healthcheck.sh" "$environment"
printf '%s\n' "$current" >state/previous.image
printf '%s\n' "$previous" >state/current.image
echo 'Application rolled back. Database schema was not rolled back.'
