# Consolidated University Platform: Architecture Draft

## Recommendation

Use **Laravel as the primary application platform** for the first consolidated release, with a relational database and a modular monolith architecture. This is a migration from an existing PHP system, not a greenfield high-throughput service. Laravel reduces rewrite risk while providing application structure, authentication, authorization, validation, queues, scheduled jobs, testing conventions, and database migrations. Laravel's official documentation describes built-in browser authentication, optional API authentication through Sanctum or Passport, and versioned database migrations [1] [2].

Go remains a valid option for a later service or a complete rewrite where the team already has strong Go expertise and requires a compiled, statically typed service runtime. Go's official documentation highlights static typing, compilation to machine code, database connection pooling, transactions, prepared statements, context cancellation, and fuzzing [3]. However, the framework and business-platform facilities would need to be selected and assembled, increasing migration time and delivery risk for this system.

| Decision area | Laravel | Go | Recommendation for this project |
|---|---|---|---|
| Migration from legacy PHP | Direct language continuity and easier code archaeology | Full rewrite across language and framework boundaries | Laravel |
| Admin CRUD and reporting | Strong ecosystem and rapid implementation | Requires more custom assembly | Laravel |
| Authentication and authorization | Built-in session auth plus mature extensions | Must select and integrate components | Laravel |
| Database migrations and ORM/query builder | First-class migrations and relational tooling | Strong standard SQL support, but migration conventions must be chosen | Laravel |
| Runtime efficiency | Adequate for university administrative workloads | Excellent for specialized high-concurrency services | Laravel first; Go later if justified |
| Team onboarding and maintenance | Lower transition cost for PHP team | Higher if current team is PHP-oriented | Laravel |
| Payment/webhook correctness | Mature queues, jobs, validation, transactions available | Also possible, but more custom infrastructure | Laravel |

## Proposed application structure

The first release should be a single Laravel application with clearly separated modules rather than three independently deployed websites. The modules should share identity, academic person records, authorization, audit logging, payments, and notifications, while retaining separate business services for fees, hostel, and transport. The front end can initially use server-rendered Laravel views or a thin modern client; the important security boundary is the server-side domain layer.

The suggested module boundaries are `Identity and Access`, `Academic Directory`, `Fees and Billing`, `Payments`, `Hostel`, `Transport`, `Reports and Exports`, `Integrations`, `Notifications`, and `Audit and Operations`. Each module should expose application services and policies rather than allowing controllers or templates to issue raw SQL directly.

## New database model

The new database should be designed from confirmed production schema evidence plus business interviews. The code-derived names below are a starting model, not a claim that these tables or columns are complete.

| Domain | Core entities | Important relationships and invariants |
|---|---|---|
| Identity | users, roles, permissions, user_roles, sessions, audit_events | Users have explicit roles and permissions; privileged actions are audited; sessions are revocable. |
| Academic directory | persons, student_profiles, staff_profiles, institutions, programmes, departments, academic_years | A person may have one or more institutional identifiers; identifiers are unique per institution and type. |
| Fees | fee_heads, fee_schedules, student_dues, fee_transactions, refunds, receipts | Dues and transactions are separate; paid/refunded amounts are immutable ledger events; fee heads are versioned by academic year. |
| Payments | payment_intents, payment_attempts, gateway_events, payment_reconciliations | Gateway reference numbers are unique; callbacks are idempotent; raw gateway payloads are protected and access-controlled. |
| Hostel | hostels, buildings, rooms, beds, hostel_allocations, hostel_periods, hostel_leaves, mess_records, gate_events | A bed cannot have overlapping active allocations; allocation/payment status is explicit; room changes are audited. |
| Transport | buses, routes, stops, route_points, transport_periods, transport_bookings, transport_payments | A booking belongs to a student/person and period; capacity is enforced transactionally; route changes are auditable. |
| Integration | integration_endpoints, integration_credentials, outbox_events, sync_attempts | External calls are queued, retried with limits, signed, idempotent, and observable; secrets are never stored in source control. |

## Payment and synchronization redesign

The current transport-to-fees and hostel-to-fees HTTP endpoints should be replaced by internal application services for the consolidated database. A payment should follow an explicit state machine such as `initiated`, `pending`, `succeeded`, `failed`, `cancelled`, `refunded`, and `reconciled`. A gateway callback should validate authenticity, locate the payment intent by a server-generated reference, reject replayed events, append an immutable gateway event, and update the business record in a database transaction.

The system should publish an outbox event after a successful fee, hostel, or transport transaction. A worker may send notifications or synchronize with external academic systems. Every attempt should have status, timestamps, response metadata, retry count, and a correlation identifier. This replaces hidden flags such as `bill_generated` and repurposed fields such as `MESS_ID`.

## Security baseline

The replacement must use environment or secret-manager configuration, rotate every credential found in the archive, enforce HTTPS, apply CSRF protection to browser forms, use strict request validation and authorization policies, and avoid dynamic SQL. OWASP specifically recommends prepared statements/parameterized queries and allow-list validation rather than concatenating user input into SQL [4]. Passwords should be stored only with an adaptive password hash such as Argon2id, bcrypt, or PBKDF2, never as plaintext or fast unsalted hashes [5]. Session management should use framework-managed server-side sessions, secure cookie attributes, session rotation after authentication, inactivity and absolute timeouts, and revocation support [6].

The application should also add rate limits for login and payment endpoints, security headers, centralized error handling, structured audit logs, least-privilege database accounts, malware-safe upload handling, file type and size validation, signed webhook verification, and automated dependency/security scanning. Production data must be encrypted in transit and protected by backups, retention rules, and controlled operator access.

## Migration strategy

Migration should be incremental. First, freeze and preserve the legacy source, rotate exposed secrets, and obtain a schema-only SQL Server backup plus sanitized sample data. Next, create the new Laravel application and database migrations, implement identity and academic directory foundations, then implement fees and payments before hostel and transport. Each module should be migrated with a parallel reconciliation period against the legacy system. Only after reports and payment totals reconcile should the corresponding legacy module be placed in read-only mode.

The first implementation slice should be a vertical slice covering one student/person, one fee head, one due, one payment intent, one receipt, and one audit event. After that slice is tested, the same patterns can be applied to hostel allocation and transport booking. This avoids attempting a blind line-by-line translation of approximately 39,000 legacy PHP lines.

## Inputs still required for a production-grade database migration

The ZIP does not include the actual SQL schema or production data. Before building a data migration, request a schema-only SQL Server export containing tables, columns, indexes, foreign keys, views, stored procedures, triggers, and user-defined types. A sanitized sample export should then be supplied for profiling duplicates, nulls, code values, payment states, academic-year conventions, and relationships. Also provide the private repository URL and clarify whether the new system must integrate with the existing student information/COE/Google identity systems during the transition.

## References

[1]: https://laravel.com/docs/13.x/authentication "Laravel 13.x Authentication documentation"
[2]: https://laravel.com/docs/13.x/migrations "Laravel 13.x Database Migrations documentation"
[3]: https://go.dev/doc/ "Go official documentation"
[4]: https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html "OWASP SQL Injection Prevention Cheat Sheet"
[5]: https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html "OWASP Password Storage Cheat Sheet"
[6]: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html "OWASP Session Management Cheat Sheet"
