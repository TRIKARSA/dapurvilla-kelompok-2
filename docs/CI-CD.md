# CI/CD

```mermaid
flowchart TD
    PR[Pull request to main or develop] --> CI[GitHub-hosted CI]
    PUSH[Push to main or develop] --> CI
    CI --> VERIFY[Locked install · lint · tests · migrations · asset build]
    VERIFY --> SECURITY[Dependency audit · full history and source secret scan]
    SECURITY --> IMAGE[Container build and Trivy scan]
    IMAGE --> GATE{Trusted push and activation gates?}
    GATE -->|No| STOP[Validation complete; no deployment]
    GATE -->|develop| REG[Push SHA-tagged image to GHCR]
    GATE -->|main| REG
    REG --> STAGE[Staging environment: develop only]
    REG --> APPROVAL[Production environment: required reviewer]
    APPROVAL --> PROD[Production environment: main only]
    STAGE --> RUNNER[Restricted self-hosted runner group]
    PROD --> RUNNER
    RUNNER --> BACKUP[Lock environment · pull digest · backup]
    BACKUP --> MIGRATE[Migrate · start application]
    MIGRATE --> HEALTH{HTTP and database readiness}
    HEALTH -->|Pass| SAVE[Record current and previous digests]
    HEALTH -->|Fail| ROLLBACK[Restore previous application image]
```

`ci.yml` runs on pushes and pull requests targeting `main` and `develop`. `deploy-staging.yml` and `deploy-production.yml` are reusable workflows called only after the image job succeeds. They have no pull request or independent dispatch trigger. The same validated image is published under the full Git SHA and deployed by registry digest. Pull requests receive no package publication or deployment credentials.

Deployment is opt-in. Repository variables `DEPLOYMENTS_ENABLED` and `RUNNER_RESTRICTIONS_CONFIGURED` must both equal `true`. Each GitHub Environment additionally needs `DEPLOY_ENABLED=true`, a configured `ENV_FILE` secret, and the server-side `state/deployment-enabled` marker. Production also needs `PRODUCTION_APPROVAL_CONFIGURED=true` and actual GitHub reviewer protection. Variables alone are not an authorization boundary; environment policies and runner-group restrictions provide that boundary.

There is one concurrency group per environment, cancellation is disabled, and scripts also take a filesystem lock. A failed health check fails the workflow even when application recovery succeeds. CI and container jobs have separate timeouts and minimum token permissions. Third-party actions are pinned to full commit SHAs; scanner archives are checksum-verified. Dependabot proposes dependency/action/container updates.

## Branch protections

Apply these settings to both `main` and `develop` after the initial branches exist:

- Require a pull request, one approving review, code owner review, and approval after the last push.
- Dismiss stale reviews, resolve conversations, and require an up-to-date branch.
- Require `Application and infrastructure` and `Container build and scan` checks from CI.
- Enforce for administrators, disallow deletion and force pushes.

`main` is production; `develop` is staging; use `feature/*`, `fix/*`, and `hotfix/*` as described in the README. CODEOWNERS currently names `@mekoid`; replace or extend it with the actual team reviewers as members are added.

On a maintainer workstation with `gh` authenticated as a repository administrator:

```bash
for branch in main develop; do
  gh api --method PUT "repos/TRIKARSA/dapurvilla-kelompok-2/branches/$branch/protection" --input deploy/branch-protection.json
done
```

The repository is public at the owner's request. Public visibility allows branch protections and environment approval on the current plan. Changing back to private may require a plan upgrade; verify the protections again before enabling delivery.

## Runner access is mandatory

Use an **organization** runner group named `dapurvilla-deploy`, selected repository access to this repository only, public repository access enabled, and selected workflow access restricted to:

```text
TRIKARSA/dapurvilla-kelompok-2/.github/workflows/deploy-staging.yml@refs/heads/develop
TRIKARSA/dapurvilla-kelompok-2/.github/workflows/deploy-production.yml@refs/heads/main
```

Do not register a repository-level runner or use an unrestricted group for this public repository. A pull request author can change workflow YAML in their branch; a `runs-on` label or an `if` condition alone cannot enforce the boundary. GitHub must reject runner jobs from all other workflows and refs. Deployment workflows additionally check the caller's event/ref before running commands.

The current CLI token cannot configure organization runner groups without `admin:org`. An organization administrator must complete the [exact setup](DEPLOYMENT.md). Do not enable `RUNNER_RESTRICTIONS_CONFIGURED` until the restrictions have been independently verified. If the organization plan cannot restrict workflow access, leave delivery disabled and use operator-run deployment after CI.

GitHub documents [runner group workflow restrictions](https://docs.github.com/en/actions/how-tos/manage-runners/self-hosted-runners/manage-access) and [risks of self-hosted runners](https://docs.github.com/en/actions/reference/security/secure-use). Docker access on the runner is effectively host administrator access. Restrict who can merge protected workflow changes, dedicate the runner to DapurVilla, and never run dependency installation or application tests on it.

## Database changes and recovery

All releases back up the database and uploaded files before `migrate --force`. Migrations must be compatible with both current and previous images. Review destructive DDL and schedule a maintenance window before merging. The scripts put an existing application into maintenance mode before backup/migration and recreate it afterward. `DAPURVILLA_DEPLOY_BASE` is overridden only by the isolated test harness; normal deployment uses `/opt/dapurvilla`. Failure-path tests cover successful deployment, backup failure, migration failure, readiness failure, and an unsuccessful first release. They do not automatically run migration `down()` methods, reset databases, prune images, or delete volumes.

Automatic rollback restores the old **application image only** (both Nginx and FPM containers). Its configuration and the migrated database remain current. Schema incompatibility can make image recovery fail; the workflow then reports a critical failure and requires an operator. Restore a database only after assessing writes and external payment state. Backups are sensitive, local, and not a substitute for encrypted off-server copies and restore drills.
