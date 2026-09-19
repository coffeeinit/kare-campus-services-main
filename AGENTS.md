# AGENTS.md — KARE Campus Services

> Single agent brief for this repo (merged from `CLAUDE.md` on 2026-09-19 — `CLAUDE.md` removed to avoid duplication).
> Authoritative details: `docs/consolidated-architecture.md`, `docs/hall-booking-module-plan.md`, `docs/` audit reports, `deployment/README.md`.

## 1. What this project is

**KARE Campus Services** — modular-monolith Laravel app consolidating university **Fees/Finance + Hostel + Transport** (+ planned **Hall/event-space booking**) into one platform. Greenfield migration of a legacy ~39k-line PHP system (reference only, never deployed — do not treat legacy as source of truth).

- **Stack:** PHP `^8.3`, Laravel `^13`, PostgreSQL (dev/prod), SQLite in-memory (tests), Blade + Tailwind 4 + Vite (no API service), Octane/Swoole + queue + scheduler in one container (`deployment/`).
- **Core platform (shared):** Blade auth, Spatie RBAC (migration-owned), academic identity (`users → persons → student_profiles / staff_profiles`), payments (`payment_intents → payment_events → receipts` via BillDesk `0122`), `audit_events` + `outbox_events`. Finance stays a **single shared ledger by design** (decision 2026-09-19): each department (hostel/transport/hall) is separated by RBAC + `service_type`/`source_type` scoping, not by duplicating dues/payments per module. `administration/` likewise stays cross-cutting only (identities, super-admin, roles).
- **External integrations disabled by design** until real contracts/credentials arrive (`KARE_FEES_URL`, `KARE_COE_*`, `KARE_BILLDESK_*`, `KARE_MAILER_*`). Do not invent provider payloads or reuse legacy credentials. Legacy stub services (`Hostel/TransportLegacyIntegrationService.php`) were removed 2026-09-19 (zero callers); `config/services.php` `university.*` env keys + `HostelIntegrationController@health` remain as config-only health display.
- **Layout:** `resources/views/layouts/app.blade.php` + `AppServiceProvider` view composer (`StudentNavigationService`). Nav is hard-coded with `@can(...)`.
- **Tests:** PHPUnit under `tests/Feature` + `tests/Unit`, SQLite. `php artisan test`, `php artisan test --filter=Name`.
- **Style:** `declare(strict_types=1)`, native type hints, Pint (`./vendor/bin/pint`), models use `$fillable` property + `casts()` method, `npm run build` required before route/view tests.
- **Phase:** active source-audit / architecture phase. `docs/` holds audits, parity-gap and coverage reports. Hall module route blueprint exists but is unimplemented (see §2, §3).

## 2. Route map (`routes/web.php`, ~514 lines, ~334 `Route::` calls)

Single file, all server-rendered. Pattern: `auth` + `permission:*` middleware, grouped by `prefix` + `name`.

| Prefix / name | Purpose | Key routes |
|---|---|---|
| `GET /`, `GET /health` | Overview + health | `DashboardController`, `HealthController` → `dashboard.blade.php` |
| `guest` `/login`, `/forgot-password` | Auth (legacy `login.php`) | `ModulePageController` placeholder (Identity module) |
| `auth` `/logout`, `/profile`, `/notifications` | Account | `ModulePageController`, `permission:profile.view/update` |
| `student.*` `/student` | Student workspace | `ModulePageController` + `FeesPortalController@myDues/myPayments`, `SharedReceiptController@show` |
| `student.hostel.*` `/student/hostel` | Student hostel self-service | `HostelStudentWorkspaceController@index/cycles/eligibility/allocations`, `HostelApplicationController` CRUD + `payment-intent/submit/cancel`, `HostelOperationsController` leave/attendance, `HostelPermissionController` |
| `student.transport.*` `/student/transport` | Student transport self-service | `TransportStudentController@index/create/store/show/pay/cancel/profile`, `TransportOperationsController@requestChange`, `TransportMediaController@uploadStudentPhoto`, `TransportReceiptController`, `TransportOfflinePaymentController` |
| `staff.*` `/staff` | Staff/faculty ops | Mostly `ModulePageController` placeholders; approve/reject gated by `role_or_permission:hostel.booking.approve\|transport.booking.approve`, `leave.approve`, `attendance.*`, `reports.*` |
| shared `/fees`, `/payments`, `/bills`, `/refunds`, `/reports`, `/audit`, `/users`, `/roles` | Platform aliases | `FeesPortalController`, `FeesReportController`, `ModulePageController` |
| `finance.*` `/finance` | Fees back-office (legacy `fees_head.php`, `upload_due.php`, `pg_transactions.php`) | `FeesDashboardController`, `FeesConfigurationController` (heads/schedules), `FeesPortalController` (dues/transactions/reconciliation/refunds), `FeeDueImportController` (CSV import), `FeesReportController` (export/xlsx) |
| `hostel.*` `/hostel` | Hostel back-office (legacy `add_new_hostel*`, `hostel_config*`, `get_rooms.php`, `attendance*`, `leave*`, `reports*`) | `HostelDashboardController`, `HostelCycleController` (open/close), `HostelStudentController`, `HostelLifecycleController`, `HostelApplicationController@approve/reject`, `HostelMasterDataController` (hostels/rooms/beds), `HostelChargeController`, `HostelAllocationController` (+release), `HostelOperationsController`, `HostelQrAttendanceController`, `HostelPermissionController`, `HostelConcessionController`, `HostelFeeController`, `HostelFeeConfigurationController`, `HostelReceiptController` (print/pdf), `HostelAdditionalPaymentController`, `HostelOfflinePaymentController`, `HostelIntegrationController@health`, `HostelGateController` (scan/qr-token), `HostelReportController` (daily-mess/attendance/leave/finance + export/xlsx/csv) |
| `transport.*` `/transport` | Transport back-office (legacy `route.php`, `bus_approval.php`, `booking_report.php`) | `TransportDashboardController`, `TransportOperationsController` (applications approve/reject, assign-bus, change-requests), `TransportOfflinePaymentController`, `TransportMasterDataController` (split `master/buses|stops|routes|cycles` views; `/master` redirects to buses), `TransportReportController` |
| `admin.*` `/admin` | Sysadmin | `SuperAdminDashboardController` (`permission:global.dashboard.view`), `IdentityAdministrationController` (users, identities/students/staff create), roles/academic-periods/audit/integrations = `ModulePageController` placeholders |
| `POST /payments/gateways/{gateway}/callback\|webhook` | Signed gateway callbacks (legacy `billdesk_payback.php`) | `PaymentCallbackController`, `throttle:60,1` |
| `halls.*` `/halls` (~77 routes) | **Hall/event-space booking — IMPLEMENTED 2026-09-19 (staff/dept-only, free, multistage)** | 14 `App\Http\Controllers\Hall\*` present; models `Hall*/HallBooking*`, services `HallAvailability/Booking/Approval`, views `resources/views/hall/`, migrations `2026_09_06_100000/101000`. Staff + departments book (students get no `halls.*` grant). Flows: `uni_level` auto-confirms for admin/registrar, `club` = club_admin→student_affairs→registrar, `department` = hod→registrar, `general` = hall_admin. Free model: payment-intent/reconciliation/webhook routes resolve but report no charge; pricing tables are informational only. Plan `docs/hall-booking-module-plan.md` predates this (assumed student booking + BillDesk) — code as built is authoritative. Subgroups: public browse, `calendar/events/availability`, `bookings.*` (+invoice/confirmation print/pdf + free payment-intent), `payments.*` (+receipt print/pdf), `approvals.*`, `reports.*`, `admin.*` (dashboard/halls/rooms/amenities/pricing/reconciliation/settings/approval-flows), `webhooks/{gateway}` (no-auth, acknowledged-ignored) |

`routes/console.php` schedules nightly idempotent fee jobs: `hostel:raise-dues 02:00`, `hostel:raise-bills 02:30`, `transport:raise-dues 03:00`, `transport:raise-bills 03:30` (`--limit=100 --push-external`).

### Hall route → controller → view map (all 77 `halls.*` routes)

Conventions mirrored from hostel/transport: `session('status')` flash banner, full `$errors` list, `old()` repopulation, `d M Y H:i` dates, pretty `status-chip` labels, GET `filter-bar`s, inline `DELETE` forms on admin tables. Admin screens live under `views/hall/master/`; workflow screens under `views/hall/`.

| Routes (`halls.` name) | Controller@method | View |
|---|---|---|
| `index`, `halls.index`, `halls.show` | `HallController@index`, `hallsList`, `showHall` | `hall/index`, `hall/halls/index`, `hall/halls/show` |
| `rooms.index`, `rooms.show`, `amenities.index` | `HallRoomController@index/show`, `HallAmenityController@index` | `hall/rooms/index|show`, `hall/amenities/index` |
| `calendar.index`, `calendar.events` (JSON), `availability.check` (JSON) | `HallCalendarController@index/events/checkAvailability` | `hall/calendar/index` (fetch script loads `calendar.events`) |
| `bookings.index/create/store` | `HallBookingController@index/create/store` | `hall/bookings/index` (status+type filter), `hall/bookings/create` |
| `bookings.show/edit/update/destroy/cancel` | `HallBookingController@show/edit/update/destroy/cancel` | `hall/bookings/show` (edit/cancel gated on pending), `hall/bookings/edit` |
| `bookings.invoice/invoice.print/invoice.pdf` | `HallBookingController@invoice/printInvoice/invoicePdf` | `hall/bookings/invoice` (free, DomPDF for `.pdf`) |
| `bookings.confirmation/...print/...pdf` | `HallBookingController@confirmation/printConfirmation/confirmationPdf` | `hall/bookings/confirmation` |
| `bookings.payment-intent` | `HallBookingController@paymentIntent` | no view — redirects with “free, no charge” status |
| `payments.index/show/receipt/receipt.print/receipt.pdf` | `HallPaymentController@index/show/receipt/printReceipt/receiptPdf` | `hall/payments/index|show` (intents expected empty) |
| `approvals.index/show/approve/reject` | `HallApprovalController@index/show/approve/reject` | `hall/approvals/index|show` (stage-aware forms) |
| `reports.index/bookings/utilization/financial` | `HallReportController@index/bookings/utilization/financial` | `hall/reports/index` (tabs + filter-bar) |
| `reports.export/export.xlsx/export.csv/booking.pdf` | `HallReportController@export/exportXlsx/exportCsv/bookingPdf` | file downloads (CSV/XLSX/PDF), no view |
| `admin.dashboard` | `HallAdminDashboardController@index` | `hall/master/dashboard` |
| `admin.halls.index/create/store/edit/update/destroy` | `HallController@adminIndex/create/store/edit/update/destroy` | `hall/master/halls` (list + form + delete) |
| `admin.halls.rooms.index/create/store`, `admin.rooms.edit/update/destroy` | `HallRoomController@indexForHall/createForHall/storeForHall/edit/update/destroy` | `hall/master/rooms` (list + form + delete) |
| `admin.amenities.index/store/update/destroy` | `HallAmenityController@adminIndex/store/update/destroy` | `hall/master/amenities` |
| `admin.pricing.index/store/update/destroy` | `HallPricingController@index/store/update/destroy` | `hall/master/pricing` (informational only) |
| `admin.payments.reconciliation`, `admin.payments.reconcile` | `HallPaymentReconciliationController@index/reconcile` | `hall/master/payments_reconciliation` (free, nothing to settle) |
| `admin.settings.edit/update` | `HallSettingsController@edit/update` | `hall/master/settings` |
| `admin.approval-flows.index/store/update/destroy` | `HallApprovalFlowController@index/store/update/destroy` | `hall/master/approval_flows` (steps = role labels) |
| `webhook` (no-auth) | `HallPaymentWebhookController@handle` | JSON `{status: ignored}` — gateways disabled |

## 3. Controllers (`app/Http/Controllers/`)

Thin; logic lives in `app/Services/`.

- **`Web/` (4):** `DashboardController`, `HealthController`, `ModulePageController` (generic placeholder → `module-placeholder.blade.php`), `PaymentCallbackController`.
- **`Finance/` (6):** `FeesDashboardController`, `FeesConfigurationController`, `FeesPortalController`, `FeeDueImportController`, `FeesReportController`, `SharedReceiptController`.
- **`Hostel/` (21):** `HostelDashboardController`, `HostelCycleController`, `HostelStudentController`, `HostelStudentWorkspaceController`, `HostelApplicationController`, `HostelAllocationController`, `HostelMasterDataController`, `HostelLifecycleController`, `HostelChargeController`, `HostelFeeController`, `HostelFeeConfigurationController`, `HostelConcessionController`, `HostelOperationsController`, `HostelPermissionController`, `HostelQrAttendanceController`, `HostelGateController`, `HostelReceiptController`, `HostelAdditionalPaymentController`, `HostelOfflinePaymentController`, `HostelReportController`, `HostelIntegrationController`, `HostelPageController`.
- **`Transport/` (9):** `TransportDashboardController`, `TransportStudentController`, `TransportOperationsController`, `TransportMasterDataController`, `TransportMediaController`, `TransportReceiptController`, `TransportOfflinePaymentController`, `TransportReportController`, `TransportPageController`.
- **`Administration/` (3):** `IdentityAdministrationController`, `RoleAdministrationController` (roles CRUD + permissions matrix), `SuperAdminDashboardController`.
- **`Hall/` (14 present):** `HallController`, `HallRoomController`, `HallAmenityController`, `HallCalendarController`, `HallBookingController`, `HallPaymentController`, `HallApprovalController`, `HallReportController`, `HallAdminDashboardController`, `HallPricingController`, `HallPaymentReconciliationController`, `HallSettingsController`, `HallApprovalFlowController`, `HallPaymentWebhookController` — free-booking + multistage-approval implementation (see §2).

## 4. Views (`resources/views/`, ~100 Blade files)

Base: `layouts/app.blade.php` (only file in `layouts/` — keep; every view extends it). Generic fallback: `module-placeholder.blade.php` (used by ~47 placeholder routes — not done work). Single `dashboard.blade.php` serves all roles (the former `student/dashboard.blade.php` was merged into it 2026-09-19 and `views/student/` removed — student is a role, not a module). Real views per module:

- **`dashboard.blade.php`, `welcome.blade.php`** (dashboards per module: `finance/dashboard`, `hostel/dashboard`, `transport/dashboard`, `hall/master/dashboard`, `administration/super-admin/dashboard`)
- **`finance/` (all finance screens, incl. back-office):** `dashboard`, `configuration/index`, `dues/index|import|import-show`, `transactions/index|show`, `reconciliation/index|show`, `refunds/index`, `reports/index`, `receipt`, `student/dues|payments`, `students/fees`
- **`hostel/` (all hostel screens, incl. master/config):** `dashboard`, `cycles/create|edit|index`, `students/index|show|edit`, `applications/create|edit|index|show`, `allocations/index|show`, `master/hostels|rooms|charges|close`, `fees/index|configuration`, `concessions/index`, `attendance/index|qr`, `leave/index|create`, `permissions/student|staff`, `payments/receipt|receipts|offline|additional`, `reports/index|detail|daily-mess|attendance|leave|finance`, `gate/index`, `student/workspace|allocation-show`, `integrations/health`
- **`transport/` (all transport screens, incl. split master):** `dashboard`, `student/index|create|show|profile`, `applications/index|show`, `master/buses|stops|routes|cycles` (split like hostel master; `/master` redirects to buses), `change-requests/index`, `payments/receipt|receipts|offline`, `reports/index`
- **`administration/` (cross-cutting only):** `super-admin/dashboard`, `identities/index|show|student-create|staff-create`, `roles/index|permissions` (full roles CRUD: create/update/delete + permission matrix; `student` role protected)
- **`hall/` (26 files — ALL hall screens incl. master, staff/dept-only):** `index`, `halls/index|show`, `rooms/index|show`, `amenities/index`, `calendar/index`, `bookings/index|create|show|edit|invoice|confirmation`, `payments/index|show`, `approvals/index|show`, `reports/index` (tabs), `master/dashboard|halls|rooms|amenities|pricing|payments_reconciliation|settings|approval_flows`

Tailwind vocabulary to reuse: `page-heading card card-header card-body table-wrap data-table status-chip btn btn-primary|secondary|danger stack-form field form-alert kpi-grid detail-list pagination-row empty-state`.

## 5. Common commands (from former CLAUDE.md)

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

Production serves through **Octane** (`php artisan octane:start --server=swoole`) with a queue worker and scheduler, all in one container under supervisord — see `deployment/`. After changing middleware or route-level config in a running Octane deployment, remember to restart Octane (config/route/view are cached at deploy time).

## 6. Architecture (from former CLAUDE.md)

### Modular monolith boundaries

All modules live in one Laravel app; separation is by directory convention, not separate packages:

- **Controllers** — `app/Http/Controllers/{Web,Finance,Hostel,Transport,Administration,Hall}` (Hall = 14 controllers, staff/dept-only free booking). Controllers are thin; business logic lives in services.
- **Services** — `app/Services/{Finance,Hostel,Identity,Navigation,Payments,Transport,Hall}` hold the domain/transactional logic (e.g. `HostelAllocationService`, `PaymentCallbackService`, `TransportFeeBatchService`, `HallBookingService`, `HallApprovalService`). Controllers and templates should not issue raw SQL.
- **Models** — `app/Models/` is a **flat** namespace (`App\Models`) shared by all modules; domain prefixes are by class name (e.g. `HostelAllocation`, `TransportBooking`, `FeeDue`, `HallBooking`).
- **Views** — `resources/views/{finance,hostel,transport,student,administration,hall}`; Blade with Tailwind. Base layout is `layouts.app` and is populated by `AppServiceProvider` via a view composer (`StudentNavigationService`).
- **Routes** — single `routes/web.php` (~510 lines, 329 `Route::` calls). All web routes are grouped under `auth` plus a Spatie `permission:*` middleware, then `prefix`ed and `name`d by module (e.g. `/student/hostel`, `/finance`, `/hostel`, `/transport`, `/admin`, `/halls`). `routes/console.php` schedules the nightly fee-raising commands.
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
- Hall bookings are **free** (staff/dept-only, no student grant): payment-intent/reconciliation/webhook routes resolve but report no charge; pricing tables are informational. Plan `docs/hall-booking-module-plan.md` assumed student booking + BillDesk — code as built is authoritative.

### External integrations (held-off by design)

Legacy Fees/COE/BillDesk/mailer integrations were stubbed in `app/Services/*/...LegacyIntegrationService.php` (removed 2026-09-19 — zero callers) and are gated behind `env()` values (`KARE_FEES_URL`, `KARE_COE_*`, `KARE_BILLDESK_*`, `KARE_MAILER_*`, see `.env.example` and `config/services.php` `university`). They are intentionally **disabled** until real contracts/credentials are supplied — do not guess provider payloads or reuse any credentials from the legacy source.

### Runtime environment: TOML config loader + metrics

- **TOML env loading happens before the framework boots.** `bootstrap/app.php` `require`s `bootstrap/load-toml-env.php` before creating the Application. When `ENV_TOML_PATH` is set (systemd/container env, e.g. `/etc/booking/booking.toml` in the container) it parses the TOML with a small hand-rolled parser and flattens it to env vars by upper-casing dots — `[app] app_secret` → `APP_APP_SECRET`, `[database] host` → `DATABASE_HOST`. Real process env wins over TOML values. If `ENV_TOML_PATH` is unset it falls back to `.env` silently.
- **Prometheus metrics are exposed app-side.** `App\Http\Middleware\PrometheusMetrics` is appended to the `web` group in `bootstrap/app.php`. It serves the OpenMetrics `/metrics` endpoint (in-memory `CollectorRegistry`, per-Octane-worker scratch — scrape for current values, don't expect cross-worker rollups).

## 7. Deployment (Docker)

Deployable runtime in `deployment/` — standalone-per-service Compose (no root compose file):

- `booking-app/` — one container running Octane (swoole, `:8000`) + queue worker + scheduler under supervisord; entrypoint waits for pgbouncer+redis, runs migrations, then `config:cache`/`route:cache`/`view:cache`. Config from `booking-app/booking.toml` via TOML loader.
- `traefik/` — reverse proxy with auto-SSL.
- `postgres/`, `redis/`, `pgbouncer/` — DB, cache/queue, pooler (`:6432`).
- `prometheus/`, `grafana/`, `infra-metrics/` — metrics + dashboards (scrape `/metrics` on :8000).
- Networks: `booking-network` (live path) + `monitoring-network` (metrics only). See `deployment/README.md`.

## 8. Other markdown files available (do not delete)

- **`README.md`** (root) — one-paragraph project pointer to `docs/`. Keep.
- **`deployment/README.md`** — Docker topology, mermaid diagram, per-service run instructions. Keep.
- **`docs/` (24 files, audit source of truth — keep all):**
  - `consolidated-architecture.md` — authoritative architecture.
  - `hall-booking-module-plan.md` (145 lines) — Hall build plan, source of truth for `halls.*`.
  - `route-feature-blueprint.md`, `laravel-route-view-audit.md` — route/view audits.
  - `fees-file-coverage-matrix.md`, `fees-legacy-parity-gap-report.md` — Fees coverage/gaps.
  - `hostel-*` (9 files: complete-php-inventory, coverage-comparison, file-coverage-ledger/matrix, implementation-status, legacy-parity-gap, local-runbook, page-function-coverage, remaining-legacy-findings, untracked-ajax-findings) — Hostel parity/coverage + local demo seeds.
  - `transport-file-coverage-matrix.md`, `transport-legacy-parity-gap-report.md` — Transport coverage/gaps.
  - `audit-key-findings.md`, `final-laravel-codebase-audit.md`, `legacy-source-map.md`, `legacy-workflow-reference.md`, `sis-architecture-recommendation.md`, `fees-file-coverage-matrix.csv` — audit background.
- Only `CLAUDE.md` was merged/deleted. Nothing else was removed.

## 9. How to work here

1. Add capabilities with a **migration** (permission + role grants), thin controller, service transaction, Blade view reusing the Tailwind vocabulary, `permission:*`-gated route.
2. Never add raw SQL to controllers/views; never reuse legacy credentials; never guess gateway payloads.
3. Read the module's parity-gap/coverage doc in `docs/` before extending it; `docs/hostel-local-runbook.md` for demo seeds (`student.demo@kare.edu` / `hostel.admin@kare.edu` / `ChangeMe!2026`).
4. Run `php artisan test`, `./vendor/bin/pint`, `npm run build` after view changes; restart Octane after middleware/route config changes in deploy.
5. Models: `$fillable` property + `casts()` method. `scripts/` holds standalone verification scripts (not commands).
