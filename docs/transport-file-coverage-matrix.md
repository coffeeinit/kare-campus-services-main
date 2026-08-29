# Transport Legacy File Coverage Matrix

> This is the authoritative starting inventory for the Transport module. Every legacy PHP file is listed; status is intentionally **PARTIAL** until a concrete Laravel controller/service/view/test replacement is audited and validated.

## Scope summary

| Metric | Count |
|---|---:|
| Legacy files inventoried | 39 |
| Legacy PHP files | 38 |
| Provisional REAL replacements | 0 |
| Provisional PARTIAL/integration boundaries | 38 |
| Provisional MISSING replacements | 0 |

The existing Laravel Transport surface currently contains a placeholder page controller, so the matrix does not claim functional parity. The implementation order should start with schema and booking-cycle boundaries, followed by route/fleet administration, student registration, approvals, payments, reports, and external adapters.

## File-by-file inventory

| Legacy file | Lines | Endpoint type | Capability | SQL signals | Request/session signals | External/integration signals | Status | Laravel target |
|---|---:|---|---|---:|---:|---:|---|---|
| `ajax/booking_rep.php` | 103 | AJAX endpoint | booking/approval | 4 | 1 | 0 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `ajax/booking_xls.php` | 79 | AJAX endpoint | booking/approval | 4 | 1 | 1 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `ajax/change_bus.php` | 233 | AJAX endpoint | booking/approval | 35 | 17 | 0 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `ajax/del_booking.php` | 82 | AJAX endpoint | booking/approval | 14 | 8 | 0 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `ajax/rep.php` | 131 | AJAX endpoint | shared/transport | 5 | 1 | 0 | **PARTIAL** | Transport-specific controller/service/view or migration |
| `ajax/xls.php` | 67 | AJAX endpoint | reports/export | 4 | 1 | 1 | **PARTIAL** | Report controllers, Blade views, PDF/XLSX exporters |
| `billdesk/config.php` | 28 | payment/integration | payment/integration | 0 | 0 | 0 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `billdesk_autoclear.php` | 56 | batch/reconciliation | payment/integration | 4 | 0 | 4 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `billdesk_clear_query.php` | 198 | batch/reconciliation | payment/integration | 8 | 0 | 11 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `billdesk_payback.php` | 207 | payment/integration | payment/integration | 5 | 5 | 1 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `billdesk_query.php` | 180 | payment/integration | payment/integration | 6 | 0 | 10 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `booking_dashboard.php` | 465 | PHP page/helper | booking/approval | 8 | 11 | 4 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `booking_report.php` | 107 | report/print | booking/approval | 5 | 0 | 0 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `bus_approval.php` | 325 | PHP page/helper | booking/approval | 8 | 1 | 2 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `bus_avail_details.php` | 96 | PHP page/helper | route/fleet | 6 | 3 | 0 | **PARTIAL** | Transport route/fleet controllers, models, policies, migrations |
| `call_api.php` | 101 | payment/integration | payment/integration | 0 | 0 | 13 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `change_route.php` | 249 | PHP page/helper | route/fleet | 10 | 1 | 2 | **PARTIAL** | Transport route/fleet controllers, models, policies, migrations |
| `check_enabled.php` | 39 | PHP page/helper | shared/infrastructure | 1 | 0 | 0 | **PARTIAL** | Shared middleware, config, storage, QR/media adapters |
| `coe_api.php` | 111 | payment/integration | payment/integration | 9 | 0 | 14 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `database/connect.php` | 647 | PHP page/helper | shared/infrastructure | 75 | 0 | 0 | **PARTIAL** | Shared middleware, config, storage, QR/media adapters |
| `gc_config.php` | 14 | PHP page/helper | payment/integration | 0 | 0 | 2 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `header.php` | 429 | PHP page/helper | shared/infrastructure | 4 | 8 | 1 | **PARTIAL** | Shared middleware, config, storage, QR/media adapters |
| `index.php` | 148 | PHP page/helper | identity/registration | 0 | 2 | 0 | **PARTIAL** | Unified identity/registration actions and student views |
| `login.php` | 401 | HTML page/form | identity/registration | 8 | 48 | 13 | **PARTIAL** | Unified identity/registration actions and student views |
| `mcharge.php` | 106 | PHP page/helper | shared/infrastructure | 2 | 10 | 0 | **PARTIAL** | Shared middleware, config, storage, QR/media adapters |
| `offline_login.php` | 396 | HTML page/form | identity/registration | 2 | 65 | 20 | **PARTIAL** | Unified identity/registration actions and student views |
| `offline_select.php` | 498 | HTML page/form | booking/approval | 28 | 13 | 0 | **PARTIAL** | Transport booking and approval controllers, requests, policies, views |
| `payment.php` | 271 | payment/integration | payment/integration | 9 | 23 | 1 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `payment_pu.php` | 75 | payment/integration | payment/integration | 0 | 9 | 8 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `print.php` | 282 | report/print | reports/export | 9 | 11 | 0 | **PARTIAL** | Report controllers, Blade views, PDF/XLSX exporters |
| `qrcode.min.js` | 1 | PHP page/helper | shared/infrastructure | 5 | 0 | 0 | **PARTIAL** | Shared middleware, config, storage, QR/media adapters |
| `registration.php` | 273 | HTML page/form | identity/registration | 9 | 0 | 0 | **PARTIAL** | Unified identity/registration actions and student views |
| `route.php` | 77 | PHP page/helper | route/fleet | 8 | 1 | 0 | **PARTIAL** | Transport route/fleet controllers, models, policies, migrations |
| `run_bill_raise.php` | 49 | batch/reconciliation | payment/integration | 2 | 0 | 3 | **PARTIAL** | Payments services, callbacks, reconciliation jobs, typed adapters |
| `run_due_raise.php` | 45 | batch/reconciliation | shared/transport | 2 | 0 | 2 | **PARTIAL** | Transport-specific controller/service/view or migration |
| `select.php` | 428 | HTML page/form | shared/transport | 26 | 9 | 0 | **PARTIAL** | Transport-specific controller/service/view or migration |
| `update_year_batch.php` | 257 | HTML page/form | shared/transport | 18 | 7 | 0 | **PARTIAL** | Transport-specific controller/service/view or migration |
| `update_year_batch_back.php` | 41 | PHP page/helper | shared/transport | 1 | 10 | 0 | **PARTIAL** | Transport-specific controller/service/view or migration |
| `upload_photo.php` | 88 | HTML page/form | identity/registration | 1 | 11 | 0 | **PARTIAL** | Unified identity/registration actions and student views |

## Audit rules

A file can move from **PARTIAL** to **REAL** only when its user-visible behavior, authorization boundary, persistence behavior, and error path are covered by Laravel code and verification. Provider-specific files remain partial only when the provider contract or production credentials are genuinely unavailable; the typed boundary, signed/idempotent handling, and test fixtures must still exist.

## Recommended implementation sequence

1. Establish Transport migrations and domain models for independent booking cycles, routes, buses, stops, seat/capacity rules, student registrations, and approvals.
2. Replace route/fleet and booking dashboards with permission-protected controllers, validated requests, policies, and Blade views.
3. Implement student registration, photo/media handling, booking changes, offline approval, and receipt/print workflows.
4. Add shared-fee integration through the existing payment boundary, then implement signed BillDesk callbacks, queries, reconciliation, and scheduled fee synchronization.
5. Complete report parity with filtered CSV/XLSX/PDF exports and add PostgreSQL-compatible verification scripts and feature tests.
