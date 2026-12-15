#!/usr/bin/env bash
set -euo pipefail
# shellcheck source=deploy/scripts/common.sh
source "$(dirname "$0")/common.sh"
configure "${1:-}"
# The caller holds the deploy lock when invoked from deploy/rollback.
if [[ "${DEPLOY_LOCK_HELD:-}" != 1 ]]; then lock_environment; fi
if [[ -z "${APP_IMAGE:-}" ]]; then load_current; fi
stamp="$(date -u +%Y%m%dT%H%M%S)-$$"
backup="$root/backups/$stamp"
mkdir -m 700 "$backup"
trap 'echo "Backup incomplete; deployment stopped" >&2' ERR
compose exec -T db sh -c 'pg_dump -U postgres -d "$POSTGRES_DB" -Fc' >"$backup/database.dump.partial"
test -s "$backup/database.dump.partial"
compose exec -T db pg_restore --list <"$backup/database.dump.partial" >/dev/null
mv "$backup/database.dump.partial" "$backup/database.dump"
# Keep private payment evidence and catalogue photos with their matching database snapshot.
compose run --rm --no-deps --entrypoint tar app -czf - storage/app public/images/menu >"$backup/uploads.tar.gz.partial"
gzip -t "$backup/uploads.tar.gz.partial"
mv "$backup/uploads.tar.gz.partial" "$backup/uploads.tar.gz"
(cd "$backup" && sha256sum database.dump uploads.tar.gz >SHA256SUMS)
echo "Backup complete: $backup"
