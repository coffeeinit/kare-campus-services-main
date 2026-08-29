# Key findings from the uploaded university system

## Scope discovered

The uploaded ZIP contains three legacy PHP applications: `fees.kalasalingam.ac.in`, `hostels.kalasalingam.ac.in`, and `transport.kalasalingam.ac.in`. The archive contains approximately 215 PHP files and more than 39,000 PHP lines, with no SQL schema or database backup included.

## Legacy architecture

The three applications are page-oriented PHP systems using shared-style database wrapper classes around Microsoft SQL Server via PDO SQLSRV. Fees connects to a fees database, while hostel and transport connect to a Hostels database. Transport and hostel are strongly coupled to the fees application through HTTP endpoints and duplicated payment synchronization logic.

Authentication is implemented through manually managed PHP sessions, serialized role arrays, and page-level includes. Identity is partly local and partly delegated to university/COE and Google OAuth-related code. Student and staff information is sourced or cross-referenced from academic systems and tables such as `student_details`, registration/login tables, and institution/course data.

## Functional map

The fees application handles fee heads, student fees, due lists, transactions, programme fees, payment gateway imports/status checks, receipts, reports, bulk uploads, and receiver endpoints for hostel and transport fee synchronization.

The hostel application handles external/other-institute registration, hostel selection, rooms/beds/allocation, hostel configuration, offline and online payment, BillDesk callbacks and queries, fee status updates, mess/attendance, gate/QR attendance, student leave workflows, reports, and payment-to-fees synchronization.

The transport application handles registration, route and bus setup, availability, booking, approvals, offline and online payment, BillDesk callbacks and queries, booking reports/exports, academic-year configuration, profile/photo upload, and deferred payment-to-fee synchronization.

## Cross-domain transaction flows

Transport sends signed JSON requests to the fees application for `add_due` and `add_bill`; the fees endpoint writes due and transaction records into fees tables and looks up the student in an academic database. Transport payment callbacks update transport booking/payment state, while a separate batch job later finds successful online rows with a `bill_generated` flag and sends them to the fees application.

Hostel payment callbacks validate gateway responses, map codes to Failed/Success/Pending, update payment and allocation state, generate bill numbers through stored procedures, and then call the fees application to create the bill. A repurposed `MESS_ID` field is used as an integration/synchronization flag.

## Security and maintainability observations

The source contains inline database/payment/integration credentials and signing keys; these must be treated as compromised and rotated. Values are intentionally not reproduced in this note.

The database wrapper constructs SQL by concatenating table names, filters, and values. The scan found substantial use of raw query helpers, direct request superglobals, serialized roles, and password comparison/storage patterns. The code commonly suppresses errors, mixes HTML rendering with persistence and integration logic, and uses duplicated callbacks and batch flags instead of a central transaction/state model.

The new system should use environment-managed secrets, parameterized queries, explicit authorization policies, password hashing with rehashing, CSRF protection, validation, audit logs, idempotent payment webhooks, immutable payment records, and a single internal domain model.

## Initial technology direction

Laravel is the stronger first choice for this migration because the source is PHP, the target requires a large administrative web application, the team must replace many page-level CRUD flows, and the platform needs authentication, authorization, migrations, validation, queues, scheduled jobs, testing, and reporting. Go is technically viable and offers a compiled, statically typed runtime, but it would require designing and assembling more application infrastructure and would increase the rewrite and maintenance risk for this particular migration. A later Go service could be introduced for a narrowly defined high-throughput integration if evidence justifies it.

## Evidence sources used for the technology comparison

- Laravel authentication documentation: https://laravel.com/docs/13.x/authentication
- Laravel migration documentation: https://laravel.com/docs/13.x/migrations
- Go official documentation: https://go.dev/doc/
- OWASP Go Secure Coding Practices: https://devguide.owasp.org/en/05-implementation/01-documentation/02-go-scp/

## Security guidance applied

The security assessment follows OWASP guidance: dynamic SQL built with string concatenation and user input must be replaced with prepared/parameterized queries or safely constructed procedures; passwords must not be stored in plaintext and should use adaptive hashing such as Argon2id, bcrypt, or PBKDF2; and session management should use framework-managed, unpredictable server-side sessions with secure cookie settings and session rotation.

## Architecture implications

The legacy cross-domain HTTP calls should become internal application services or transactional domain operations. Fee creation, payment callbacks, allocation/booking state, and synchronization status should be modeled explicitly rather than hidden in fields such as `MESS_ID` or `bill_generated`. Payment processing must be idempotent by gateway reference and protected against replay, with an auditable event trail.

The new database must not be reverse-engineered from PHP table names alone. A schema-only SQL Server export and, if possible, a sanitized data sample are required to confirm column types, constraints, stored procedures, views, triggers, and historical data semantics. The code-derived model is a starting point, not proof of the complete production schema.

## Security reference URLs

- OWASP SQL Injection Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html
- OWASP Password Storage Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- OWASP Session Management Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
