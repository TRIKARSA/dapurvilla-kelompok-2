#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
: "${APP_IMAGE:?Set APP_IMAGE to the locally built image}"
export APP_IMAGE
root="$(mktemp -d)"
qa_prefix="dv-qa-$$"
cleanup() {
    for environment in staging production; do
        work="$root/$environment"
        if [[ -f "$work/.env" ]]; then
            docker compose -p "$qa_prefix-$environment" --env-file "$work/.env" -f "$work/compose.yml" -f "$work/compose.$environment.yml" down --timeout 10 >/dev/null 2>&1 || true
        fi
    done
    rm -rf "$root"
}
trap cleanup EXIT
for environment in staging production; do
    work="$root/$environment"
    mkdir -p "$work/deploy/docker"
    cp compose.yml "compose.$environment.yml" "$work/"
    cp deploy/docker/init-db.sh "$work/deploy/docker/"
    if [[ ! -f "$work/.env" ]]; then cp ".env.$environment.example" "$work/.env"; fi
    python3 - "$work" "$environment" <<'PY'
import sys,secrets
from pathlib import Path
p=Path(sys.argv[1]);env=sys.argv[2]
s=(p/'.env').read_text().replace('APP_KEY=\n','APP_KEY=base64:'+__import__('base64').b64encode(secrets.token_bytes(32)).decode()+'\n').replace('DB_PASSWORD=\n','DB_PASSWORD='+secrets.token_hex(24)+'\n').replace('DB_ADMIN_PASSWORD=\n','DB_ADMIN_PASSWORD='+secrets.token_hex(24)+'\n')
(p/'.env').write_text(s);(p/'.env').chmod(0o600)
f=p/f'compose.{env}.yml';f.write_text(f.read_text().replace('127.0.0.1:3000','127.0.0.1:13000').replace('127.0.0.1:3001','127.0.0.1:13001'))
PY
    dc=(docker compose -p "$qa_prefix-$environment" --env-file "$work/.env" -f "$work/compose.yml" -f "$work/compose.$environment.yml")
    "${dc[@]}" up -d --wait --wait-timeout 120 db
    "${dc[@]}" run --rm --no-deps app php artisan migrate --force
    "${dc[@]}" up -d --wait --wait-timeout 150 app web
    uid="$("${dc[@]}" exec -T app id -u)"
    [[ "$uid" =~ ^[1-9][0-9]*$ ]]
    "${dc[@]}" exec -T app php deploy/docker/health.php
    "${dc[@]}" exec -T app php <tests/runtime.php
    privileges="$("${dc[@]}" exec -T db sh -c 'psql -U postgres -d "$POSTGRES_DB" -Atc "SELECT rolname,rolsuper,rolcreatedb,rolcreaterole FROM pg_roles WHERE rolname = '\''$APP_DB_USER'\''"')"
    expected_role=dapurvilla_staging
    if [[ "$environment" == production ]]; then expected_role=dapurvilla_prod; fi
    [[ "$privileges" == "$expected_role|f|f|f" ]]
    "${dc[@]}" exec -T db sh -c 'pg_dump -U postgres -d "$POSTGRES_DB" -Fc' >"$work/qa-backup.dump"
    "${dc[@]}" exec -T db pg_restore --list <"$work/qa-backup.dump" >"$work/qa-backup.list"
    "${dc[@]}" run --rm --no-deps --entrypoint tar app -czf - storage/app public/images/menu >"$work/qa-uploads.tar.gz"
    gzip -t "$work/qa-uploads.tar.gz"
    echo "$environment: migrations, non-root runtime, database readiness and backup checks passed"
done
for port in 13000 13001; do
    curl --fail --silent --max-time 20 "http://127.0.0.1:$port/up" >/dev/null
    curl --fail --silent --max-time 20 "http://127.0.0.1:$port/" >/dev/null
    curl --fail --silent --max-time 20 "http://127.0.0.1:$port/login" >/dev/null
    echo "HTTP /up, / and /login passed on $port"
done
