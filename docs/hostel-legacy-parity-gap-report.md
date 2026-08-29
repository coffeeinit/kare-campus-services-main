# Hostel Legacy-to-Laravel Parity Gap Report

## Scope and evidence

This comparison uses the original legacy Hostel archive at `legacy-source/legacy-source-archive.zip`, which contains **109 legacy PHP/HTML entry-point files**, and compares it with the current Laravel routes, controllers, services, Blade views, migrations, permissions, and PostgreSQL tests.

The current Laravel verification suite relevant to Hostel and shared identity/RBAC behavior passes with **20 tests and 68 assertions**. The full application suite passes with **25 tests and 128 assertions**.

## Fully represented and verified core areas

| Legacy capability | Laravel representation | Status |
|---|---|---:|
| Student Hostel registration/application | Student Hostel application routes, controller, service, Blade views, booking cycles, preferences, and database tables | Verified |
| Hostel selection and eligibility | Cycle/eligibility routes and student workspace | Verified for implemented rules |
| Room and bed allocation | Allocation controller/service, rooms/beds tables, allocation views, bed status transitions | Verified |
| Room change/release | Allocation update/release flow and services | Implemented; targeted coverage should be expanded |
| Hostel master data | Hostels, rooms, charges, cycle, and close-management controllers/views | Verified for concrete routes |
| Student leave | Student leave routes, views, database table, and permissions | Verified for concrete routes |
| Staff leave approval/rejection | Dedicated Hostel operations controller, routes, views, and permissions | Verified for concrete Hostel routes |
| Attendance and QR attendance | Dedicated attendance and QR controllers, views, tables, and permissions | Verified for concrete routes |
| Gate and QR gate access | Gate controller, gate views, access-log table, and role permission | Verified for concrete routes |
| Hostel fee configuration and dues | Fee controllers, charge types, fee-batch service, shared fee ledger, and migrations | Verified for implemented flow |
| Online payment intents and callbacks | Shared payment intent/callback service with HMAC validation and idempotency | Verified locally with signed callback tests |
| Offline payments | Hostel offline-payment controller, views, migrations, approval/rejection routes | Concrete implementation exists; expand workflow tests |
| Receipts and PDF printing | Hostel receipt service/controller, receipt views, PDF route, and Dompdf | Verified |
| Finance and attendance reports | Dedicated report controller, views, CSV/XLSX/PDF-related routes where concrete | Verified for concrete routes |
| Student/staff permissions and role boundaries | Migration-owned roles/permissions, identity separation, middleware, sidebar gating | Verified |

## Functions that are partial or not yet equivalent to legacy behavior

### 1. Concession management

The legacy archive contains `add_concesion_back.php`, `add_concesion_types.php`, and `add_concession.php`. Laravel now has dedicated `HostelConcessionType` and `HostelConcession` models, migration tables, `HostelConcessionController`, Blade view, role-protected routes, and PostgreSQL coverage for type creation and register-number concession recording. This area is now **implemented for the core CRUD flow**; legacy-specific discount side effects against external fee systems still require separate integration verification.

### 2. Assistant-warden assignment workflows

The legacy archive contains `allot_asst_warden.php`, `allot_asst_warden_back.php`, `assign_aw_back.php`, and `assign_aw_fa.php`. Laravel now persists room-scoped assistant-warden assignments through `hostel_staff_assignments.room_scope`, validates the assignment form, and verifies the route/database flow. The core assignment record workflow is **implemented**; staff lookup/details AJAX and room-range expansion semantics still need dedicated tests if exact legacy UI behavior is required.

### 3. Legacy AJAX handlers

The legacy archive contains AJAX handlers for room details, bed details, registration, fee updates, gate actions, allocation, and XLS exports. Laravel generally normalizes these into regular controller/service routes rather than preserving AJAX filenames. The data model and several replacement routes exist, but not every legacy AJAX operation has an individually tested equivalent endpoint. These are **normalized but incompletely proven**, especially dynamic room/bed lookup and fee-update interactions.

### 4. Legacy payment gateway variants and reconciliation operations

The legacy archive contains multiple BillDesk query, callback, auto-clear, additional-payment, and payment-test files. Laravel consolidates these into a shared HMAC-signed callback and payment-event model. The core callback, status transition, and idempotency behavior is verified, but gateway-specific production behavior, legacy auto-clear semantics, additional-payment gateway branches, and real external gateway smoke tests are not fully proven. This is **architecturally consolidated and locally verified, but not complete external parity**.

### 5. Legacy fee-status mutation and batch scripts

The legacy archive contains `update_fee_status.php`, `update_fee_status_back.php`, `run_due_raise.php`, and `run_bill_raise.php`. Laravel now has a dedicated, role-protected Hostel fee-status update route with amount/status validation, plus Hostel fee-batch services and scheduled due/bill processing. The tested manual status path and idempotent due generation are **implemented**; external batch-push edge cases remain integration work.

### 6. Legacy integration, mail, and COE behavior

The legacy archive contains `call_api.php`, `coe_api.php`, and `newmailfunction.php`. Laravel has `HostelLegacyIntegrationService` and an integration-health view, but the audit does not prove that every legacy outbound API call, mail template, retry behavior, and COE synchronization operation has a dedicated production implementation. This is **partial**.

### 7. Legacy authentication/session and user registration details

The legacy archive contains `login.php`, `offline_login.php`, `refresh_session.php`, `user_registration.php`, and `user_registration_back.php`. Laravel replaces these with framework authentication and unified student/staff identity management. The security architecture is stronger and the identity boundaries are tested, but exact legacy session-refresh behavior and every legacy registration field/side effect have not been proven one-for-one. This is **security-modernized but not file-for-file parity**.

### 8. Generic approval, staff operations, audit, and administration routes

Some generic routes remain backed by `ModulePageController`, including general approval endpoints, generic leave/attendance/report routes, staff shortcuts, and audit routes. These have route names and permission gates but do not yet provide dedicated legacy-equivalent handlers. If any of these routes are counted as part of Hostel legacy parity, they are **not complete**.

## Final conclusion

The **core Hostel booking, allocation, operations, fees, payments, receipts, PDF, attendance, leave, gate, reports, identity, and RBAC flows are available in Laravel and pass the current PostgreSQL verification**.

The system is not yet a complete one-to-one recreation of all 109 legacy entry-point files. The main remaining parity work is exact legacy discount propagation into external fee systems, assistant-warden lookup/details and room-range expansion semantics, dynamic legacy AJAX equivalents, gateway-specific payment branches, external integration/mail/COE behavior, exact legacy session/registration side effects, and replacement of any generic `ModulePageController` route that is intended to represent a real Hostel feature.
