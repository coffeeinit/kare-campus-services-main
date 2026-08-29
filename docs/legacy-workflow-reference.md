# Legacy Workflow Reference for Laravel Redesign

> This document is a reference map only. Legacy PHP code, SQL construction, credentials, sessions, and page handlers must not be copied into the new application.

## Legacy applications

| Application | Approx. PHP files | Main areas |
|---|---:|---|
| Fees | 53 | Fee heads, dues, transactions, payments, receipts, imports, reports, hostel/transport receivers |
| Hostel | 110 | Registration, hostel/room/bed allocation, payments, attendance, leave, mess, gate, reports |
| Transport | 38 | Registration, buses/routes, booking, approvals, payments, reports, batch fee sync |

## Observed roles and access concepts

| Legacy role/access concept | Observed meaning | New Laravel treatment |
|---|---|---|
| `admin` | System or module administrator | Permission set and policies, not UI-only checks |
| `adminn` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `applicant` | Student/applicant user | Permission set and policies, not UI-only checks |
| `aw` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `cw` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `data_entry` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `date_entry` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `due_entry` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `dw` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `fa` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `fo` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `gate` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `hadmin` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `hm` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `no user` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `receipt_entry` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `reports` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `scholarship_entry` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `student` | Student/applicant user | Permission set and policies, not UI-only checks |
| `super_data_entry` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `transport` | Legacy role/access label; confirm from source and business owner | Permission set and policies, not UI-only checks |
| `No User` and IP allow-list checks | Fallback/legacy restrictions | Replace with explicit account status, permission, network policy, and audit event |

## Fees page and tab reference

| Capability | Legacy pages | New Laravel area |
|---|---|---|
| Authentication and admin shell | `login.php`, `header.php` | Identity, SSO/OIDC, RBAC, session security |
| Fee head configuration | `fees_head.php`, `fees_head_back.php`, `edit_fees_head.php` | Fee heads, schedules, academic-period configuration |
| Student fee records | `student_fees.php`, `edit_student_fees.php`, `edit_student_quota.php`, `student_details_back.php` | Student fee profile and assessment |
| Programme fees | `programmewise_fees.php`, `edit_programme_fees.php`, `old_pgm_fee.php`, bulk programme pages | Programme fee templates and versioned schedules |
| Dues and transactions | `upload_due.php`, `fees_transaction.php`, `edit_transaction.php`, `general_transaction_details.php` | Fee dues, payment ledger, adjustments, refunds |
| Payment gateway operations | `pg_transactions.php`, `pg_receipt_status.php`, `query_billdesk*.php`, `status*.php` | Payment intents, gateway events, reconciliation |
| Hostel/transport fee intake | `hostel.php`, `transport.php` | Internal fee service and outbox events |
| Reports and imports | `reports.php`, `pg_transaction_report.php`, `upload_*.php` | Permission-controlled reports and queued imports |

## Hostel page and tab reference

| Capability | Legacy pages | New Laravel area |
|---|---|---|
| Hostel setup | `add_new_hostel*.php`, `hostel_config*.php`, `close_hostels.php`, `rtype.php`, `ctype.php` | Hostel master data, booking cycles, policy configuration |
| Registration and selection | `registration*.php`, `user_registration*.php`, `hostel_selector.php`, `select*.php` | Applicant profile, eligibility, hostel preference, application |
| Room and bed allocation | `get_rooms.php`, `hostel_confirm*.php`, `del_and_assign.php`, `change_room*.php`, `bed_update_back.php` | Buildings, rooms, beds, allocation state machine |
| Fees and payments | `payment*.php`, `offline_payment*.php`, `billdesk_*.php`, `check_payment.php`, `chk_status.php` | Shared payment intents, callbacks, receipts, reconciliation |
| Hostel operations | `allot_asst_warden*.php`, `assign_aw*.php`, `mcharge.php`, `fee_controller*.php` | Staff assignments, approvals, fee controls |
| Attendance/gate | `attendance_entry*.php`, `attendance_report*.php`, `gate*.php`, `qratatten_back.php`, `student_atten_view.php` | Attendance events, QR/gate workflows, reports |
| Leave and permission | `apply_leave*.php`, `apply_permission*.php`, `aw_*leave*`, `fa_*`, `student_leave_cancel.php` | Leave request workflow, approval policies, audit |
| Mess and daily reporting | `daily_mess_report.php`, `daily_report.php`, `finance_rep*.php`, `print*.php` | Mess/finance reports, exports, receipts |

## Transport page and tab reference

| Capability | Legacy pages | New Laravel area |
|---|---|---|
| Authentication and profile | `login.php`, `offline_login.php`, `registration.php`, `upload_photo.php`, `update_year_batch*.php` | Central identity, profile, academic context |
| Route and bus administration | `route.php`, `change_route.php`, `bus_avail_details.php` | Routes, stops, buses, capacity, periods |
| Booking | `select.php`, `offline_select.php`, `booking_dashboard.php`, `booking_report.php` | Transport cycle, eligibility, booking, approval |
| Approval | `bus_approval.php`, `check_enabled.php` | Permission-controlled approval queue and policy checks |
| Fees and payments | `payment.php`, `payment_pu.php`, `billdesk_*.php`, `run_bill_raise.php`, `run_due_raise.php` | Shared fee service, payment state machine, reconciliation job |
| Reports and exports | `booking_report.php`, `print.php`, `ajax/*.php` | Reports, exports, read-only analytics queries |

## Data and integration reference

| Legacy data/integration area | Observed examples | New treatment |
|---|---|---|
| Identity and academic directory | `transport_login`, `login`, `registration`, `student_details`, COE/SIS calls | `users`, `persons`, `students`, `staff`, `academic_programmes`, OIDC/SSO adapter |
| Fees | `fees_head`, `fees_list`, `fees_transaction`, programme fee tables | `fee_heads`, `fee_schedules`, `fee_dues`, `fee_transactions`, `receipts` |
| Hostel | `registration`, `rooms`, `roomdetails`, `Allocation_table`, `Payment_Details`, leaves/attendance tables | Normalized hostel, bed allocation, payment intent, leave, attendance tables |
| Transport | `transport_bus`, `transport_registration`, `transport_allotment`, registration config | Normalized buses, routes, stops, booking cycles, bookings, capacity ledger |
| Payment gateway | BillDesk initiation/callback/query pages | Gateway adapter, signed events, idempotency, reconciliation |
| Cross-domain calls | `call_api.php`, fees `hostel.php`/`transport.php` | Internal service calls and transactional outbox |
| Scheduled/batch work | `run_bill_raise.php`, `run_due_raise.php`, autoclear jobs | Queue jobs, scheduler, retries, observability |

## New Laravel page/workspace requirements

| Workspace | Required areas |
|---|---|
| Student | Dashboard, profile, academic context, fees, payment history, Hostel application, Transport application, receipts, notifications, requests |
| Staff | Approval queues, hostel allocation, transport approval, attendance/gate, leave, reports, assigned operations |
| Finance | Fee heads, dues, transactions, gateway reconciliation, refunds, receipts, financial reports |
| Hostel administration | Booking cycles, eligibility, hostel/room/bed master data, allocations, changes, occupancy, reports |
| Transport administration | Booking cycles, buses, routes/stops, capacity, approvals, cancellations, reports |
| System administration | Users, roles, permissions, academic periods, institutions, audit logs, integrations, feature settings |

## RBAC baseline

Use a permission-based model such as `spatie/laravel-permission` or an equivalent maintained package, with Laravel policies and gates for resource-level authorization. Roles should be bundles of permissions, not the authorization mechanism by themselves. Suggested roles include `student`, `faculty`, `hostel_staff`, `hostel_manager`, `transport_staff`, `transport_manager`, `finance_officer`, `finance_manager`, `auditor`, and `system_admin`. Every write endpoint must authorize the action in backend code, scope records by institution/academic period where applicable, and record sensitive changes in `audit_events`.
