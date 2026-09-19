# Hall (Event-Space) Booking Module — Implementation Plan

> **Built 2026-09-19 with deviations from this plan:** booking is **staff/department-only** (students get no `halls.*` grant — `student` role untouched), bookings are **free** (payment-intent/reconciliation/webhook routes resolve but report no charge; pricing tables informational), and approvals follow **event-type flows** (`uni_level` auto-confirms for admin/registrar; `club` = club_admin→student_affairs→registrar; `department` = hod→registrar; `general` = hall_admin). New roles: `hall_admin`, `club_admin`, `hod`, `registrar`, `student_affairs`. Migrations: `2026_09_06_100000/101000`. Code as built is authoritative; this plan remains the structural reference.

## Context

`routes/web.php` (lines 385–507) already ships a fully-specified **Hall (event-space) booking** route group (~74 route definitions under `/halls`), referencing 14 `App\Http\Controllers\Hall\*` controllers and 7 `halls.*` permissions. **None of that code exists** — `app/Http/Controllers/Hall/`, `app/Models/Hall*`, `app/Services/Hall/`, `resources/views/hall/`, and all `hall_*` migrations are absent. Existing modules (Hostel/Transport/Finance) are fully implemented; only the Hall blueprint is dead. The goal is to implement the entire module so the routes resolve, RBAC works, and every page/flow functions, matching the repo's conventions.

**Design decisions confirmed with the user:**
- **Payments follow the normal module flow** (Hostel/Transport pattern): a booking that carries a cost creates a payment intent, students pay via BillDesk, the callback marks `payment_intents.status = 'paid'` and creates a `receipts` row. **Additionally**, an admin can **manually mark any booking as paid** (university-related / understood event) — this creates a `payment_intent` with `amount = calculated_cost` (or 0 if waived), `status = 'paid'`, and a `receipts` row with `issued_at = now()` (bill time). This admin override is a separate endpoint that bypasses the gateway. So both paths exist: normal paid-by-student, and admin-marked-paid for internal events.
- **Pricing** → flexible, to cover per-event / per-hour / per-day / multi-day events: `hall_pricing.billing_mode ∈ {flat, per_hour, per_day}`; a booking spans `starts_at` → `ends_at` (can be multi-day); cost = rate × units (flat→1, per_hour→ceil(hours), per_day→ceil(days)) + amenity snapshots. Cost is the *payable amount* used by both the normal payment intent and the admin mark-paid flow.
- **Approvals** → DB-driven multi-stage: `hall_approval_flows` define ordered steps; `hall_bookings.current_step` + `hall_booking_approvals` rows drive progress.
- **Scope** → full module, all ~74 routes.

**Hard constraint:** `database/migrations/2026_08_14_210000_create_materialized_views_and_tuning.php` (lines 96–121) already guards a `mv_hall_availability` matview that requires tables `hall_bookings` and `hall_rooms` with columns `hall_room_id`, `starts_at`, `ends_at`, `status`, `reference` (booking) and `name`, `capacity` (room), using booking statuses `'confirmed'` and `'pending_approval'`. **The new schema must match these exact names/statuses.**

## Codebase conventions to follow (verified)

- **DB/migrations:** `declare(strict_types=1)`; anonymous class `return new class extends Migration`; typed closures `function (Blueprint $table): void`; `id()` + `timestamps()`; `foreignId(...)->constrained()` with explicit `restrictOnDelete`/`cascadeOnDelete`/`nullOnDelete`; `status` string columns with `->index()`. No soft deletes (use status columns).
- **RBAC is migration-owned, not seeded.** Pattern: `DB::transaction` + `DB::table(config('permission.table_names')['permissions'])->updateOrInsert(['name'=>..., 'guard_name'=>'web'], [...])`, roles likewise, then assignments via `insertOrIgnore`. `RolesAndPermissionsSeeder` is intentionally empty — do not touch it.
- **Models:** flat `App\Models` namespace; `use HasFactory`; `protected $fillable = [...]` property; `casts()` method. See `app/Models/Hostel.php`, `HostelRoom.php`.
- **Controllers:** extend `App\Http\Controllers\Controller`; thin; validate inline with `$request->validate(...)` or a Form Request; return `view('hall.x', [...])` / `back()->with('status', ...)` / `RedirectResponse`. See `app/Http/Controllers/Hostel/HostelMasterDataController.php`. Business logic in `app/Services/`.
- **Services:** `App\Services\Hall` namespace; constructor-injected `DatabaseManager`; `transaction()` + `lockForUpdate()`; throw `RuntimeException` for invalid state. See `app/Services/Hostel/HostelAllocationService.php`.
- **Views:** `@extends('layouts.app', ['title'=>..., 'pageLabel'=>...])` + `@section('content')`; reuse Tailwind class vocabulary verbatim: `page-heading`, `card`, `card-header`, `card-body`, `table-wrap`/`data-table`, `status-chip open|pending|closed`, `btn btn-primary|secondary|danger`, `stack-form`, `field`, `form-alert`, `kpi-grid`, `detail-list`, `pagination-row`, `empty-state`. See `resources/views/hostel/master/hostels.blade.php`. Admin master-data pages combine list + inline create form in one view (hostel pattern).
- **Tests:** `tests/Feature/Hall*Test.php`; `use RefreshDatabase`; `final class`; create domain rows via `Model::query()->create([...])`; `User::factory()->create([...])` + `->assignRole('hall_admin')` or `'student'`; staff identity via `app(IdentityAccountService::class)->createStaff(...)`; `$this->withoutMiddleware(PreventRequestForgery::class)` before POSTs; `->actingAs($user)->get/post(route('halls.*'))->assertOk()/assertRedirect()`; `assertDatabaseHas(...)`.
- **Nav:** hard-coded in `resources/views/layouts/app.blade.php` under `@can(...)`; add a Hall block there. `StudentNavigationService` can optionally expose hall keys. No config drives nav.

## Implementation steps

### Step 1 — Migrations (2 new files)

**`database/migrations/2026_09_05_220000_create_hall_tables.php`** (PostgreSQL + SQLite compatible):
- `halls`: `id`, `institution_id` FK(restrictOnDelete), `code`(50), `name`(180), `description` nullable, `location` nullable, `capacity` unsignedSmallInteger, `is_active` boolean default true, unique(`institution_id`,`code`), timestamps.
- `hall_rooms`: `id`, `hall_id` FK(cascadeOnDelete), `name`(120) (column MUST be `name` for the matview), `block_or_floor` nullable, `capacity` unsignedSmallInteger, `description` nullable, `status` default `'available'` index (available|maintenance|closed), unique(`hall_id`,`name`), timestamps.
- `hall_amenities`: `id`, `name`, `description` nullable, `default_price` decimal(10,2) nullable, `is_active` default true, timestamps.
- `hall_pricing`: `id`, `hall_room_id` FK(cascade), `label`(80), `amount` decimal(10,2), `billing_mode`(20) default `'flat'` (flat|per_hour|per_day), `is_active` default true, timestamps.
- `hall_room_amenity` (pivot): `id`, `hall_room_id` FK(cascade), `hall_amenity_id` FK(cascade), `is_active` default true, unique pair.
- `hall_approval_flows`: `id`, `name`(120), `description` nullable, `steps` json (ordered role labels, e.g. `["HOD","Registrar","Administrator"]`), `is_active` default true, timestamps.
- `hall_bookings`: `id`, `reference`(30) unique, `hall_room_id` FK(restrictOnDelete), `booker_id` FK(users, restrictOnDelete), `student_id` FK(student_profiles, nullOnDelete) nullable, `approval_flow_id` FK(hall_approval_flows, nullOnDelete) nullable, `event_name`(180), `purpose` text nullable, `expected_attendees` unsignedInteger nullable, `starts_at`, `ends_at` datetimes, `current_step` unsignedInteger default 0, `status`(30) default `'pending_approval'` index (pending_approval|approved|confirmed|rejected|cancelled|completed — must include `'confirmed'`/`'pending_approval'`), `payment_status`(20) default `'pending'` index (pending|paid — reflects the linked `payment_intents.status`; admin can force to paid), `notes` text nullable, timestamps, index(`hall_room_id`,`starts_at`,`ends_at`).
- `hall_booking_amenities` (booking → amenity snapshot): `id`, `hall_booking_id` FK(cascade), `hall_amenity_id` FK(restrictOnDelete), `price_at_booking` decimal(10,2), timestamps.
- `hall_booking_approvals` (multi-stage audit trail): `id`, `hall_booking_id` FK(cascade), `step_label`(80), `action`(20) (approved|rejected), `acted_by` FK(users, restrictOnDelete), `acted_at` timestamp, `notes` nullable, timestamps.
- Also add the guarded `mv_hall_availability` matview creation here (PostgreSQL-only, `if (DB::connection()->getDriverName() !== 'pgsql') return;`) so it exists after the tables do (the 210000 migration runs before these tables exist under `migrate:fresh`, so it skips them).
- `down()`: drop all created tables.

**`database/migrations/2026_09_05_221000_seed_hall_roles_and_permissions.php`** — RBAC data migration:
- Permissions: `halls.view`, `halls.book`, `halls.approve`, `halls.manage`, `halls.payments.view`, `halls.reports.view`, `halls.reports.export`.
- New role `hall_admin` = all 7 hall permissions + `profile.view` + `fees.view` + `reports.view` + `reports.export` + `payments.reconcile` (mirror `hostel_admin`).
- Grant to existing roles **additively** (use the transport-migration pattern: `updateOrInsert` perms, then `if ($permissionId !== null) insertOrIgnore` assignment rows — **do NOT `delete()` existing roles' assignments**, so we don't wipe grants from other migrations):
  - `student` → `halls.view`, `halls.book`
  - `faculty` → `halls.view`
  - `hostel_staff`, `hostel_assistant_warden`, `hostel_warden` → `halls.view`, `halls.approve`
  - `hostel_admin`, `hostel_manager` → all 7
  - `finance_officer`, `finance_manager` → `halls.payments.view`, `halls.reports.view`, `halls.reports.export`
  - `auditor` → `halls.reports.view`, `halls.reports.export`
  - `system_admin` → all 7
  - `super_admin` → all 7 (plus grant from the super-admin family style)
- `down()`: delete hall perms, the `hall_admin` role, and their `role_has_permissions` rows.

### Step 2 — Models (`app/Models/`, flat namespace, property-style fillable + `casts()`)

- `Hall` — belongsTo `Institution`; hasMany `HallRoom`.
- `HallRoom` — belongsTo `Hall`; belongsToMany `HallAmenity` (via `hall_room_amenity`); hasMany `HallPricing`; hasMany `HallBooking`.
- `HallAmenity` — belongsToMany `HallRoom`; belongsToMany `HallBooking` (via `hall_booking_amenities`).
- `HallPricing` — belongsTo `HallRoom`.
- `HallApprovalFlow` — `steps` cast to `array`; hasMany `HallBooking`.
- `HallBooking` — belongsTo `HallRoom`, `booker` (User), `student` (StudentProfile), `approvalFlow`; belongsToMany `amenities` (HallAmenity via `hall_booking_amenities`) with pivot `price_at_booking`; hasMany `approvals` (HallBookingApproval); hasMany `paymentIntents` (PaymentIntent, where `purpose_type = 'hall_booking'`); scopes for status; helper `isPaid()`.
- `HallBookingApproval` — belongsTo `HallBooking`, `actedBy` (User). casts `acted_at` datetime.

### Step 3 — Services (`app/Services/Hall/`)

- `HallBookingCostService` — `compute(HallBooking $booking): float`; unit calc by `billing_mode`; sums room pricing (active) + `price_at_booking` amenities.
- `HallAvailabilityService` — `isAvailable(HallRoom $room, $startsAt, $endsAt, ?int $excludeBookingId = null): bool` + `conflicts()` (overlap on non-cancelled bookings); feeds calendar/availability endpoints.
- `HallBookingService` — `create(array, User)`: transaction, generate `reference` (`'HLB-' . strtoupper(Str::random(10))`), availability check, persist + sync pivot amenities, apply default approval flow, status `pending_approval`, snapshot amenity prices; `update()`, `cancel()` (validating state), `destroy()` guard.
- `HallApprovalService` — `nextStep(HallBooking $booking)` from `approvalFlow.steps` vs `current_step`; `approve(booking, User, ?notes)` — record `hall_booking_approvals`, advance step; on final step `status = confirmed`; `reject(...)` → `status = rejected`.
- `HallPaymentService` — two paths:
  1. **Normal flow** — `createPaymentIntent(HallBooking $booking, int $periodId): PaymentIntent` (mirrors `HostelApplicationService::createPaymentIntent`): `PaymentIntent::create(['purpose_type' => 'hall_booking', 'purpose_id' => $booking->id, 'reference' => 'HAL-PAY-'.Str::upper(Str::random(12)), 'amount' => HallBookingCostService::compute($booking), 'status' => 'created', 'gateway' => 'billdesk'])`. Requires `booking->student_id`.
  2. **Admin mark-paid override** — `markPaid(HallBooking $booking, User $actor): void` (idempotent): set `booking->payment_status = 'paid'`; if no matching intent yet, create a `PaymentIntent` (`amount = HallBookingCostService::compute($booking)` (cost, which can be 0 for a waived/university event), `status = 'paid'`, `gateway = null`) then a `receipts` row (`issued_at = now()` = **bill time**). Record an `audit_events` entry. Both paths surface a bill in the shared payment/receipt lists. Thin `markRefunded()` helper for future use.
- `HallReportService` — queries powering bookings/utilization/financial report rows (raw Eloquent aggregates, no SQL in templates).
- `HallPdfService` — DomPDF wrappers for invoice / confirmation / receipt PDFs (`storage_path` render, `->stream()` or `download`).

### Step 4 — Form Requests (`app/Http/Requests/Hall/`)

`StoreHallRequest`, `UpdateHallRequest`, `StoreHallRoomRequest`, `StoreHallBookingRequest`, `UpdateHallBookingRequest`, `StoreHallAmenityRequest`, `StorePricingRequest`, `StoreApprovalFlowRequest`, `UpdateHallSettingsRequest`. Each: `declare(strict_types=1)`, `authorize()` via `$this->user()?->can(...)`, `rules(): array` with the `Rule::`/`exists:` constraints used in `app/Http/Requests/Hostel/StoreHostelApplicationRequest.php`.

### Step 5 — Controllers (`app/Http/Controllers/Hall/`) — 14 files

Each controller: `declare(strict_types=1)`; thin; delegates to services. Method map (matches routes exactly):

| Controller | Methods |
|---|---|
| `HallController` | `index`, `hallsList`, `showHall`, `adminIndex`, `create`, `store`, `edit`, `update`, `destroy` |
| `HallRoomController` | `index`, `show`, `indexForHall`, `createForHall`, `storeForHall`, `edit`, `update`, `destroy` |
| `HallAmenityController` | `index`, `adminIndex`, `store`, `update`, `destroy` |
| `HallCalendarController` | `index`, `events` (JSON), `checkAvailability` (JSON) |
| `HallBookingController` | `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `cancel`, `invoice`, `printInvoice`, `invoicePdf`, `confirmation`, `printConfirmation`, `confirmationPdf`, `paymentIntent` (normal flow), plus `markPaid` (admin/university settle, `permission:halls.manage` → `HallPaymentService::markPaid`) |
| `HallPaymentController` | `index`, `show`, `receipt`, `printReceipt`, `receiptPdf` (operates on `PaymentIntent` where purpose_type=`hall_booking`) |
| `HallApprovalController` | `index`, `show`, `approve`, `reject` |
| `HallReportController` | `index`, `bookings`, `utilization`, `financial`, `export`, `exportXlsx`, `exportCsv`, `bookingPdf` |
| `HallAdminDashboardController` | `index` (stats via `HallReportService`) |
| `HallPricingController` | `index`, `store`, `update`, `destroy` |
| `HallPaymentReconciliationController` | `index`, `reconcile` (mark intent paid + receipt via `HallPaymentService`) |
| `HallSettingsController` | `edit`, `update` (a small `hall_settings` key/value table seeded with defaults in the hall migration) |
| `HallApprovalFlowController` | `index`, `store`, `update`, `destroy` |
| `HallPaymentWebhookController` | `handle` (no auth; forwards to `PaymentCallbackService` + `HallPaymentService`; thin and gateway-agnostic since external gateways are disabled) |

Admin master-data views follow the hostel single-view pattern (list + inline create form) to limit file count.

### Step 6 — Views (`resources/views/hall/`, new dir) ~20 files

`index`, `halls/index`, `halls/show`, `rooms/index`, `rooms/show`, `amenities/index`, `calendar/index`, `bookings/index`, `bookings/create`, `bookings/show`, `bookings/edit`, `bookings/invoice`, `bookings/confirmation`, `payments/index`, `payments/show`, `approvals/index`, `approvals/show`, `reports/index` (tabs for bookings/utilization/financial), `admin/dashboard`, `admin/halls` (list+form), `admin/rooms` (list+form), `admin/amenities` (list+form), `admin/pricing` (list+form), `admin/payments_reconciliation`, `admin/settings`, `admin/approval_flows` (list+form). Reuse the exact Tailwind class vocabulary from the hostel views. Booking show renders the invoice with the payable cost, a "Pay" button (normal flow) when a student booker exists, and an admin **"Mark as paid"** POST button (`@can('halls.manage')`) for university events — once paid it shows the bill/receipt with bill time. `admin/payments_reconciliation` lists hall payment intents (both paths) with a mark-paid action for unpaid ones.

### Step 7 — Navigation (`resources/views/layouts/app.blade.php` + `app/Services/Navigation/StudentNavigationService.php`)

- In `layouts/app.blade.php`, add a Hall block mirroring "Hostel workspace": `@can('halls.view')` → nav item `Hall booking` → `route('halls.index')`, active on `request()->routeIs('halls.*')`; subgroup: `@can('halls.book')` → `Book a hall` (`route('halls.bookings.create')`), `Browse rooms` (`route('halls.rooms.index')`); `@can('halls.manage')` → `Manage halls` (`route('halls.admin.dashboard')`).
- Extend `StudentNavigationService::for()` return arrays (including the null-student early return) with `hallActive`/`hallOpen` keys if sub-navigation conditionals are wanted; otherwise the sidebar reads `?? false`. Keep the change minimal and additive.

### Step 8 — Tests (`tests/Feature/` + `tests/Feature/RouteBlueprintTest.php`)

- `tests/Feature/HallBookingFlowTest.php` — hall_admin creates a hall/room, student books (store → `assertDatabaseHas('hall_bookings', ['status' => 'pending_approval', 'payment_status' => 'pending'])`), admin approval advances steps to `confirmed`, then both payment paths are asserted: (a) `paymentIntent` creates a `payment_intents` row (`purpose_type='hall_booking'`, status `created`); (b) admin `markPaid` flips `payment_status='paid'` and creates a `receipts` row with `issued_at` set (bill time). Idempotency of `markPaid` asserted (second call doesn't duplicate).
- `tests/Feature/HallAdminCrudTest.php` — halls/rooms/amenities/pricing/approval-flows/settings CRUD round-trips via `route('halls.admin.*')`.
- `tests/Feature/HallAvailabilityCalendarTest.php` — overlapping booking rejected / availability endpoint JSON; conflict blocked by `HallAvailabilityService`.
- Extend `tests/Feature/RouteBlueprintTest.php` — add assertions that hall route names exist (`halls.index`, `halls.bookings.store`, `halls.admin.dashboard`, `halls.webhook`) and sensitive routes carry the right middleware (`permission:halls.book` on store, `permission:halls.payments.view` on invoice, `permission:halls.reports.export` on export) + controller bindings.
- DomPDF/print/pdf routes: assert `assertOk()` and, where load-bearing, `assertHeader('Content-Type', 'application/pdf')` (mirror `FeeLedgerReceiptFlowTest`).

### Step 9 — Docs & format

- Update `CLAUDE.md` "Hall module caveat" (remove the scaffolded-but-missing warning, replace with implemented status + the halls RBAC + billing-model note, and point to this file).
- `./vendor/bin/pint` over new files; `composer test` green; `php artisan route:list --path=halls` shows all 74.

## Key reuse pointers

- Payment link pattern: `app/Services/Hostel/HostelApplicationService.php:119-127` (`createPaymentIntent`).
- Approval/review columns pattern: `database/migrations/2026_08_14_110000_create_hostel_operations_tables.php`.
- RBAC migration template: `2026_08_14_180000_seed_transport_roles_and_permissions.php`.
- PDF/receipt rendering: `app/Controllers/Hostel/HostelReceiptController.php` + `app/Services/Hostel/HostelReceiptService.php` and transport `TransportReceiptController.php`.
- Excel export pattern: `app/Http/Controllers/Finance/FeesReportController.php` (PhpSpreadsheet).
- Admin master-data view pattern: `resources/views/hostel/master/hostels.blade.php`.

## Verification

1. `composer config:clear && php artisan migrate:fresh --force` — tables + RBAC (halls perms/roles) created; `mv_hall_availability` exists on PostgreSQL.
2. `php artisan db:seed --class=RolesAndPermissionsSeeder --force` (no-op, sanity).
3. `php artisan route:list --path=halls` — resolves all routes with no class-not-found errors.
4. `./vendor/bin/pint` — formatting.
5. `php artisan test` (whole suite) — existing tests still pass + new Hall tests green. PHPUnit runs on in-memory SQLite, exercising the SQLite-safe migrations.
6. `npm run build` before route-coverage tests (views must compile with Tailwind/Vite).
7. Manual spot check via `php artisan serve`: `GET /halls` (public browse), a booking create→approve→confirm loop, admin CRUD pages.