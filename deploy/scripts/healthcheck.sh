#!/usr/bin/env bash
set -euo pipefail
# shellcheck source=deploy/scripts/common.sh
source "$(dirname "$0")/common.sh"
configure "${1:-}"
if [[ -z "${APP_IMAGE:-}" ]]; then load_current; fi
for attempt in {1..30}; do
    id="$(compose ps -q app)"
    web_id="$(compose ps -q web)"
    if [[ -n "$id" && -n "$web_id" ]] && [[ "$(docker inspect --format '{{.State.Health.Status}}' "$id")" == healthy ]] \
        && [[ "$(docker inspect --format '{{.State.Health.Status}}' "$web_id")" == healthy ]] \
        && curl --fail --silent --max-time 5 "http://127.0.0.1:$port/up" >/dev/null; then
        echo "$environment is healthy"
        exit 0
    fi
    sleep 4
done
echo "$environment readiness timed out after $attempt attempts" >&2
exit 1
