#!/usr/bin/env bash
set -Eeuo pipefail
# shellcheck source=deploy/scripts/common.sh
source "$(dirname "$0")/common.sh"
configure "${1:-}"
APP_IMAGE="${2:?Provide ghcr.io/trikarsa/dapurvilla-kelompok-2@sha256:digest}"
export APP_IMAGE
[[ "$APP_IMAGE" =~ ^ghcr.io/trikarsa/dapurvilla-kelompok-2@sha256:[a-f0-9]{64}$ ]] || { echo 'Require immutable repository image digest' >&2; exit 1; }
lock_environment
export DEPLOY_LOCK_HELD=1
# This marker is deliberately absent from Git. Initial activation requires an operator.
test -f "$root/state/deployment-enabled" || { echo 'Deployment is not activated on this server' >&2; exit 1; }
compose config --quiet
compose pull app db
old=''
if [[ -s state/current.image ]]; then old="$(cat state/current.image)"; fi
recover() {
    status=$?
    trap - ERR
    echo 'Deployment failed. Attempting application-only recovery.' >&2
    if [[ -n "$old" ]]; then
        export APP_IMAGE="$old"
        if compose up -d --no-deps --force-recreate --wait --wait-timeout 150 app web \
            && bash "$root/deploy/scripts/healthcheck.sh" "$environment"; then
            echo 'Previous application restored; database migrations remain applied.' >&2
        else
            echo 'CRITICAL: recovery failed; operator intervention required.' >&2
        fi
    else
        compose stop app web || true
        echo 'First release failed; no previous image exists. Database and volumes retained.' >&2
    fi
    exit "$status"
}
trap recover ERR
compose up -d --wait --wait-timeout 90 db
if [[ -n "$old" ]]; then
    # Quiesce new writes while keeping the old container available for recovery.
    compose exec -T app php artisan down --retry=60
fi
# Always back up before migration, including an empty first database. Abort on backup failure.
bash "$root/deploy/scripts/backup.sh" "$environment"
compose run --rm --no-deps app php artisan migrate --force
compose up -d --no-deps --force-recreate --wait --wait-timeout 150 app web
bash "$root/deploy/scripts/healthcheck.sh" "$environment"
if [[ -n "$old" ]]; then printf '%s\n' "$old" >state/previous.image; fi
printf '%s\n' "$APP_IMAGE" >state/current.image.tmp
mv state/current.image.tmp state/current.image
trap - ERR
echo "Deployed $environment: $APP_IMAGE"
