# SIS Architecture Recommendation for 50,000+ Students

## Executive recommendation

Build **one university platform with one common backend and one common identity system**, but expose separate role-specific user experiences for Students, Staff/Faculty, and Administrators. Use **Go for the backend** if the assignment specifically requires a new language and the development team is prepared to establish the necessary platform conventions. Use **Vue 3 with TypeScript** for the frontend.

Do not initially build three unrelated systems and do not initially split the backend into many microservices. Start with a **modular monolith in Go**: one deployable backend, one API boundary, one database, and strict internal modules. The first modules should be Identity and Access, Academic Directory, Fees and Payments, Hostel, Transport, Attendance, Examination/Results, Notifications, Reports, and Integrations. Later, individual modules can be extracted into services only when load, ownership, or deployment requirements prove that extraction is useful.

The most maintainable frontend arrangement is a **single Vue application with role-based route groups** and a shared component/design system. If the university later needs independent release cycles, use a monorepo with separate Vue applications—`student-portal`, `staff-portal`, and `admin-portal`—sharing a typed API client, authentication library, design system, validation schemas, and common utilities. The business rules must remain in the Go backend; hiding a menu in Vue is not authorization.

## Why this structure fits the current situation

The public SIS site currently exposes one login entry point labelled `Student Information System - KARE`, with Register No, Password, Remember me, and Sign In. This confirms a shared login surface, but the public page does not prove the protected implementation language. The existing PHP archive shows that Fees, Hostel, and Transport are separate page-based applications with duplicated authentication and cross-domain payment synchronization. The JSP and Laravel SIS sources are reportedly larger and should therefore be treated as separate legacy systems to be mapped and migrated by business capability, not copied file by file.

The central design problem is not whether Students and Staff have different screens. It is ensuring that all roles use the same authoritative person record, academic year, enrolment, payment, approval, audit, and notification rules. A common backend prevents the Student, Staff, and Admin systems from developing contradictory logic.

## Recommended logical architecture

```text
                    ┌──────────────────────────────────────────┐
                    │              Vue web clients              │
                    │ Student workspace | Staff workspace       │
                    │ Admin workspace  | Shared design system   │
                    └───────────────────┬──────────────────────┘
                                        │ HTTPS / JSON API
                    ┌───────────────────▼──────────────────────┐
                    │              Go API application             │
                    │ Identity & RBAC | Academic Directory        │
                    │ Fees & Payments | Hostel | Transport       │
                    │ Attendance | Exams | Reports | Integrations│
                    └───────────────┬───────────────┬────────────┘
                                    │               │
                      ┌─────────────▼──────┐  ┌─────▼─────────────┐
                      │ Relational database │  │ Redis/cache/queue │
                      │ PostgreSQL preferred│  │ sessions, jobs,   │
                      │ or SQL Server if    │  │ rate limits       │
                      │ institutional need  │  └───────────────────┘
                      └─────────────┬──────┘
                                    │
                      ┌─────────────▼───────────────────────────┐
                      │ Object storage, email/SMS, payment, SIS │
                      │ COE/SIS integrations, audit/observability│
                      └─────────────────────────────────────────┘
```

The Go backend should be a modular monolith with explicit packages such as `identity`, `academic`, `fees`, `payments`, `hostel`, `transport`, `attendance`, `exams`, `reports`, and `integrations`. Each module should own its handlers, service layer, repositories, validation, policies, and tests. Modules may share stable platform packages—identity, database, audit, notifications, and event publishing—but should not call one another's tables directly.

## Frontend strategy

| Option | Assessment | Recommendation |
|---|---|---|
| One Vue app with role-based routes | Lowest duplication and simplest deployment; suitable if all portals share branding and release cadence | **Start here** |
| Three separate Vue apps in one monorepo | Independent navigation and release cadence while preserving shared packages | Use when teams or portal lifecycles diverge |
| Three unrelated Vue projects | Maximum duplication and inconsistent behavior | Avoid |
| Server-rendered pages plus Vue islands | Useful for small public pages, less suitable for a large authenticated SIS | Use only for public informational pages |

Use Vue 3, TypeScript, Vue Router, Pinia for shared client state, and a shared UI component library. Vue's official documentation recommends centralized state management when multiple views share and mutate state and recommends Pinia for large production applications [1]. The frontends should consume a generated OpenAPI or equivalent typed client so that API contracts are not manually duplicated.

The Student workspace should focus on profile, registration, timetable, attendance, fees, hostel, transport, examinations, results, requests, notifications, and documents. The Staff workspace should focus on assigned classes, attendance, marks/results, advising, approvals, requests, and operational reports. The Admin workspace should focus on configuration, master data, role assignment, fee heads, payments, hostel inventory, transport routes, reports, audit, and integration monitoring. These are different workspaces over the same domain platform, not three different databases.

## Identity and authorization

Use a central identity service with one account per person and explicit relationships for student, staff, faculty, and administrative roles. Support institutional SSO or OIDC if the university provides it; retain a controlled fallback account process only where required. Model permissions such as `fees.transaction.approve`, `hostel.allocation.assign`, and `transport.route.manage` rather than relying on broad string roles.

Every API request must be authorized server-side using the authenticated subject, role/permission, institution, department, academic year, and resource ownership. A student should not gain access to another student's data by changing an identifier in a URL. Administrative actions should be auditable with actor, action, resource, timestamp, reason, correlation ID, and before/after metadata where appropriate.

## Database recommendation

For a new database, prefer **PostgreSQL** if the institution does not require Microsoft SQL Server for compatibility, support contracts, or existing integration procedures. PostgreSQL provides a strong relational foundation for constraints, transactions, indexes, reporting views, and JSON fields where necessary. If the university's existing infrastructure, stored procedures, reporting stack, or vendor integrations require SQL Server, use SQL Server rather than introducing a second database technology unnecessarily. The important improvement is the schema and transaction model, not the vendor name.

The database should have one authoritative set of core entities: `persons`, `users`, `roles`, `permissions`, `students`, `staff`, `institutions`, `programmes`, `departments`, `academic_years`, `fee_heads`, `fee_assessments`, `fee_dues`, `payment_intents`, `payment_attempts`, `payment_events`, `receipts`, `hostels`, `rooms`, `beds`, `hostel_allocations`, `buses`, `routes`, `stops`, `transport_bookings`, `attendance_events`, `notifications`, `audit_events`, and `integration_jobs`.

Use foreign keys, unique constraints, check constraints, effective dates, soft deletion only where justified, and immutable financial events. Do not use fields such as `bill_generated` or an unrelated field such as `MESS_ID` as an integration protocol. Represent synchronization with explicit event and job tables.

## Payments and external integrations

Payment flows must be designed as idempotent state machines. The backend creates a server-side payment intent and amount; the browser never determines the final amount. The gateway callback is verified cryptographically, matched to a unique payment intent, recorded as an immutable event, and processed once. Repeated callbacks must return the existing outcome rather than create duplicate fees or receipts.

Use an outbox pattern: the business transaction and an outbound event are committed together, and a worker delivers the event to email, SMS, payment reconciliation, or external SIS/COE integrations. Go's standard database facilities support connection pooling, prepared statements, transactions, and context cancellation, which are useful building blocks for this design [2] [3]. The application still needs explicit libraries and policies for authentication, authorization, migrations, validation, queues, and observability.

## Scaling for 50,000+ students

Fifty thousand students does not automatically require microservices. The likely difficulty is peak concurrency during registration, fee deadlines, result publication, hostel allocation, and transport booking. Scale the Go API horizontally behind a load balancer, keep application instances stateless, store sessions and rate limits in Redis or the database, use database connection pools, add indexes based on query plans, cache read-heavy reference data, and move reports, imports, notifications, reconciliation, and bulk operations to workers.

For high-contention operations such as room allocation, bus capacity, fee payment confirmation, and course registration, enforce correctness in the database transaction with unique constraints, row locks or appropriate isolation, and idempotency keys. Load-test these peak workflows rather than relying on average daily traffic. Use read replicas only after measuring read pressure and confirming that eventual consistency is safe for the relevant screen.

| Concern | Initial control | Later scale option |
|---|---|---|
| API traffic | Stateless Go instances behind a load balancer | Horizontal autoscaling and edge caching |
| Database | Proper indexes, constraints, pooled connections, query plans | Read replicas, partitioning, archival strategy |
| Sessions and rate limits | Redis or database-backed session store | Managed Redis cluster |
| Reports and bulk imports | Background workers and queued jobs | Dedicated reporting database or warehouse |
| Payments | Idempotency, unique gateway references, reconciliation jobs | Dedicated payment/reconciliation service |
| Files and documents | Object storage with signed URLs | Lifecycle policies and scanning pipeline |
| Observability | Structured logs, metrics, traces, alerts | Centralized SRE platform and SLOs |

## Security baseline

Do not expose the current system's database credentials, gateway keys, OAuth secrets, or signing keys in any repository. Rotate every credential that appeared in the supplied PHP archive. Use secret management, short-lived credentials where possible, least-privilege database accounts, HTTPS, secure cookies, CSRF protection for browser flows, strict validation, output encoding, rate limits, audit logging, and dependency scanning.

Use parameterized queries or safe repository methods throughout the Go backend. OWASP recommends prepared statements/parameterized queries and allow-list validation instead of concatenating user input into dynamic SQL [4]. Store passwords only as adaptive hashes such as Argon2id, bcrypt, or PBKDF2, never as plaintext or fast unsalted hashes [5]. Use centralized, server-side session management with secure cookie attributes, rotation after authentication, timeouts, and revocation [6].

## Migration plan

Begin with an authorized inventory of the Laravel, JSP, and PHP systems, including routes, database schemas, stored procedures, scheduled jobs, integrations, reports, roles, and user journeys. The public SIS login page is not enough to determine the protected implementation. Obtain repository access and schema-only database exports before making irreversible design decisions.

Implement a vertical slice first: login/SSO, person lookup, student dashboard, one staff approval flow, one admin configuration flow, one fee due, one payment intent, and one audit event. Then add transport booking and hostel allocation using the same authorization, transaction, and audit patterns. Run the new and old systems in parallel for selected modules, reconcile counts and financial totals, and migrate domain by domain. Keep the old systems read-only during cutover and maintain a rollback plan.

## Final answer to the proposed design

Your proposed direction is sound with one adjustment: use **one common Go backend and separate Vue role interfaces**, but do not start with three independent deployments or microservices. Start with a modular Go monolith, one database, one identity system, and one shared Vue codebase with Student, Staff, and Admin route groups. Move to separate Vue applications only when the teams, release cycles, or security boundaries genuinely require it. This gives the university a unified source of truth while preserving role-specific user experiences and leaving a safe path for future scale.

## References

[1]: https://vuejs.org/guide/scaling-up/state-management "Vue State Management documentation"
[2]: https://go.dev/doc/ "Go official documentation"
[3]: https://go.dev/doc/tutorial/database-access "Go database access tutorial"
[4]: https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html "OWASP SQL Injection Prevention Cheat Sheet"
[5]: https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html "OWASP Password Storage Cheat Sheet"
[6]: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html "OWASP Session Management Cheat Sheet"
