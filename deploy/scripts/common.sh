#!/usr/bin/env bash
set -euo pipefail
umask 077
configure() {
    environment="${1:?Usage: script staging|production}"
    case "$environment" in
        production) project=dapurvilla-prod; port=3000 ;;
        staging) project=dapurvilla-staging; port=3001 ;;
        *) echo 'Unknown environment' >&2; exit 1 ;;
    esac
    root="${DAPURVILLA_DEPLOY_BASE:-/opt/dapurvilla}/$environment"
    cd "$root"
    test -f .env || { echo 'Missing server .env' >&2; exit 1; }
    mkdir -p state backups
    export environment project port root
}
compose() {
    docker compose --project-name "$project" --env-file "$root/.env" \
        -f "$root/compose.yml" -f "$root/compose.$environment.yml" "$@"
}
lock_environment() {
    exec 9>"$root/state/deploy.lock"
    flock -w 600 9
}
load_current() {
    test -s "$root/state/current.image" || { echo 'No current release' >&2; exit 1; }
    APP_IMAGE="$(cat "$root/state/current.image")"
    export APP_IMAGE
}
