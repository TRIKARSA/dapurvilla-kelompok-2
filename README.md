# DapurVilla — Kelompok 2

[![CI](https://github.com/TRIKARSA/dapurvilla-kelompok-2/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/TRIKARSA/dapurvilla-kelompok-2/actions/workflows/ci.yml)
[![Staging CI](https://github.com/TRIKARSA/dapurvilla-kelompok-2/actions/workflows/ci.yml/badge.svg?branch=develop)](https://github.com/TRIKARSA/dapurvilla-kelompok-2/actions/workflows/ci.yml)

DapurVilla is Kelompok 2's catering ordering application. Customers browse packages, manage delivery addresses, place and track orders, and obtain payment documents. The Filament administration panel manages menus, fulfillment, payments, and receipts.

| Environment | URL | Branch |
| --- | --- | --- |
| Production | https://dapurvilla.trikarsa.top | `main` |
| Staging | https://staging-dapurvilla.trikarsa.top | `develop` |

These are the intended deployment addresses. Publishing this repository does not activate either environment. Repository visibility is public at the owner's request.

## Stack and features

PHP 8.4.1+, Laravel 12, Filament 5, Livewire, PostgreSQL 17, Vite 8, Tailwind CSS 4, and Node.js 22. Composer and npm dependencies are locked. PostgreSQL functions enforce order transitions, payment verification, refunds, and document snapshots.

- Customer and admin authentication, Google OAuth, and two-factor authentication.
- Database-backed menu catalogue, cart, repeat orders, delivery and pickup.
- Order timeline, notifications, customer profiles, and private addresses.
- Manual payment evidence, Midtrans Sandbox, and PDF/thermal receipts.
- Budget-based catering consultation with optional Groq integration.

Midtrans uses Sandbox endpoints in the existing application in both environments. Real payment processing requires a separately reviewed application change and explicit authorization.

## Local installation

Install PHP 8.4.1+ with `pdo_pgsql`, `intl`, `gd`, `zip`, `bcmath`, `mbstring`, `dom`, `curl`, and `fileinfo`; Composer 2; Node.js 22; and PostgreSQL 17. Use a new local database, never a production database.

```bash
git clone https://github.com/TRIKARSA/dapurvilla-kelompok-2.git
cd dapurvilla-kelompok-2
cp .env.example .env
composer install
npm ci
php artisan key:generate
```

Create a local PostgreSQL login and database. `createuser --pwprompt dapurvilla` prompts for its password; run it as a PostgreSQL administrator. Then run `createdb --owner=dapurvilla dapurvilla`. Set the matching `DB_*` values in `.env`.

```bash
php artisan migrate
php artisan store:admin admin@example.com
npm run build
php artisan serve --host=127.0.0.1 --port=8001
```

Open http://127.0.0.1:8001. For asset development, run `npm run dev` in a second terminal. Google login needs a configured OAuth client and the exact callback URL from `.env.example`. Optional provider keys may remain empty; their provider-dependent features require configuration. Never copy real user data into staging or tests.

## Validation

Create a separate empty database `dapurvilla_test` accessible by your local login. Override `DB_DATABASE`, `DB_USERNAME`, and other connection settings when testing. SQL lifecycle tests start their own disposable PostgreSQL cluster and require PostgreSQL server binaries (`pg_config`, `initdb`, `postgres`).

```bash
composer validate --strict
npm run build
DB_DATABASE=dapurvilla_test composer test
bash tests/compose.sh
bash tests/deploy.sh
```

`tests/compose.sh` requires Docker Compose and Python 3; it validates isolation without starting services or reading the real `.env`. The image job also runs both isolated Compose environments, all migrations, readiness probes, non-root checks, and backup validation using disposable test credentials. CI also checks PHP syntax, shell scripts, workflow syntax, dependency advisories, source/history secrets, container builds, and runtime image vulnerabilities. The project has no TypeScript or existing static type-checker configuration; PHP syntax and behavioral tests are enforced without introducing an artificial type-check step.

## Contributing

Start `feature/*` and `fix/*` branches from `develop`, then open a pull request to `develop`. Promote reviewed changes through a pull request from `develop` to `main`. Start `hotfix/*` from `main` for urgent fixes, then merge the fix back into `develop`.

Pull requests need passing CI and a reviewer. Describe changed behavior, validation, and migration compatibility. Infrastructure and schema changes require code owner review. Keep migration files immutable after release; use new migrations for later changes. Never force-push protected branches or commit credentials, dependencies, build output, uploads, or database dumps.

See [deployment and server setup](docs/DEPLOYMENT.md), [CI/CD and branch protections](docs/CI-CD.md), [project analysis](docs/PROJECT-ANALYSIS.md), and [application details](docs/APPLICATION.md). Existing [feature audit](docs/AUDIT-FITUR.md) and [menu catalogue contract](docs/KATALOG-MENU.md) remain available.
