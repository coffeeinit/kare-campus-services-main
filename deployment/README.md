# KARE Campus Services — Production Deployment Guide

**Target:** `booking.university.com`  
**Stack:** Laravel 13 + **Octane (Swoole)** + PostgreSQL + PgBouncer + Nginx  
**Config:** **TOML** (`/etc/booking/booking.toml`) — no `.env` in repo  
**Service name:** **`bookingapp`** (generic — run multiple Laravel apps on one box)  
**Hardware:** 256 GB RAM, 15 TB NVMe SSD, Ubuntu 22.04/24.04 LTS

---

## Architecture Overview

```
                    ┌─────────────────────────────────────┐
                    │           Nginx (80/443)            │
                    │  TLS, Rate Limit, Static Files      │
                    └──────────────┬──────────────────────┘
                                   │
                    ┌──────────────▼──────────────────────┐
                    │      bookingapp (Octane/Swoole)     │
                    │         Port 8000                   │
                    │  systemd: bookingapp.service        │
                    └──────────────┬──────────────────────┘
                                   │
              ┌────────────────────┼────────────────────┐
              ▼                    ▼                    ▼
    ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐
    │ bookingapp-     │  │ bookingapp-     │  │ bookingapp-     │
    │ queue.service   │  │ scheduler.service│  │ (future apps)   │
    │ Port N/A        │  │ Port N/A        │  │ feeapp:8001     │
    └─────────────────┘  └─────────────────┘  └─────────────────┘
              │                    │
              ▼                    ▼
    ┌─────────────────────────────────────┐
    │        PgBouncer (6432)             │
    │   Transaction Pooling Mode          │
    └──────────────┬──────────────────────┘
                   │
                   ▼
    ┌─────────────────────────────────────┐
    │      PostgreSQL 16 (5432)           │
    │       kare_campus DB                │
    └─────────────────────────────────────┘
```

**Each Laravel app = one `bookingapp`-style systemd unit on its own port.**  
Nginx has one `upstream` block per app.

---

## 1. Server Preparation

```bash
# Update & install base packages
apt update && apt upgrade -y
apt install -y \
    nginx \
    postgresql-16 \
    postgresql-client-16 \
    php8.3 \
    php8.3-cli \
    php8.3-fpm \
    php8.3-pgsql \
    php8.3-xml \
    php8.3-mbstring \
    php8.3-curl \
    php8.3-zip \
    php8.3-gd \
    php8.3-intl \
    php8.3-bcmath \
    php8.3-swoole \
    certbot \
    python3-certbot-nginx \
    git \
    unzip \
    supervisor \
    htop \
    iotop \
    nethogs

# Install Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install Node.js (for Vite build)
curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
apt install -y nodejs
npm install -g pnpm
```

---

## 2. PostgreSQL Setup

```bash
sudo -u postgres psql <<'SQL'
CREATE DATABASE kare_campus;
CREATE USER kare_app WITH ENCRYPTED PASSWORD 'CHANGE_THIS_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON DATABASE kare_campus TO kare_app;
ALTER USER kare_app CREATEDB;
\c kare_campus
GRANT ALL ON SCHEMA public TO kare_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO kare_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO kare_app;
SQL

# Enable extensions
sudo -u postgres psql -d kare_campus -c "CREATE EXTENSION IF NOT EXISTS pg_stat_statements;"
sudo -u postgres psql -d kare_campus -c "CREATE EXTENSION IF NOT EXISTS \"uuid-ossp\";"

# Apply optimization (from deployment/postgres/optimize.sql)
sudo -u postgres psql -d kare_campus -f /var/www/booking/deployment/postgres/optimize.sql
```

**Configure PostgreSQL for 256GB RAM** (`/etc/postgresql/16/main/postgresql.conf`):

```ini
shared_buffers = 64GB
effective_cache_size = 192GB
maintenance_work_mem = 2GB
work_mem = 256MB
max_parallel_workers_per_gather = 4
max_worker_processes = 16
max_parallel_workers = 16
wal_buffers = 16MB
checkpoint_completion_target = 0.9
random_page_cost = 1.1
effective_io_concurrency = 200
default_statistics_target = 100
log_min_duration_statement = 1000
log_line_prefix = '%t [%p]: [%l-1] user=%u,db=%d,app=%a,client=%h '
track_io_timing = on
track_functions = pl
autovacuum_max_workers = 4
autovacuum_naptime = 30s
```

```bash
systemctl restart postgresql
systemctl enable postgresql
```

---

## 3. PgBouncer (Required for Octane)

```bash
apt install -y pgbouncer

# /etc/pgbouncer/pgbouncer.ini
cat > /etc/pgbouncer/pgbouncer.ini <<'EOF'
[databases]
kare_campus = host=127.0.0.1 port=5432 dbname=kare_campus user=kare_app password=CHANGE_THIS_STRONG_PASSWORD

[pgbouncer]
pool_mode = transaction
listen_addr = 127.0.0.1
listen_port = 6432
auth_type = md5
auth_file = /etc/pgbouncer/userlist.txt
admin_users = postgres
stats_users = postgres

max_client_conn = 1000
default_pool_size = 50
reserve_pool_size = 10
reserve_pool_timeout = 5

log_connections = 1
log_disconnections = 1
log_pooler_errors = 1
EOF

# /etc/pgbouncer/userlist.txt
echo '"kare_app" "md5'$(printf "kare_appCHANGE_THIS_STRONG_PASSWORD" | md5sum | awk '{print $1}')'"' > /etc/pgbouncer/userlist.txt

systemctl restart pgbouncer
systemctl enable pgbouncer
```

---

## 4. Application Deployment

```bash
# Create app user & directories
useradd -r -s /bin/bash -d /var/www/booking www-data
mkdir -p /var/www/booking
chown -R www-data:www-data /var/www/booking

# Clone repository (as www-data)
sudo -u www-data git clone https://github.com/your-org/kare-campus-services.git /var/www/booking
cd /var/www/booking

# Install PHP dependencies
sudo -u www-data composer install --no-dev --optimize-autoloader --no-interaction

# Install JS dependencies & build assets
sudo -u www-data pnpm install --frozen-lockfile
sudo -u www-data pnpm run build
```

---

## 5. TOML Configuration (Replaces .env)

**No `.env` file in the repo.** Laravel loads from `/etc/booking/booking.toml` via `bootstrap/load-toml-env.php`.

```bash
# Create secure config directory (root only)
mkdir -p /etc/booking
chmod 700 /etc/booking

# Copy example and edit
cp /var/www/booking/deployment/config/booking.toml.example /etc/booking/booking.toml
# Edit /etc/booking/booking.toml with your values (see below)

chmod 600 /etc/booking/booking.toml
chown root:root /etc/booking/booking.toml
```

**Required edits in `/etc/booking/booking.toml`:**

| Section | Keys to Change |
|---------|----------------|
| `[app]` | `key = "base64:..."` (generate below) |
| `[database]` | `password = "..."` |
| `[mail]` | `host`, `port`, `username`, `password`, `from_address` |
| `[integrations.*]` | Fill when contracts are ready |

**Generate APP_KEY:**

```bash
cd /var/www/booking
sudo -u www-data php artisan key:generate --ansi
# Copy output to booking.toml: key = "base64:YOUR_GENERATED_KEY"
```

---

## 6. Database Migration & Seed

```bash
cd /var/www/booking

# Run migrations
sudo -u www-data php artisan migrate:fresh --force

# RBAC is created by migrations (RolesAndPermissionsSeeder is empty)
sudo -u www-data php artisan db:seed --class=RolesAndPermissionsSeeder --force

# Optional: Local demo data (REMOVE IN PROD)
# sudo -u www-data php artisan db:seed --class=HostelLocalDataSeeder --force

# Verify schema & RBAC
sudo -u www-data php scripts/verify_hostel_schema.php
sudo -u www-data php scripts/verify_hostel_rbac.php
```

---

## 7. Nginx Setup

```bash
# Copy config
cp /var/www/booking/deployment/nginx/booking.university.com.conf /etc/nginx/sites-available/
ln -sf /etc/nginx/sites-available/booking.university.com.conf /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default

# Add rate limit zones to nginx.conf http{} block
# (Edit /etc/nginx/nginx.conf and add inside http { ... })
cat >> /etc/nginx/nginx.conf <<'EOF'

# Rate limiting zones (add inside http { })
limit_req_zone $binary_remote_addr zone=api_limit:10m rate=100r/s;
limit_req_zone $binary_remote_addr zone=login_limit:10m rate=5r/m;
limit_req_zone $binary_remote_addr zone=payment_limit:10m rate=30r/m;
limit_conn_zone $binary_remote_addr zone=conn_limit:10m;
EOF

# Test & reload
nginx -t && systemctl reload nginx
systemctl enable nginx
```

**Get SSL certificate:**

```bash
certbot --nginx -d booking.university.com --email admin@university.com --agree-tos --no-eff-email
# Auto-renewal is enabled by default via systemd timer
systemctl status certbot.timer
```

---

## 8. Systemd Services (3 units)

```bash
# Copy unit files
cp /var/www/booking/deployment/systemd/*.service /etc/systemd/system/

# Reload & enable
systemctl daemon-reload
systemctl enable bookingapp laravel-queue laravel-scheduler
systemctl start bookingapp laravel-queue laravel-scheduler

# Check status
systemctl status bookingapp laravel-queue laravel-scheduler
journalctl -u bookingapp -f
```

### Service Details

| Unit | Purpose | Port | Logs |
|------|---------|------|------|
| **bookingapp.service** | HTTP server (Octane/Swoole) | 8000 | `journalctl -u bookingapp -f` |
| **laravel-queue.service** | Queue workers (payments, notifications, outbox, backups) | — | `journalctl -u laravel-queue -f` |
| **laravel-scheduler.service** | Cron (nightly fee commands) | — | `journalctl -u laravel-scheduler -f` |

**All three read config from `ENV_TOML_PATH=/etc/booking/booking.toml`** (set in each unit file).

---

## 9. Adding a Second Laravel App (e.g., `feeapp`)

```bash
# 1. New directory
mkdir -p /var/www/feeapp
chown -R www-data:www-data /var/www/feeapp
sudo -u www-data git clone ... /var/www/feeapp

# 2. New TOML config
cp /var/www/booking/deployment/config/booking.toml.example /etc/booking/feeapp.toml
# Edit feeapp.toml with different DB, port 8001, etc.
chmod 600 /etc/booking/feeapp.toml

# 3. New systemd unit (copy & modify)
cp /etc/systemd/system/bookingapp.service /etc/systemd/system/feeapp.service
# Edit feeapp.service:
#   WorkingDirectory=/var/www/feeapp
#   Environment="ENV_TOML_PATH=/etc/booking/feeapp.toml"
#   --port=8001

# 4. New nginx upstream + server block
#   upstream feeapp_backend { server 127.0.0.1:8001; }
#   server { ... proxy_pass http://feeapp_backend; }

# 5. Enable
systemctl daemon-reload
systemctl enable feeapp laravel-queue@feeapp laravel-scheduler@feeapp
systemctl start feeapp laravel-queue@feeapp laravel-scheduler@feeapp
```

---

## 10. Laravel Config Caching (Production)

```bash
cd /var/www/booking
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
sudo -u www-data php artisan event:cache
sudo -u www-data php artisan optimize
```

---

## 11. Telescope & Pulse (Internal Access Only)

```bash
cd /var/www/booking
sudo -u www-data php artisan telescope:install
sudo -u www-data php artisan telescope:publish
sudo -u www-data php artisan migrate --force

sudo -u www-data php artisan pulse:install
sudo -u www-data php artisan migrate --force

# Restrict access in app/Providers/TelescopeServiceProvider.php:
# Gate::define('viewTelescope', fn ($user) => in_array($user->email, ['admin@university.com']));
# Same for PulseServiceProvider
```

**Access:** `https://booking.university.com/telescope` and `/pulse` (nginx allows only internal IPs)

---

## 12. Backup (spatie/laravel-backup)

```bash
# Configure in config/backup.php (uses local disk to /var/www/booking/storage/app/backups)
# Schedule in routes/console.php:
# $schedule->command('backup:run')->dailyAt('04:00');

# Test backup
cd /var/www/booking && sudo -u www-data php artisan backup:run --only-db
```

---

## 13. Monitoring & Health Checks

```bash
# Laravel Health (spatie/laravel-health)
cd /var/www/booking && sudo -u www-data php artisan health

# Add to scheduler for alerts:
# $schedule->command('health:check')->everyFiveMinutes()->onFailure(function () { /* alert */ });

# Logs
journalctl -u bookingapp -f
journalctl -u laravel-queue -f
journalctl -u laravel-scheduler -f
tail -f /var/log/nginx/booking.university.com.access.log
tail -f /var/log/nginx/booking.university.com.error.log
```

---

## 14. Daily Operations

| Task | Command |
|------|---------|
| Deploy new code | `cd /var/www/booking && sudo -u www-data git pull && sudo -u www-data composer install --no-dev -o && sudo -u www-data pnpm run build && sudo -u www-data php artisan migrate --force && sudo -u www-data php artisan optimize && systemctl reload bookingapp` |
| Clear caches | `sudo -u www-data php artisan optimize:clear` |
| Run tests | `sudo -u www-data php artisan test` |
| Queue status | `sudo -u www-data php artisan queue:monitor` |
| Failed jobs | `sudo -u www-data php artisan queue:failed` / `queue:retry all` |
| Scheduler list | `sudo -u www-data php artisan schedule:list` |
| DB size | `sudo -u postgres psql -d kare_campus -c "\dt+"` |
| Reload config | Edit `/etc/booking/booking.toml` → `systemctl reload bookingapp laravel-queue laravel-scheduler` |

---

## 15. Security Checklist

- [ ] **TOML config** at `/etc/booking/booking.toml` (root:600), **not in repo**
- [ ] Nginx blocks `.env`, `.git`, `storage/`, `vendor/`, `bootstrap/cache/`
- [ ] Rate limits on login, payment callbacks, API
- [ ] TLS 1.2+ only, HSTS, secure headers
- [ ] Telescope/Pulse/Health restricted to internal IPs
- [ ] `APP_DEBUG=false` in production
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
- [ ] PostgreSQL `kare_app` user has minimal privileges (no superuser)
- [ ] PgBouncer in transaction pooling mode
- [ ] Backups encrypted & off-site (configure S3 in `backup.php`)
- [ ] `spatie/laravel-honeypot` enabled on forms
- [ ] `spatie/laravel-csp` configured (nonce-based)
- [ ] Regular `composer audit` / `npm audit`

---

## 16. Scaling (when needed)

| Component | Scale Strategy |
|-----------|----------------|
| **bookingapp (Octane)** | Increase `--workers`, add more servers to nginx `upstream bookingapp_backend` |
| **Queue** | Run multiple `laravel-queue@1`, `laravel-queue@2` systemd units |
| **PostgreSQL** | Read replica for reports, pgbouncer pool size |
| **Static assets** | CDN (Cloudflare) in front of nginx |
| **Sessions/Cache** | Redis cluster (when DB cache becomes bottleneck) |

---

## 17. Quick Reference

| Service | Port | Purpose |
|---------|------|---------|
| Nginx | 80/443 | HTTPS termination, rate limiting, static files |
| **bookingapp (Octane)** | **8000** | Application HTTP server |
| PgBouncer | 6432 | PostgreSQL connection pooler |
| PostgreSQL | 5432 | Primary database |
| Telescope | `/telescope` | Request/queue/debug UI (internal only) |
| Pulse | `/pulse` | Production metrics (internal only) |
| Health | `/up` | Load balancer health check (internal only) |

---

## Files in This Repo

```
deployment/
├── config/
│   └── booking.toml.example          # Copy to /etc/booking/booking.toml
├── nginx/
│   └── booking.university.com.conf   # Nginx config (upstream = bookingapp_backend)
├── systemd/
│   ├── bookingapp.service            # HTTP server (Octane) — RENAMED from octane.service
│   ├── laravel-queue.service         # Queue workers
│   └── laravel-scheduler.service     # Cron jobs
├── postgres/
│   └── optimize.sql                  # Indexes, materialized views, tuning
├── README.md                         # This file
bootstrap/
└── load-toml-env.php                 # TOML env loader (loaded in bootstrap/app.php)
```

---

## Support

1. **Check Telescope** (`/telescope`) — exceptions, slow queries, failed jobs, gates
2. **Check Pulse** (`/pulse`) — aggregated metrics, slow endpoints, queue throughput
3. **Logs**: `journalctl -u bookingapp -f` / `journalctl -u laravel-queue -f`
4. **Health**: `php artisan health` / `curl https://booking.university.com/up`