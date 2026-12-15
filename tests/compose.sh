#!/usr/bin/env bash
set -euo pipefail
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
cp compose*.yml "$work/"
cp .env.staging.example "$work/.env"
export APP_KEY=base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=
export APP_IMAGE=ghcr.io/trikarsa/dapurvilla-kelompok-2:validation DB_PASSWORD=validation-only DB_ADMIN_PASSWORD=validation-admin-only DB_DATABASE=dapurvilla_prod DB_USERNAME=dapurvilla_prod
for environment in staging production; do
    docker compose --env-file "$work/.env" -f "$work/compose.yml" -f "$work/compose.$environment.yml" config --format json >"$work/$environment.json"
done
python3 - "$work" <<'PY'
import json,sys
from pathlib import Path
work=Path(sys.argv[1])
p=json.load(open(work/'production.json'));s=json.load(open(work/'staging.json'))
assert p['name']=='dapurvilla-prod' and s['name']=='dapurvilla-staging'
assert p['services']['web']['ports'][0]['host_ip']=='127.0.0.1'
assert p['services']['web']['ports'][0]['published']=='3000'
assert s['services']['web']['ports'][0]['published']=='3001'
assert not p['services']['app'].get('ports')
assert not s['services']['app'].get('ports')
assert p['services']['web']['networks'].keys().isdisjoint(p['services']['db']['networks'])
assert not p['services']['db'].get('ports') and not s['services']['db'].get('ports')
for key in ['volumes','networks']:
 assert {v['name'] for v in p[key].values()}.isdisjoint({v['name'] for v in s[key].values()})
assert all('private-uploads' not in v.get('source','') for v in p['services']['web']['volumes'])
assert all('private-uploads' not in v.get('source','') for v in s['services']['web']['volumes'])
assert 'DB_ADMIN_PASSWORD' not in p['services']['app']['environment']
assert 'POSTGRES_PASSWORD' not in p['services']['app']['environment']
assert p['services']['db']['environment']['POSTGRES_DB']=='dapurvilla_prod'
assert s['services']['db']['environment']['POSTGRES_DB']=='dapurvilla_staging'
print('Compose isolation, localhost ports, unexposed databases and unique storage/network names verified.')
PY
