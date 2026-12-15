#!/usr/bin/env bash
set -euo pipefail
# shellcheck source=deploy/scripts/common.sh
source "$(dirname "$0")/common.sh"
configure "${1:-}"
backup="$(realpath "${2:?Supply backup directory}")"
[[ "${3:-}" == "--confirm-restore-$environment" ]] || { echo "Requires --confirm-restore-$environment; overwrites this environment's data" >&2; exit 1; }
[[ "$backup" == "$root/backups/"* ]] || { echo 'Backup must belong to this environment' >&2; exit 1; }
(cd "$backup" && sha256sum --check SHA256SUMS)
load_current
lock_environment
export DEPLOY_LOCK_HELD=1
compose stop app web
# Save a recovery point of the current data before overwriting it.
bash "$root/deploy/scripts/backup.sh" "$environment"
compose exec -T db sh -c 'pg_restore --exit-on-error --single-transaction --clean --if-exists --no-owner --role "$APP_DB_USER" -U postgres -d "$POSTGRES_DB"' <"$backup/database.dump"
# Stop on any restore error; leave the app stopped for operator investigation.
compose run --rm --no-deps --entrypoint tar app -xzf - <"$backup/uploads.tar.gz"
compose up -d --no-deps --force-recreate --wait --wait-timeout 150 app web
bash "$root/deploy/scripts/healthcheck.sh" "$environment"
echo 'Restored database and archived uploads. Verify image/schema compatibility and payment reconciliation.'
