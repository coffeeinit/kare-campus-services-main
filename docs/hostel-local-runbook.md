# Hostel Local Runbook

The Hostel module runs inside the Laravel application as a modular monolith. It does not require a separate Hostel application or separate route server. PostgreSQL is supported by Laravel configuration, while SQLite remains the default development connection.

## PostgreSQL setup

Create a PostgreSQL database and application user, then copy `.env.example` to `.env` and set the PostgreSQL values:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kare_campus
DB_USERNAME=kare_app
DB_PASSWORD=change-this-secret
```

Install dependencies and generate the application key:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Run the complete schema and migration-owned RBAC policy with standard Laravel commands:

```bash
php artisan migrate:fresh --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php scripts/verify_hostel_schema.php
php scripts/verify_hostel_rbac.php
```

`RolesAndPermissionsSeeder` is intentionally empty. The roles, permissions, and role-permission assignments are created by the versioned RBAC migration. Running the seeder is harmless and does not alter authorization policy.

## Optional local Hostel demo data

For local workflow testing only, provision deterministic Hostel data with:

```bash
php artisan db:seed --class=HostelLocalDataSeeder --force
```

The optional seeder creates a sample institution, academic period, open Hostel booking cycle, Hostel block, rooms, beds, charge types, a student user, and a Hostel administrator user. Both demo users use the temporary password `ChangeMe!2026`; change or remove these records before using a shared or production database.

The demo accounts are:

| Account | Role | Purpose |
|---|---|---|
| `student.demo@kare.edu` | `student` | Student Hostel application, leave, attendance, and allocation workflows |
| `hostel.admin@kare.edu` | `hostel_admin` | Hostel master data, approval, allocation, reports, gate, and reconciliation workflows |

## Start and validate

```bash
php artisan optimize:clear
php artisan view:cache
php artisan route:list --path=hostel
php artisan test
php artisan serve
```

The main student entry point is `/student/hostel`. Staff operations are under `/hostel`, with permissions enforced by Spatie middleware and roles loaded from the database migration.

## Production integration requirements

The core Hostel schema, RBAC, routes, views, and transactional workflows run locally without external provider credentials. The following environment values are required only when exercising external systems:

```dotenv
KARE_FEES_URL=
KARE_FEES_API_KEY=
KARE_FEES_CHECKSUM_KEY=
KARE_COE_URL=
KARE_COE_API_KEY=
KARE_BILLDESK_URL=
KARE_BILLDESK_API_KEY=
KARE_BILLDESK_MERCHANT_ID=
KARE_BILLDESK_REQUEST_TYPE=0122
KARE_BILLDESK_CHECKSUM_KEY=
KARE_MAILER_URL=
KARE_MAILER_API_KEY=
```

The external boundaries are intentionally disabled until their URLs, credentials, payload contracts, and production database mappings are supplied. The legacy PHP behavior is represented by Laravel services, but the application must not guess provider contracts or use legacy hardcoded credentials.

## PostgreSQL verification evidence

The repository validation was executed against PostgreSQL 16 with fresh migrations. The Hostel schema verifier passed for all Hostel tables, the RBAC verifier passed before and after the empty seeder, 50 public tables were created, 36 permissions and 13 roles were created by migration, 150 role-permission assignments were present, and the test suite passed with 4 tests and 52 assertions.
