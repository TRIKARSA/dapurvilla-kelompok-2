#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
bin="$(pg_config --bindir)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
"$bin/initdb" -D "$work/pg" -A trust --no-locale -E UTF8 >"$work/init.log"
# Single-user mode runs the real engine without opening a network socket.
for script in database/store.sql tests/lifecycles.sql database/drop-store.sql database/store.sql database/sql/midtrans-up.sql database/sql/midtrans-down.sql database/sql/midtrans-up.sql tests/midtrans.sql database/sql/order-public-ids.sql tests/order-public-ids.sql; do
    "$bin/postgres" --single -j -D "$work/pg" postgres <"$script" >"$work/result" 2>&1
    if grep -E 'ERROR:|FATAL:|PANIC:' "$work/result"; then
        cat "$work/result" >&2
        exit 1
    fi
    if [[ "$script" = tests/lifecycles.sql ]]; then
        grep -q '"dapurvilla_checks_complete"' "$work/result"
    fi
done
echo 'PostgreSQL lifecycle, snapshot and migration checks passed.'
