# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

KARE Campus Services is a **modular monolith** Laravel application that consolidates a university's Fees, Hostel, and Transport services into one platform. It is a greenfield migration of a legacy (~39k-line) PHP system: the old code is referenced for archaeology only, never deployed, and must not be treated as the source of truth for production behavior. The platform core (blade auth, RBAC, academic directory, payments, audit, fees) is intended to be shared across the three service modules.

The repository is in an active **source-audit / architecture phase**. `docs/` holds the authoritative audit and architecture documents (`consolidated-architecture.md`, per-module parity-gap and coverage reports, `hostel-local-runbook.md`). **Do not invent or guess external provider contracts** — the application intentionally ships with external integrations disabled until real schemas, URLs, and credentials are provided.

## Common commands

Environment: PHP ^8.3, Laravel ^13, PostgreSQL for normal dev, in-memory SQLite for tests. Frontend is server-rendered Blade + Tailwind 4 + Vite (minimal JS); there is no API service.

```bash
# Setup (fresh checkout)
composer setup                    # install, copy .env, key:generate, migrate, npm build
# or manually: composer install && cp .env.example .env && php artisan key:generate

# Database (PostgreSQL per .env; SQLite is the fallback default)
php artisan migrate:fresh --force
# RBAC is created by the versioned migrations — RolesAndPermissionsSeeder is intentionally EMPTY
php artisan db:seed --class=RolesAndPermissionsSeeder --force
# Optional local demo data (test credentials: student.demo@kare.edu / hostel.admin@kare.edu, password ChangeMe!2026)
php artisan db:seed --class=HostelLocalDataSeeder --force
php scripts/verify_hostel_schema.php && php scripts/verify_hostel_rbac.php

# Tests (PHPUnit, in-memory SQLite, configured in phpunit.xml)
php artisan test                  # whole suite
php artisan test --filter=HostelConcessionFlowTest   # single file
php artisan test --filter=test_xyz                  # single method
composer test                     # config:clear + artisan test

# Lint / format
./vendor/bin/pint                 # Laravel Pint; fixes style in place

# Frontend
npm run dev                       # Vite dev server (HMR)
npm run build                     # production build (required before route test can serve compiled views)

# Run
php artisan serve
php artisan route:list --path=hostel
php artisan optimize:clear
```

## Architecture

### Modular monolith boundaries

All modules live in one Laravel app; separation is by directory convention, not separate packages:

- **Controllers** — `app/Http/Controllers/{Web,Finance,Hostel,Transport,Administration}`. There is also a `Hall` (event-space) booking controller set. Controllers are thin; business logic lives in services.
- **Services** — `app/Services/{Finance,Hostel,Identity,Navigation,Payments,Transport}` hold the domain/transactional logic (e.g. `HostelAllocationService`, `PaymentCallbackService`, `TransportFeeBatchService`). Controllers and templates should not issue raw SQL.
- **Models** — `app/Models/` is a **flat** namespace (`App\Models`) shared by all modules; domain prefixes are by class name (e.g. `HostelAllocation`, `TransportBooking`, `FeeDue`).
- **Views** — `resources/views/{finance,hostel,transport,student,administration}`; Blade with Tailwind. Base layout is `layouts.app` and is populated by `AppServiceProvider` via a view composer (`StudentNavigationService`).
- **Routes** — single `routes/web.php` (~500 lines). All web routes are grouped under `auth` plus a Spatie `permission:*` middleware, then `prefix`ed and `name`d by module (e.g. `/student/hostel`, `/finance`, `/hostel`, `/transport`, `/admin`). `routes/console.php` schedules the nightly fee-raising commands.
- **Admin commands** — `app/Console/Commands/*` (`RaiseHostelDues`, `RaiseHostelBills`, `RaiseTransportDues`, `RaiseTransportBills`). Idempotent, take `--limit=100` and `--push-external`; scheduled `dailyAt('02:00')`–`03:30` in `routes/console.php`.

### Identity model

Every user is linked to an academic identity via `persons`:
`User.person_id → persons` (soft-deleted) → `student_profiles` / `staff_profiles` (each unique per person). `User::isStudentAccount()/isStaffAccount()` check active identities. `EnsureIdentityRoleBoundary` middleware (registered in `bootstrap/app.php`, appended to the `web` group) **enforces that an account cannot be both student and staff**, that students only hold the `student` role, and that staff cannot use the `student` role — it `abort(403)`s on violations.

### RBAC (Spatie Permission)

- `spatie/laravel-permission` provides the `permission:` / `role:` middleware aliases, registered in `bootstrap/app.php` (Laravel 11+ style — there is **no** `app/Http/Kernel.php`; middleware config lives in `bootstrap/app.php`).
- **Roles, permissions, and role→permission assignments are owned by versioned migrations**, not seeders. `RolesAndPermissionsSeeder` exists only to satisfy a convention and is intentionally empty. When adding a capability, add a migration that creates/grants the permission.
- Route access is permission-gated; e.g. `/hostel` group requires `permission:hostel.booking.view`, `/admin` requires `permission:global.dashboard.view`.

### Payments, audit, and outbox (shared platform)

- `payment_intents` (server-generated unique `reference`, explicit `status` state machine) → `payment_events` (immutable gateway events, unique `gateway_event_id`, raw payload protected) → `receipts` (one per intent). Gateways are BillDesk (`0122` request type) via `config/services.php` `university.billdesk`.
- A successful fee/hostel/transport transaction publishes an `outbox_events` row (for notifications/external sync) and records `audit_events` (actor, before/after JSON, request id).
- This replaces legacy hidden flags (e.g. `bill_generated`) and repurposed fields — do not reintroduce them.

### External integrations (held-off by design)

Legacy Fees/COE/BillDesk/mailer integrations live in `app/Services/*/...LegacyIntegrationService.php` and are gated behind `env()` values (`KARE_FEES_URL`, `KARE_COE_*`, `KARE_BILLDESK_*`, `KARE_MAILER_*`, see `.env.example` and `config/services.php` `university`). They are intentionally **disabled** until real contracts/credentials are supplied — do not guess provider payloads or reuse any credentials from the legacy source.

## Conventions & gotchas

- `declare(strict_types=1)` and native type hints on methods are the norm in migrations, middleware, and services.
- Models use the modern PHP-attribute style for fillable/hidden (`#[Fillable([...])]`, `#[Hidden([...])]`) rather than `$fillable`/`$hidden` properties, and `casts()` methods — match that style in new models.
- Frontend assets are compiled with Vite (`resources/css/app.css`, `resources/js/app.js`); after editing Blade/Tailwind, `npm run build` before relying on `php artisan test` route coverage (which asserts views compile).
- Tests are PHPUnit under `tests/Feature` (flow/RBAC tests) and `tests/Unit`. They run on in-memory SQLite regardless of your `.env` connection.
- `scripts/` contains standalone PHP verification/inventory scripts (not Laravel commands) and generated-audit tooling; `docs/` contains the authoritative audit reports — read a module's parity-gap/coverage doc before extending it to see what legacy behavior is still unmapped.
