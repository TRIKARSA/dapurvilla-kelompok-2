#!/usr/bin/env bash
# Exercise the actual deployment scripts with a fake engine; no server or Docker socket is used.
set -euo pipefail
cd "$(dirname "$0")/.."
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
mkdir -p "$work/bin"
export PATH="$work/bin:$PATH"
OLD_IMAGE="ghcr.io/trikarsa/dapurvilla-kelompok-2@sha256:$(printf 'a%.0s' {1..64})"
NEW_IMAGE="ghcr.io/trikarsa/dapurvilla-kelompok-2@sha256:$(printf 'b%.0s' {1..64})"
export OLD_IMAGE NEW_IMAGE
cat >"$work/bin/docker" <<'MOCK'
#!/usr/bin/env bash
set -euo pipefail
printf '%s %s\n' "${APP_IMAGE:-}" "$*" >>"$ENGINE_LOG"
if [[ "$1" == inspect ]]; then
    if [[ "$SCENARIO" == health-failure && "$APP_IMAGE" == "$NEW_IMAGE" ]]; then echo unhealthy; else echo healthy; fi
    exit 0
fi
case "$*" in
    *'exec -T db sh -c pg_dump '*)
        [[ "$SCENARIO" != backup-failure ]] || exit 1
        printf 'synthetic-dump';;
    *'exec -T db pg_restore --list'*) cat >/dev/null ;;
    *'--entrypoint tar app -czf - storage/app public/images/menu'*) tar -czf - --files-from /dev/null ;;
    *'app php artisan migrate --force'*)
        [[ "$SCENARIO" != migration-failure && "$SCENARIO" != first-failure ]] || exit 1 ;;
    *'ps -q app'*|*'ps -q web'*) echo fake-app ;;
esac
MOCK
cat >"$work/bin/curl" <<'MOCK'
#!/usr/bin/env bash
exit 0
MOCK
cat >"$work/bin/sleep" <<'MOCK'
#!/usr/bin/env bash
exit 0
MOCK
chmod +x "$work/bin/"*
for SCENARIO in success backup-failure migration-failure health-failure first-failure; do
    export SCENARIO
    export DAPURVILLA_DEPLOY_BASE="$work/$SCENARIO"
    root="$DAPURVILLA_DEPLOY_BASE/staging"
    mkdir -p "$root/state" "$root/deploy/scripts"
    cp deploy/scripts/*.sh "$root/deploy/scripts/"
    touch "$root/.env" "$root/state/deployment-enabled"
    if [[ "$SCENARIO" != first-failure ]]; then printf '%s\n' "$OLD_IMAGE" >"$root/state/current.image"; fi
    export ENGINE_LOG="$root/engine.log"
    result=0
    bash "$root/deploy/scripts/deploy.sh" staging "$NEW_IMAGE" >"$root/result.log" 2>&1 || result=$?
    if [[ "$SCENARIO" == success ]]; then
        [[ "$result" == 0 && "$(cat "$root/state/current.image")" == "$NEW_IMAGE" ]]
        [[ "$(cat "$root/state/previous.image")" == "$OLD_IMAGE" ]]
    else
        [[ "$result" != 0 ]]
        if [[ "$SCENARIO" == first-failure ]]; then
            [[ ! -f "$root/state/current.image" ]]
            grep -Eq 'stop app' "$ENGINE_LOG"
        else
            [[ "$(cat "$root/state/current.image")" == "$OLD_IMAGE" ]]
            grep -F "$OLD_IMAGE" "$ENGINE_LOG" >"$root/recovery.log"
            grep -Eq 'up -d --no-deps --force-recreate' "$root/recovery.log"
        fi
        if [[ "$SCENARIO" == backup-failure ]]; then
            if grep -Eq 'artisan migrate' "$ENGINE_LOG"; then echo 'Migration ran after a failed backup' >&2; exit 1; fi
        fi
    fi
    if grep -Eq 'migrate:(rollback|fresh|reset)|down -v|volume rm' "$ENGINE_LOG"; then echo 'Unexpected destructive command' >&2; exit 1; fi
    echo "Deployment scenario passed: $SCENARIO"
done
