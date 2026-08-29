# Uploaded University PHP System: Source Map

## Scope and archive structure

The archive contains three sibling web roots rather than one framework project. They are `fees.kalasalingam.ac.in`, `hostels.kalasalingam.ac.in`, and `transport.kalasalingam.ac.in`. The applications are built as collections of directly addressable PHP pages with shared includes and a custom database wrapper. There is no Composer manifest, Laravel structure, SQL schema dump, or documented migration file in the archive.

| Web root | Approx. files | PHP files | Approx. PHP lines | Primary responsibility |
|---|---:|---:|---:|---|
| `fees.kalasalingam.ac.in` | 59 | 53 | 11,515 | Fee heads, dues, transactions, receipts, reports, bulk imports, payment status |
| `hostels.kalasalingam.ac.in` | 116 | 110 | 22,416 | Registration, hostel selection, room/bed allocation, payments, attendance, leave, mess, reports |
| `transport.kalasalingam.ac.in` | 40 | 38 | 7,344 | Bus/route configuration, transport registration, booking, payment, approvals, reports |

## Shared patterns

Each web root contains a `database` directory with a custom `connect.php` wrapper. The wrapper exposes methods such as `squery`, `mquery`, `rawquery`, `insert`, `update`, `delete`, stored-procedure execution, and transaction helpers. The wrapper constructs SQL dynamically and is called directly from page handlers.

The roots use shared `header.php`, footer, JavaScript, and theme assets. The header typically starts the session, validates session marker values, loads serialized roles, and renders navigation. Authorization is partly implemented by hiding menu items and checking role arrays inside pages; this must be replaced by server-side policies and permission checks.

The archive contains inline database, gateway, OAuth, API, and signing configuration. These values are not reproduced here. They must be treated as compromised, removed from source control, replaced with environment/secret-manager configuration, and rotated before deployment.

## Fees application

The fees root has a `database` directory and a `billdesk` directory. The top-level page groups show that it is an administrative fee system rather than a student-facing application. `fees_head.php` and related back handlers manage fee-head definitions. `student_fees.php`, `edit_student_fees.php`, and related pages manage student fee records. `fees_transaction.php`, `edit_transaction.php`, and `general_transaction_details.php` manage transactions. `programmewise_fees.php`, `edit_programme_fees.php`, and upload pages manage programme and bulk fee data.

Payment and reconciliation pages include `pg_transactions.php`, `pg_receipt_status.php`, `pg_transaction_report.php`, `query_billdesk.php`, `query_billdesk_manual.php`, and status handlers. Report pages generate operational and transaction reports. `transport.php` and `hostel.php` are receiver endpoints used by the other systems to insert dues and fee transactions into the fees database. In the replacement system, these receivers should become internal services or asynchronous events over a shared database boundary.

## Hostel application

The hostel root contains `ajax`, `assets`, and `database` directories. The top level is a large page collection organized around hostel administration. Registration pages collect student or external-institute details. `hostel_selector.php`, `hostel_confirm.php`, and room/bed-related pages support hostel selection and allocation. `get_rooms.php`, `del_and_assign.php`, `change_room.php`, `bed_update_back.php`, and configuration pages implement room and bed operations.

Payment pages include online, offline, additional-payment, BillDesk callback, query, and status handlers. The callback handlers update payment and allocation state, generate bill numbers through stored procedures, and synchronize bills to the fees application. Attendance and operations include `gate.php`, `gateqr.php`, `attendance_entry.php`, `attendance_entry_qr.php`, `student_atten_view.php`, daily reports, mess reports, leave applications, leave approvals, and cancellation/clearance pages.

The hostel module also contains email/API helpers and academic/COE integration code. These should be isolated behind typed integration clients with timeouts, retries, structured logs, and secret-managed credentials.

## Transport application

The transport root contains `ajax`, `billdesk`, `database`, and `img` directories. `route.php`, `change_route.php`, `bus_avail_details.php`, and `booking_dashboard.php` cover route, bus, capacity, and booking administration. `registration.php`, `payment.php`, `payment_pu.php`, and offline selection/payment pages support student or external-user transport enrollment and payment. `bus_approval.php` handles offline approval. `booking_report.php`, AJAX export endpoints, `print.php`, and spreadsheet handlers provide reports and outputs.

`billdesk_payback.php`, `billdesk_query.php`, `billdesk_clear_query.php`, and `billdesk_autoclear.php` implement payment callback, query, and reconciliation logic. `run_bill_raise.php` is a batch-style job that finds successful online transport rows not yet synchronized to fees and sends them to the fees endpoint. `call_api.php` defines the transport-to-fees API client. `coe_api.php` integrates with the university/COE identity or login source, and `gc_config.php` configures Google OAuth-related login.

## External resources and integrations

| Integration/resource | Observed role | Replacement treatment |
|---|---|---|
| Microsoft SQL Server via PDO SQLSRV | Legacy persistence across fee/hostel/transport databases | New normalized database with migrations, constraints, typed repositories, and least-privilege access |
| BillDesk gateway | Payment initiation, callback, query, and reconciliation | Dedicated payment service, idempotency keys, signed callbacks, immutable gateway events |
| University COE/SIS/academic systems | Login, student/staff lookup, academic details, fee synchronization | Versioned integration clients and queued outbox events |
| Google OAuth | Transport login support | Centralized identity provider integration with explicit account linking and role mapping |
| Email/cURL helpers | Notifications and API calls | Notification service with templates, retries, timeouts, and audit metadata |
| AJAX and spreadsheet endpoints | Dynamic lists, booking operations, exports, bulk updates | Authenticated application endpoints with request validation and typed responses |
| QR and image/file assets | QR attendance, logos, uploaded photographs, receipts | Managed storage with file validation, access control, and malware scanning |

## Main migration conclusions

The three roots should not be translated file by file. Their real business boundaries are shared identity, academic people, fees/payments, hostel allocation/attendance, and transport booking/capacity. The consolidated application should preserve those business capabilities while removing cross-domain HTTP writes, duplicated session logic, dynamic SQL, hidden synchronization flags, and inline secrets.
