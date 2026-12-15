# Deployment operations

The source is published separately from deployment activation. No live server or Cloudflare configuration is changed by publishing this repository. The commands below are for the deployment operator; production activation requires explicit owner authorization.

## Layout and prerequisites

Use a dedicated Ubuntu 24.04 x86-64 server or equivalent, Docker Engine with Compose v2 (`--wait` support), Bash, `flock`, `curl`, Python 3, Git, and enough storage for two PostgreSQL databases, releases, and backups. Reserve at least 4 GB RAM and 20 GB free disk initially; monitor actual growth. Keep the existing `cloudflared` service. The runner makes outbound HTTPS connections; do not open SSH, PostgreSQL, 3000, or 3001 to the internet. Use an existing trusted administration path.

| Setting | Production | Staging |
| --- | --- | --- |
| Branch | `main` | `develop` |
| Directory | `/opt/dapurvilla/production` | `/opt/dapurvilla/staging` |
| Compose project | `dapurvilla-prod` | `dapurvilla-staging` |
| Database and app login | `dapurvilla_prod` | `dapurvilla_staging` |
| Loopback listener | `127.0.0.1:3000` | `127.0.0.1:3001` |
| Payment endpoint | Sandbox only, real payments disabled | Sandbox only |

Compose prefixes all networks and volumes by project. There are no host database port bindings and no external/shared volumes. Do not join the application networks or copy production credentials/data into staging. The database bootstrap superuser is separate from the application's non-superuser schema owner.

```mermaid
flowchart LR
    Public[Public customers] --> CF[Cloudflare edge / existing tunnel]
    Team[Team via Cloudflare Access] --> CF
    CF --> P[localhost:3000 / production Nginx + FPM]
    CF --> S[localhost:3001 / staging Nginx + FPM]
    P --> PDB[(dapurvilla_prod / private network)]
    S --> SDB[(dapurvilla_staging / private network)]
    P --> PV[Production upload/session volumes]
    S --> SV[Staging upload/session volumes]
    GH[GitHub Actions / approved trusted push] --> R[Restricted self-hosted runner]
    R --> P
    R --> S
```

If Docker is absent, install it using the [official Ubuntu instructions](https://docs.docker.com/engine/install/ubuntu/). Do not uninstall an existing container engine or alter unrelated services. On a fresh Ubuntu host:

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl git jq python3 util-linux
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
. /etc/os-release
printf 'deb [arch=%s signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu %s stable\n' "$(dpkg --print-architecture)" "$VERSION_CODENAME" | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
docker compose version
sudo useradd --create-home --shell /bin/bash dapurvilla-runner
sudo usermod -aG docker dapurvilla-runner
sudo install -d -m 0750 -o dapurvilla-runner -g dapurvilla-runner /opt/dapurvilla
sudo install -d -m 0700 -o dapurvilla-runner -g dapurvilla-runner /opt/dapurvilla/production /opt/dapurvilla/staging
sudo install -d -m 0700 -o dapurvilla-runner -g dapurvilla-runner /opt/dapurvilla/production/state /opt/dapurvilla/staging/state
sudo install -d -m 0700 -o dapurvilla-runner -g dapurvilla-runner /opt/actions-runner-dapurvilla
```

Docker group membership grants effective administrator access to the host. This identity must run only the restricted deployment workflows. Application containers run as non-root `www-data`, drop Linux capabilities, and enable `no-new-privileges`. PostgreSQL uses the official image's privilege-dropping entrypoint; it does not publish a port.

## GitHub configuration

On a maintainer workstation, using the existing CLI account:

```bash
gh auth status
gh repo view TRIKARSA/dapurvilla-kelompok-2 --json nameWithOwner,visibility,url
gh variable set DEPLOYMENTS_ENABLED -b false -R TRIKARSA/dapurvilla-kelompok-2
gh variable set RUNNER_RESTRICTIONS_CONFIGURED -b false -R TRIKARSA/dapurvilla-kelompok-2
```

Create environments `staging` and `production` under repository Settings → Environments. Restrict staging to the branch `develop`, production to `main`, with no wildcard/tag access. Production needs required reviewers, prevention of self-review, and no administrator bypass. The initial reviewer is `mekoid`; add a second trusted team member so the person initiating deployment can receive an independent approval. A sole reviewer cannot approve their own deployment.

| Scope | Name | Value / purpose |
| --- | --- | --- |
| Repository variable | `DEPLOYMENTS_ENABLED` | `false` until server and environments are ready |
| Repository variable | `RUNNER_RESTRICTIONS_CONFIGURED` | `false` until runner group workflow restrictions are verified |
| Each environment variable | `DEPLOY_ENABLED` | `false` until that environment is authorized and ready |
| Production variable | `PRODUCTION_APPROVAL_CONFIGURED` | `true` only while actual required-reviewer protection is active |
| Each environment secret | `ENV_FILE` | Complete environment-specific runtime dotenv contents |
| Workflow-provided token | `GITHUB_TOKEN` | Short-lived GHCR publication/read; no PAT stored on runner |

`ENV_FILE` contains a unique `APP_KEY`, app database password, `DB_ADMIN_PASSWORD`, optional Google OAuth secrets, optional Groq key, and a separate Midtrans **Sandbox** key. No SSH secret or Cloudflare token is needed. Use repository read/write package permissions only in the respective publish/deploy jobs. GHCR images should remain private and grant this repository's Actions access; visibility of the source repository does not require public container images.

Prepare files on the workstation using templates, outside Git:

```bash
umask 077
cp .env.staging.example /tmp/dapurvilla-staging.env
cp .env.production.example /tmp/dapurvilla-production.env
# Edit each file independently. Generate new values for each environment:
php artisan key:generate --show
openssl rand -hex 32
openssl rand -hex 32
# Repeat generation for the other environment; never reuse these values.
${EDITOR:-vi} /tmp/dapurvilla-staging.env
${EDITOR:-vi} /tmp/dapurvilla-production.env
gh secret set ENV_FILE --env staging -R TRIKARSA/dapurvilla-kelompok-2 < /tmp/dapurvilla-staging.env
gh secret set ENV_FILE --env production -R TRIKARSA/dapurvilla-kelompok-2 < /tmp/dapurvilla-production.env
```

Use hexadecimal passwords to avoid dotenv expansion/quoting surprises. Preserve `APP_KEY` across releases; encrypted two-factor secrets depend on it. Configure `TRUSTED_PROXIES` with the verified Docker gateway/proxy addresses so Laravel can recover client IPs from the tunnel forwarding headers; never use `*` or unverified ranges. Keep the cookie domain `null`, the two cookie names distinct, and secure cookies enabled. Fill OAuth redirect URIs with their respective origins. Never set a `VITE_*` variable containing a secret. Leave `APP_IMAGE` empty in these files; deployment supplies a validated digest. Bootstrap credentials apply only to a new PostgreSQL volume: rotating a password requires a coordinated database role change and secret update, not merely editing dotenv.

## Restricted organization runner group

This public repository must not have an unrestricted repository runner. Workflow labels alone do not stop a malicious pull request from requesting the runner. An organization administrator must create the following group before registering a runner. The current session token lacks `admin:org`; authorize that scope on the administrator's workstation only:

```bash
gh auth refresh -h github.com -s admin:org
```

Create `dapurvilla-deploy` with access to this repository only and these exact reusable workflows:

```bash
gh api --method POST orgs/TRIKARSA/actions/runner-groups --input - <<'JSON'
{
  "name": "dapurvilla-deploy",
  "visibility": "selected",
  "selected_repository_ids": [1497992407],
  "allows_public_repositories": true,
  "restricted_to_workflows": true,
  "selected_workflows": [
    "TRIKARSA/dapurvilla-kelompok-2/.github/workflows/deploy-staging.yml@refs/heads/develop",
    "TRIKARSA/dapurvilla-kelompok-2/.github/workflows/deploy-production.yml@refs/heads/main"
  ]
}
JSON
gh api orgs/TRIKARSA/actions/runner-groups --jq '.runner_groups[] | select(.name=="dapurvilla-deploy") | {id,name,visibility,allows_public_repositories,restricted_to_workflows,selected_workflows}'
```

If the named group already exists, inspect it first and apply the same policy with `PATCH orgs/TRIKARSA/actions/runner-groups/GROUP_ID`. Verify selected repository access via `GET orgs/TRIKARSA/actions/runner-groups/GROUP_ID/repositories`. If the organization plan does not support workflow restrictions, stop here and leave delivery disabled. See [GitHub's runner-group access documentation](https://docs.github.com/en/actions/how-tos/manage-runners/self-hosted-runners/manage-access).

Obtain a short-lived **organization** registration token on the workstation. Its output is sensitive; paste it only into the server's hidden prompt below:

```bash
gh api --method POST orgs/TRIKARSA/actions/runners/registration-token --jq .token
```

On the server, start a new session as `dapurvilla-runner` so Docker group membership applies. Do not authenticate an administrator's `gh` account on the deployment server. Download and verify the current official runner release:

```bash
sudo -iu dapurvilla-runner
cd /opt/actions-runner-dapurvilla
runner_release_json="$(curl -fsSL https://api.github.com/repos/actions/runner/releases/latest)"
runner_asset_json="$(printf '%s' "$runner_release_json" | jq -c '.assets[] | select(.name | test("^actions-runner-linux-x64-.*\\.tar\\.gz$"))')"
runner_asset_url="$(printf '%s' "$runner_asset_json" | jq -r .browser_download_url)"
runner_asset_digest="$(printf '%s' "$runner_asset_json" | jq -r .digest)"
[[ "$runner_asset_digest" =~ ^sha256:[a-f0-9]{64}$ ]]
curl -fSL "$runner_asset_url" -o runner.tar.gz
printf '%s  runner.tar.gz\n' "${runner_asset_digest#sha256:}" | sha256sum --check
tar -xzf runner.tar.gz
read -rsp 'Organization runner registration token: ' RUNNER_TOKEN
printf '\n'
./config.sh --unattended --url https://github.com/TRIKARSA --token "$RUNNER_TOKEN" --runnergroup dapurvilla-deploy --name dapurvilla-deploy-01 --labels dapurvilla-deploy --work _work
unset RUNNER_TOKEN
exit
```

As a server administrator, install only the new DapurVilla runner service:

```bash
cd /opt/actions-runner-dapurvilla
sudo ./bin/installdependencies.sh
sudo ./svc.sh install dapurvilla-runner
sudo ./svc.sh start
sudo ./svc.sh status
```

If dependency checks fail during `config.sh`, run `installdependencies.sh` first and repeat configuration. The runner self-updates; keep its service monitored. Confirm that the registered runner belongs to the restricted group, not `Default`. Never attach the Docker socket to PR containers or execute PR tests on this runner.

## First deployment and activation

Complete branch protection, runner restrictions, GitHub secrets, server directories, backups policy, and origin mappings first. The following activation commands are **operator steps**, not actions taken by source publication. Start with staging only:

```bash
# On the server as dapurvilla-runner, after staging setup is reviewed:
touch /opt/dapurvilla/staging/state/deployment-enabled
chmod 600 /opt/dapurvilla/staging/state/deployment-enabled
```

On the workstation, verify the group policy and runner status, then enable staging:

```bash
gh api orgs/TRIKARSA/actions/runner-groups
gh api orgs/TRIKARSA/actions/runners --jq '.runners[] | {name,status,labels}'
gh variable set RUNNER_RESTRICTIONS_CONFIGURED -b true -R TRIKARSA/dapurvilla-kelompok-2
gh variable set DEPLOYMENTS_ENABLED -b true -R TRIKARSA/dapurvilla-kelompok-2
gh variable set DEPLOY_ENABLED --env staging -b true -R TRIKARSA/dapurvilla-kelompok-2
```

Merge an approved PR into `develop`. To deploy the initial unchanged commit after activation, re-run its successful **push** CI run (`gh run rerun RUN_ID -R TRIKARSA/dapurvilla-kelompok-2`); the workflow reads the current activation variables. A pull request run never deploys. The workflow installs Compose/scripts and a mode-600 `.env`, pulls the validated digest, initializes the database, backs it up, migrates, starts the application, and checks readiness.

After staging acceptance and **explicit production authorization**, create the production marker on the server and enable only production's environment variable. Verify required reviewer protection first:

```bash
# Server, as dapurvilla-runner:
touch /opt/dapurvilla/production/state/deployment-enabled
chmod 600 /opt/dapurvilla/production/state/deployment-enabled
# Workstation:
gh api repos/TRIKARSA/dapurvilla-kelompok-2/environments/production
gh variable set PRODUCTION_APPROVAL_CONFIGURED --env production -b true -R TRIKARSA/dapurvilla-kelompok-2
gh variable set DEPLOY_ENABLED --env production -b true -R TRIKARSA/dapurvilla-kelompok-2
```

Merge `develop` into `main` through an approved PR. Production waits for environment approval before the runner receives its job. This enables only the existing Sandbox integration; real payments remain disabled.

For an already prepared environment, manual application deployment uses an immutable image digest recorded by CI. Log Docker into GHCR using a temporary `read:packages` credential only if manual registry access is needed, then log out afterward:

```bash
bash /opt/dapurvilla/staging/deploy/scripts/deploy.sh staging 'ghcr.io/trikarsa/dapurvilla-kelompok-2@sha256:REPLACE_WITH_64_HEX_DIGEST'
bash /opt/dapurvilla/staging/deploy/scripts/healthcheck.sh staging
```

The digest placeholder must be replaced with the actual digest from the successful CI publish step. For production use its directory and `production`, only after authorization. Create the first administrator interactively, without embedding a password in logs or shell history:

```bash
cd /opt/dapurvilla/staging
export APP_IMAGE="$(cat state/current.image)"
docker compose -p dapurvilla-staging --env-file .env -f compose.yml -f compose.staging.yml exec app php artisan store:admin admin@example.com
```

## Existing Cloudflare Tunnel

Do not install cloudflared, replace its systemd unit, change its tunnel ID/token, or touch unrelated ingress rules. Inspect the existing service read-only with `systemctl status cloudflared` and `systemctl cat cloudflared`; do not paste token-bearing output into tickets or logs.

After explicit authorization to change Cloudflare infrastructure, use the existing tunnel's Published Application Routes in the dashboard for a remotely managed tunnel:

| Public hostname | Origin service |
| --- | --- |
| `dapurvilla.trikarsa.top` | `http://localhost:3000` |
| `staging-dapurvilla.trikarsa.top` | `http://localhost:3001` |

For a locally managed tunnel, add just these ingress entries to the existing configuration before its final catch-all, preserving all existing entries, credentials-file references, and tunnel identifiers:

```yaml
ingress:
  # Existing entries stay in place.
  - hostname: dapurvilla.trikarsa.top
    service: http://localhost:3000
  - hostname: staging-dapurvilla.trikarsa.top
    service: http://localhost:3001
  # Keep the existing final catch-all after all hostname entries.
  - service: http_status:404
```

Validate locally managed ingress with `cloudflared tunnel ingress validate` using the existing service's config path before an authorized reload/restart. For dashboard-managed tunnels, edit routes there rather than introducing a competing local configuration. Confirm DNS routing belongs to the existing tunnel.

Production is public. Protect staging with a Cloudflare Access policy for the team. Give only the exact `/webhooks/midtrans` endpoint a narrowly scoped Access bypass so Midtrans can POST notifications; preserve application signature verification. Do not expose the whole staging origin through an unrestricted Access bypass. Configure each Midtrans Sandbox dashboard notification URL to its environment's `/webhooks/midtrans` URL. The customer browser callback still needs the staging user to authenticate through Access. Use separate Sandbox projects/keys and distinct order data per environment.

## Backups and rollback

Every release backs up before migration. For an on-demand backup:

```bash
bash /opt/dapurvilla/production/deploy/scripts/backup.sh production
```

Backups contain a PostgreSQL custom-format dump, an upload/menu archive, and SHA-256 checksums under that environment's mode-700 `backups/TIMESTAMP-PID` directory. Passwords are not passed on the command line. Deployment backups run with the existing application in maintenance mode; for a standalone consistent database/file snapshot, enter maintenance mode first and exit it afterward. Wait for in-flight requests before critical snapshots. Verify archives, perform regular isolated restore drills, and copy backups to encrypted off-server storage using your approved backup service. Configure retention only after an operator chooses recovery objectives; the scripts do not delete old backups or volumes automatically.

Application rollback uses the recorded previous digest and never rolls back schema:

```bash
bash /opt/dapurvilla/production/deploy/scripts/rollback.sh production
```

A database restore is a separate, explicitly destructive **manual operation**. Stop writes, reconcile external payment state, choose the matching application image/schema, and confirm the selected environment before executing:

```bash
bash /opt/dapurvilla/staging/deploy/scripts/restore.sh staging /opt/dapurvilla/staging/backups/REPLACE_TIMESTAMP --confirm-restore-staging
```

Production requires its own directory and `--confirm-restore-production`, plus explicit owner authorization. The restore script verifies checksums, stops the application, creates a recovery backup, restores the database in a transaction, overlays archived uploads without deleting extra files, and starts the selected current image. Failure leaves the app stopped for inspection. Restoring lost payment records may require manual reconciliation with Midtrans; do not assume a database restore reverses external transactions. Review unreferenced files separately; no automated data deletion is performed.

## Troubleshooting

- **CI fails:** inspect `gh run view RUN_ID --log-failed`. Fix the underlying test/advisory/build issue before merging. Do not skip checks or add advisory ignores to get a green build.
- **Deployment skipped:** check both repository gates, environment activation, branch/event, and server marker. Initial skips are intentional.
- **Runner queued:** verify group access, exact workflow paths/refs, labels, architecture, runner service, and environment approval. Never relax the group to permit PR workflows.
- **APP_KEY/database errors:** verify environment secrets and role credentials. Changing bootstrap variables does not rotate an existing database password.
- **Unhealthy container:** run Compose `ps` and `logs --tail 100 app` from the environment directory with `APP_IMAGE` loaded from `state/current.image`. Readiness checks both HTTP and the migrated `menus` table. Avoid dumping raw container environments or unredacted Compose configuration.
- **Origin 502:** check localhost listeners and `/up` before changing the tunnel. Check both `app` and `web` containers. Preserve the existing cloudflared service.
- **Asset errors:** rebuild via CI; Filament CSS requires Composer dependencies before Vite. Never install Node packages on the deployment runner.
- **Failed migration/rollback:** preserve volumes and backups, inspect schema compatibility, and recover under operator control. Do not run `migrate:fresh`, database resets, image pruning, or `docker compose down -v`.

Each environment has one Nginx container and one FPM container using the same image digest. Nginx receives no database or provider credentials, cannot access the database network, and does not mount the private evidence volume. A single replica means deployments have short maintenance downtime. Health checks and automatic image recovery do not replace external monitoring, disk alerts, off-server backups, or regular recovery exercises.
