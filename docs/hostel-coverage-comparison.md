# Legacy Hostel to Laravel Coverage Comparison

## Executive answer

The old Hostel folder contains **110 PHP files**, **116 total files**, and approximately **22,416 PHP lines**. The new Laravel Hostel module does **not copy those 110 PHP files one-for-one**. It redesigns their workflows into a modular monolith with controllers, models, migrations, services, policies, requests, Blade views, RBAC permissions, and named routes.

The current Laravel Hostel milestone contains **7 Hostel controllers**, **11 related models**, **1 Form Request**, **1 Hostel policy**, **2 Hostel services**, **12 Blade views**, **2 migrations containing Hostel tables**, and **49 Hostel-related web routes**. It is a working Hostel vertical slice, but it is not yet a complete production replacement for every legacy PHP endpoint.

## Direct comparison

| Category | Legacy Hostel | Laravel Hostel | Status |
|---|---:|---:|---|
| PHP/source files | 110 PHP files / 116 total files | Rebuilt into separated classes | Redesigned, not copied |
| Source size | 22,416 PHP lines | Modular classes and views | Not comparable line-for-line |
| Controllers | Page/handler files distributed across the folder | 7 dedicated Hostel controllers | Core workflows implemented |
| Models | Legacy database wrapper/table usage | 11 Eloquent/domain models | New schema-based design |
| Form Requests | Inline `POST` handling | 1 validated application request | More requests still required |
| Policies | No equivalent modern policy boundary | 1 Hostel application policy | Core ownership protected |
| Services | Legacy handlers and includes | 2 transaction-aware services | Core application/allocation implemented |
| Blade views | Mixed PHP/HTML pages | 12 modern Blade views | Core pages implemented |
| Web routes | Individual PHP pages and handlers | 49 named Laravel route entries | Route coverage exists |
| Student Hostel routes | Distributed registration/selection pages | 17 `student.hostel.*` entries | Implemented route boundary |
| Staff Hostel routes | Distributed admin/staff pages | 47 Hostel-prefixed entries in route output | Separate staff boundary |
| Hostel permissions | Role checks and serialized legacy behavior | 6 explicit `hostel.*` permissions plus leave/attendance permissions | Backend RBAC foundation |
| Database schema | Legacy external tables and procedures | New migrations for Hostel domain and operations | New schema foundation |

## Implemented workflow equivalents

The current Laravel module includes the Hostel dashboard, paginated student directory, search and filters, student detail, booking cycles, student applications, application review, cancellation, room/bed allocation, allocation release, leave requests, leave approval/rejection, attendance entry, attendance filters, and paginated operational history.

The new implementation intentionally does not reproduce insecure legacy patterns such as raw request-driven SQL, page-level database logic, shared database wrappers, duplicated payment handlers, or hidden role checks in templates. Authorization is enforced through route middleware and resource policy checks, while writes use validated requests and transaction-aware services.

## Not yet fully migrated

The following legacy areas still need complete production implementations: Hostel master-data CRUD for every hostel, room, and bed configuration page; allocation detail/update pages; report queries and exports; payment gateway service and signed callback verification; Fee Due creation and reconciliation; offline payment flows; QR attendance ingestion; automated email/SMS notifications; external academic/identity API adapters; and a legacy database migration/import adapter.

These are documented as remaining work rather than being falsely marked as complete. A PostgreSQL/SQL Server schema and sanitized data export are still required to build an accurate migration adapter.

## Verification

The current source passes fresh SQLite migrations, Blade view compilation, frontend build, and route tests with **4 tests and 33 assertions**. The private repository commit for this milestone is `4eaaf7e`.
