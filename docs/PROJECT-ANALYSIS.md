# Project analysis

The existing application structure, screens, authorization, payment reconciliation, and PostgreSQL business rules are retained. Infrastructure changes add deployment packaging and HTTPS URL handling. The previously uncommitted application work is included in the publication rather than discarded.

| Area | Existing implementation | Deployment treatment |
| --- | --- | --- |
| Backend | Laravel 12, PHP, Filament 5, Livewire | PHP-FPM and Nginx containers sharing one immutable Alpine-based artifact |
| Frontend | Blade, Tailwind 4, Vite 8 | Node 22 build stage; production assets in runtime image |
| Database | PostgreSQL schema, PL/pgSQL functions, 7 migrations | PostgreSQL 17, independent database/role/volume per environment |
| Ordering | State transitions, delivery, totals, notifications | Preserved; tested against PostgreSQL |
| Payments | Manual verification and Midtrans Sandbox | Keys injected at runtime; no live endpoint enabled |
| Authentication | Separate customer/admin guards, Google OAuth, 2FA | Stable unique APP_KEY, secure host-only cookies, environment-specific OAuth |
| Documents | dompdf, snapshots, private evidence | Private persistent `storage/app`; no direct evidence URL |
| Catalogue | Database menu management and static seed packages | Committed pricelist photos; separate persistent uploaded menu photos |
| Consultation | Local budget ranking, optional Groq API | Optional server-side key; no frontend secret |
| Tasks | Synchronous queue; no registered schedule | No unnecessary worker or scheduler service |

Build commands are `composer install`, `npm ci`, and `npm run build`. The Filament CSS imports files from `vendor`, so Composer installation must precede the Vite build. Composer post-autoload scripts publish Filament assets into the image. There are no application TypeScript files or existing type-check commands.

The initial schema is `database/store.sql`; `database/drop-store.sql` is its migration reversal, not a database dump. `database/sql` contains versioned migration SQL. Test SQL uses synthetic fixtures. The menu migration seeds catalogue products only; no production users or orders are seeded. Create an administrator interactively with `store:admin`.

Runtime configuration comprises Laravel application/session/database settings, `OWNER_WHATSAPP`, `PAYMENT_METHODS`, `CATALOG_CACHE_SECONDS`, Google OAuth settings, `MIDTRANS_SANDBOX_SERVER_KEY`, and optional Groq settings. `.env.*.example` documents names without actual values. `DB_ADMIN_PASSWORD` is reserved for database bootstrap/backup; the application connects as a non-superuser database owner. Schema ownership is necessary for the existing migrations and SQL functions.

Composer security findings in Laravel, Guzzle, and Carbon were addressed with compatible dependency updates. The dependency resolution platform is PHP 8.4.1, matching the runtime baseline. CI fails on dependency advisories rather than hiding them.

Storage has three persistent purposes: private/public application uploads, sessions, and admin menu images. Framework caches and compiled views are recreated for every release. Nginx has no database credentials and cannot join the database network; it mounts only public uploads read-only; private payment evidence is not mounted. Both Nginx and FPM use the same image digest to keep code and assets synchronized. The production container has no `.env`, Git history, development dependencies, or Node installation in its image. Configuration is cached only after runtime variables are injected.

HTTPS route generation follows `APP_URL`; it does not require trusting arbitrary forwarding headers. `TRUSTED_PROXIES` is optional and should only contain verified proxy IPs/CIDRs. Both origins use distinct secure, host-only session cookies.

Operational limits: single application replica per environment, short maintenance downtime during migrations, no database rollback automation, no real-payment support, and off-server backup/monitoring policies requiring operator configuration. Immutable image digests make deployments reproducible; rebuilding the same commit later can pick up OS package security updates, so CI promotes the already-tested image rather than rebuilding it on the server.

The runtime uses supported Alpine 3.25 packages after Debian image scans reported unpatched HIGH/CRITICAL OS findings. Build tools are removed after extension compilation. The scanner still fails on all HIGH/CRITICAL findings, including unfixed findings; no advisory suppressions are added.
