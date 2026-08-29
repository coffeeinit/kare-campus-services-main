# KARE Campus Services Route and Feature Blueprint

## Purpose

This document is the design gate before complex workflow implementation. It maps the uploaded legacy PHP pages into a modern Laravel route catalogue. The old pages are evidence of business capabilities and data dependencies, not code to copy. Every new route must be protected by backend middleware, a policy or permission check, request validation, a service-layer transaction where state changes occur, and an audit event for sensitive operations.

## Route conventions

The new application uses resource-oriented names and separates read and write concerns. Browser-facing routes are grouped under `/student`, `/staff`, `/finance`, `/hostel`, `/transport`, and `/admin`. API routes can later be versioned under `/api/v1`. Route names use dot notation, and permissions use verb-noun names such as `hostel.booking.create` and `payments.reconcile`.

A route may be visible in a role's navigation only when the user has the related permission, but navigation visibility is not authorization. Controllers and service methods must authorize again. Student data must always be scoped to the authenticated student's profile; staff access must be scoped to permitted institution, department, hostel, route, or academic period.

## Public and authentication routes

| Method | Route name | Path | Permission/middleware | Purpose |
|---|---|---|---|---|
| GET | `login` | `/login` | guest | Institutional login or SSO entry |
| POST | `login.store` | `/login` | guest, throttle | Authenticate without exposing whether an account exists |
| POST | `logout` | `/logout` | auth | Revoke session and rotate security state |
| GET | `health` | `/health` | public/monitoring allow-list | Deployment health check only |
| GET | `profile.show` | `/profile` | auth, `profile.view` | View authenticated profile |
| PUT | `profile.update` | `/profile` | auth, `profile.update` | Validate and update allowed profile fields |

## Student workspace

| Method | Route name | Path | Permission | Legacy evidence |
|---|---|---|---|---|
| GET | `student.dashboard` | `/student` | `profile.view` | `index.php`, shared headers |
| GET | `student.profile` | `/student/profile` | `profile.view` | registration/profile pages |
| GET | `student.fees.index` | `/student/fees` | `fees.view` | `student_fees.php`, `student_details_back.php` |
| GET | `student.fees.show` | `/student/fees/{due}` | `fees.view` | fee detail and status pages |
| POST | `student.payments.store` | `/student/payments` | `payments.create` | payment initiation pages |
| GET | `student.payments.show` | `/student/payments/{payment}` | `payments.view` | gateway status and receipt pages |
| GET | `student.receipts.show` | `/student/receipts/{receipt}` | `payments.view` | print/receipt pages |
| GET | `student.hostel.index` | `/student/hostel` | `hostel.booking.view` | hostel selector and registration |
| POST | `student.hostel.applications.store` | `/student/hostel/applications` | `hostel.booking.create` | `registration_back.php` |
| GET | `student.hostel.applications.show` | `/student/hostel/applications/{application}` | `hostel.booking.view` | hostel confirmation pages |
| POST | `student.hostel.applications.submit` | `/student/hostel/applications/{application}/submit` | `hostel.booking.create` | registration submission |
| POST | `student.hostel.applications.cancel` | `/student/hostel/applications/{application}/cancel` | `hostel.booking.create` | cancellation/reversal workflow |
| GET | `student.transport.index` | `/student/transport` | `transport.booking.view` | `select.php`, booking dashboard |
| POST | `student.transport.applications.store` | `/student/transport/applications` | `transport.booking.create` | `registration.php` |
| GET | `student.transport.applications.show` | `/student/transport/applications/{application}` | `transport.booking.view` | booking/report pages |
| POST | `student.transport.applications.submit` | `/student/transport/applications/{application}/submit` | `transport.booking.create` | transport submission |
| POST | `student.transport.applications.cancel` | `/student/transport/applications/{application}/cancel` | `transport.booking.create` | cancellation/reversal workflow |
| GET | `student.requests.index` | `/student/requests` | `profile.view` | leave/permission requests |
| POST | `student.requests.store` | `/student/requests` | `leave.create` | `apply_leave.php`, `apply_permission.php` |
| GET | `student.notifications.index` | `/student/notifications` | `profile.view` | new notification center |

The student route layer must enforce the Hostel-versus-Transport choice policy. A student can draft either application, but submission must use a transaction that checks the academic period's service-choice row. The exact lock point—submission, approval, or payment—remains configurable until the university confirms it.

## Staff and operational workspace

| Method | Route name | Path | Permission | Purpose |
|---|---|---|---|---|
| GET | `staff.dashboard` | `/staff` | `reports.view` | Staff operational overview |
| GET | `staff.approvals.index` | `/staff/approvals` | module-specific approve permission | Combined approval queue |
| POST | `staff.approvals.approve` | `/staff/approvals/{approval}/approve` | module-specific approve permission | Approve with policy and audit |
| POST | `staff.approvals.reject` | `/staff/approvals/{approval}/reject` | module-specific approve permission | Reject with required reason |
| GET | `staff.leave.index` | `/staff/leave` | `leave.approve` | Leave approval queue |
| GET | `staff.attendance.index` | `/staff/attendance` | `attendance.view` | Attendance overview |
| POST | `staff.attendance.store` | `/staff/attendance` | `attendance.manage` | Record attendance event |
| GET | `staff.reports.index` | `/staff/reports` | `reports.view` | Scoped operational reports |
| GET | `staff.reports.export` | `/staff/reports/{report}/export` | `reports.export` | Queued export, not synchronous bulk SQL |

## Finance and shared Fees workspace

| Method | Route name | Path | Permission | Legacy evidence |
|---|---|---|---|---|
| GET | `finance.dashboard` | `/finance` | `fees.view` | fees `index.php`, `reports.php` |
| GET | `finance.fee_heads.index` | `/finance/fee-heads` | `fees.manage` | `fees_head.php` |
| POST | `finance.fee_heads.store` | `/finance/fee-heads` | `fees.manage` | fee-head create handler |
| PUT | `finance.fee_heads.update` | `/finance/fee-heads/{feeHead}` | `fees.manage` | `edit_fees_head.php` |
| GET | `finance.schedules.index` | `/finance/schedules` | `fees.manage` | programme-fee pages |
| POST | `finance.schedules.store` | `/finance/schedules` | `fees.manage` | programme fee creation |
| GET | `finance.dues.index` | `/finance/dues` | `fees.view` | `upload_due.php`, fee lists |
| POST | `finance.dues.import` | `/finance/dues/import` | `fees.assess` | validated queued import |
| GET | `finance.transactions.index` | `/finance/transactions` | `payments.view` | transaction reports |
| GET | `finance.reconciliation.index` | `/finance/reconciliation` | `payments.reconcile` | BillDesk query/status pages |
| POST | `finance.reconciliation.retry` | `/finance/reconciliation/{event}/retry` | `payments.reconcile` | gateway retry operation |
| POST | `finance.refunds.store` | `/finance/refunds` | `payments.refund` | new controlled refund workflow |
| GET | `finance.reports.index` | `/finance/reports` | `reports.view` | `reports.php`, transaction reports |
| GET | `finance.reports.export` | `/finance/reports/{report}/export` | `reports.export` | queued report export |

Financial writes must use service classes and transactions. Amounts come from server-side fee dues or approved adjustments, not browser input. A payment gateway callback is a separate signed endpoint, idempotent by gateway event ID, and never treated as a normal authenticated browser route.

## Hostel administration workspace

| Method | Route name | Path | Permission | Legacy evidence |
|---|---|---|---|---|
| GET | `hostel.dashboard` | `/hostel` | `hostel.booking.view` | hostel `index.php` |
| GET | `hostel.cycles.index` | `/hostel/cycles` | `hostel.master_data.manage` | `close_hostels.php`, config pages |
| POST | `hostel.cycles.store` | `/hostel/cycles` | `hostel.master_data.manage` | new booking-cycle concept |
| PUT | `hostel.cycles.update` | `/hostel/cycles/{cycle}` | `hostel.master_data.manage` | open/close configuration |
| GET | `hostel.applications.index` | `/hostel/applications` | `hostel.booking.view` | registration and reports |
| POST | `hostel.applications.approve` | `/hostel/applications/{application}/approve` | `hostel.booking.approve` | confirmation/approval pages |
| POST | `hostel.applications.reject` | `/hostel/applications/{application}/reject` | `hostel.booking.approve` | declined workflows |
| GET | `hostel.allocations.index` | `/hostel/allocations` | `hostel.allocation.manage` | room/bed assignment pages |
| POST | `hostel.allocations.store` | `/hostel/allocations` | `hostel.allocation.manage` | `del_and_assign.php` |
| PUT | `hostel.allocations.update` | `/hostel/allocations/{allocation}` | `hostel.allocation.manage` | `change_room*.php` |
| GET | `hostel.master.hostels` | `/hostel/master/hostels` | `hostel.master_data.manage` | `add_new_hostel*.php` |
| GET | `hostel.master.rooms` | `/hostel/master/rooms` | `hostel.master_data.manage` | room configuration |
| POST | `hostel.master.rooms.store` | `/hostel/master/rooms` | `hostel.master_data.manage` | room creation |
| GET | `hostel.leave.index` | `/hostel/leave` | `leave.approve` | `aw_*`, `fa_*` leave pages |
| POST | `hostel.leave.approve` | `/hostel/leave/{request}/approve` | `leave.approve` | leave approval |
| GET | `hostel.attendance.index` | `/hostel/attendance` | `attendance.view` | attendance pages |
| POST | `hostel.attendance.store` | `/hostel/attendance` | `attendance.manage` | attendance entry |
| GET | `hostel.reports.index` | `/hostel/reports` | `hostel.reports.view` | daily/finance reports |

Hostel allocation must prevent double assignment through database constraints and a transaction that locks the bed and checks overlapping active allocations. The application must also check the central student service-choice rule before approval or allocation.

## Transport administration workspace

| Method | Route name | Path | Permission | Legacy evidence |
|---|---|---|---|---|
| GET | `transport.dashboard` | `/transport` | `transport.booking.view` | transport `index.php` |
| GET | `transport.cycles.index` | `/transport/cycles` | `transport.master_data.manage` | new booking-cycle concept |
| POST | `transport.cycles.store` | `/transport/cycles` | `transport.master_data.manage` | cycle configuration |
| PUT | `transport.cycles.update` | `/transport/cycles/{cycle}` | `transport.master_data.manage` | open/close configuration |
| GET | `transport.applications.index` | `/transport/applications` | `transport.booking.view` | booking dashboard/report |
| POST | `transport.applications.approve` | `/transport/applications/{application}/approve` | `transport.booking.approve` | `bus_approval.php` |
| POST | `transport.applications.reject` | `/transport/applications/{application}/reject` | `transport.booking.approve` | approval status |
| GET | `transport.routes.index` | `/transport/routes` | `transport.master_data.manage` | `route.php` |
| POST | `transport.routes.store` | `/transport/routes` | `transport.master_data.manage` | route creation |
| PUT | `transport.routes.update` | `/transport/routes/{route}` | `transport.master_data.manage` | `change_route.php` |
| GET | `transport.buses.index` | `/transport/buses` | `transport.master_data.manage` | `bus_avail_details.php` |
| POST | `transport.buses.store` | `/transport/buses` | `transport.master_data.manage` | bus administration |
| GET | `transport.reports.index` | `/transport/reports` | `transport.reports.view` | booking reports |

Transport approval must use a capacity-safe transaction. The system should reserve a seat only after eligibility, route/stop validity, active cycle, service-choice policy, and payment state have been checked according to the configured policy.

## Integration and callback routes

| Method | Route name | Path | Protection | Purpose |
|---|---|---|---|---|
| POST | `payments.gateway.callback` | `/payments/gateways/{gateway}/callback` | signed gateway verification, throttle | Verify and record gateway event |
| POST | `payments.gateway.webhook` | `/payments/gateways/{gateway}/webhook` | signature, IP/rate policy | Reconcile asynchronous gateway event |
| GET | `integrations.health` | `/admin/integrations/health` | `integrations.manage` | Integration status, no secrets displayed |
| POST | `integrations.jobs.retry` | `/admin/integrations/jobs/{job}/retry` | `integrations.manage` | Retry failed outbox/integration job |
| GET | `admin.audit.index` | `/admin/audit` | `audit.view` | Search audit events with scoped filters |

Callbacks must not accept an amount, student ID, or status as authoritative merely because it appears in the request. The backend matches the gateway reference to a stored payment intent, verifies signatures, records the raw event under protected storage, and updates the ledger exactly once.

## Role and permission catalogue

| Role | Main permissions | Route groups |
|---|---|---|
| `student` | Profile, fee view, payment create/view, Hostel booking create/view, Transport booking create/view, leave create | Student |
| `faculty` | Profile, attendance, leave approval, scoped reports | Staff |
| `hostel_staff` | Hostel booking view/approve, allocation, leave approval, reports | Hostel staff |
| `hostel_manager` | Hostel cycle/master data, approval, allocation, reports, fee view | Hostel administration |
| `transport_staff` | Transport booking view/approve, allocation, reports | Transport staff |
| `transport_manager` | Transport cycle/master data, approval, allocation, reports, fee view | Transport administration |
| `finance_officer` | Fee management/assessment, payment view/reconciliation, reports | Finance |
| `finance_manager` | All finance officer permissions plus adjustments and refunds | Finance |
| `auditor` | Read-only fees, payments, reports, audit | Audit |
| `system_admin` | User, role, academic period, integration, and all platform administration | System administration |

Roles are convenience bundles. Permissions and Laravel policies are the real enforcement layer. Avoid a single `is_admin` check and avoid trusting a role or menu item supplied by the client.

## State transition requirements

| Aggregate | Required states | Sensitive transitions |
|---|---|---|
| Booking cycle | Draft, scheduled, open, closed, archived | Open/close requires master-data permission and audit |
| Hostel application | Draft, submitted, under_review, approved, rejected, cancelled | Approval requires eligibility, service choice, and audit |
| Hostel allocation | Reserved, active, released, cancelled | Bed assignment must lock capacity and prevent overlap |
| Transport application | Draft, submitted, under_review, approved, rejected, cancelled | Approval must check route/stop and capacity |
| Fee due | Due, partially_paid, paid, waived, cancelled | Adjustments require finance permission and reason |
| Payment intent | Created, pending, succeeded, failed, expired, refunded | Gateway event processing must be idempotent |
| Outbox event | Pending, processing, processed, failed, dead_letter | Retry must be bounded and observable |

## Implementation order

First implement route names, permission middleware, policy placeholders, request DTO boundaries, and authorization tests. Then implement read-only dashboard and list screens. Next implement one vertical slice for Fees and Payments, followed by Hostel booking and Transport booking independently. This prevents the old page count from becoming an unstructured rewrite and allows each milestone to be reviewed through a Pull Request.
