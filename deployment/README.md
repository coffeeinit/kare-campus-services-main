# KARE Campus Services - Docker Deployment

Each service has its own **standalone** `docker-compose.yml` in its own folder.
There is no root compose file and no start script — you run each service
folder independently with plain `docker-compose` commands.

## Architecture

```mermaid
flowchart TB
    subgraph internet["Internet"]
        user["User / Browser"]
    end

    subgraph booking_net["booking-network"]
        traefik["Traefik\n:80 / :443\nreverse proxy + auto-SSL"]
        app["booking-app\n:8000\nOctane + Queue + Scheduler"]
        pgbouncer["pgbouncer\n:6432\nconnection pooler"]
        postgres["postgres\n:5432 / :9187\n+ postgres-exporter"]
        redis["redis\n:6379 / :9121\n+ redis-exporter"]
    end

    subgraph monitoring_net["monitoring-network"]
        prometheus["prometheus\n:9090\nscrapes all services"]
        grafana["grafana\n:3000\ndashboards"]
        infra["infra-metrics\n:9100 / :8080\nnode-exporter + cadvisor"]
    end

    user -->|"HTTPS"| traefik
    traefik -->|routes to| app
    traefik -.->|routes to, dashboard| grafana
    traefik -.->|routes to, dashboard| prometheus

    app -->|"SQL via pool"| pgbouncer
    pgbouncer -->|"SQL"| postgres
    app -->|"cache / queue / sessions"| redis

    prometheus -->|scrapes :8000/metrics| app
    prometheus -->|scrapes :9187| postgres
    prometheus -->|scrapes :9121| redis
    prometheus -->|scrapes :9127| pgbouncer
    prometheus -->|scrapes :8080| traefik
    prometheus -->|scrapes :9100 :8080| infra
    grafana -->|queries| prometheus

    style traefik fill:#3b82f6,color:#fff
    style app fill:#f97316,color:#fff
    style postgres fill:#336791,color:#fff
    style redis fill:#dc2626,color:#fff
    style pgbouncer fill:#336791,color:#fff
    style prometheus fill:#e6522c,color:#fff
    style grafana fill:#f46800,color:#fff
    style infra fill:#6b7280,color:#fff
```

**Two networks, because two different concerns share them:**
- `booking-network` — the app's live request path (Traefik → app → pgbouncer → postgres, and app → redis). Anything on this network can serve real user traffic.
- `monitoring-network` — metrics/dashboards only. Prometheus sits on **both** networks (it needs to reach booking-network to scrape the app/DB/cache, and monitoring-network to be reachable by Grafana). Traefik also sits on both, purely so it can route to Grafana's and Prometheus's dashboards.

**Solid arrows** = data/traffic flow. **Dotted arrows** = not part of the live
app path (Traefik's dashboard-only routing) or currently non-functional
(see note).

Traefik exposes Prometheus metrics on its own `:8080` entrypoint (separate
from `:80`/`:443` so metrics scraping never shares a path with real user
traffic), reachable internally by Prometheus over `monitoring-network`.

## Start order at a glance

```mermaid
flowchart LR
    A["1. postgres\n+ redis"] --> B["2. pgbouncer"]
    B --> C["3. booking-app"]
    C --> D["4. traefik"]
    D --> E["5. prometheus\n+ grafana\n+ infra-metrics"]

    style A fill:#336791,color:#fff
    style B fill:#336791,color:#fff
    style C fill:#f97316,color:#fff
    style D fill:#3b82f6,color:#fff
    style E fill:#e6522c,color:#fff
```

Each stage must be healthy before starting the next — `depends_on` doesn't
work across separate compose projects, so this order used to be enforced by
you, not Docker. **`./start.sh` now enforces it for you** — see "Starting
everything" below. The manual step-by-step commands are still documented
further down for troubleshooting or partial restarts.

A root `docker-compose.yml` (using Compose's `include:`, requires Compose
v2.20+) is also provided so `docker compose ps` / `docker compose logs -f
<service>` work across all 8 services from one place — but it does **not**
replace `start.sh` for first boot, since `include` doesn't add cross-project
ordering either.

## Starting everything

```bash
./start.sh
```

Runs every stage below in order, waiting for each service's healthcheck
before starting the next, and bootstraps the networks + acme.json along the
way. Safe to re-run. To resume from a specific stage (e.g. after fixing a
`.env` file mid-boot):

```bash
./start.sh --from pgbouncer   # stages: networks, acme, data, pgbouncer, app, traefik, monitoring
```

## One-time setup (before starting ANY service)

The services still need to reach each other by name (the app needs to reach
Postgres, Traefik needs to reach the app, etc.), so two Docker networks must
exist first — created once, outside any compose file:

```bash
docker network create booking-network --subnet 172.28.0.0/16
docker network create monitoring-network --subnet 172.29.0.0/16
```

## Config files to copy per service

```bash
cp postgres/.env.example postgres/.env               # edit: POSTGRES_PASSWORD
cp redis/.env.example redis/.env                     # edit: REDIS_PASSWORD
cp pgbouncer/.env.example pgbouncer/.env              # edit: POSTGRES_PASSWORD (must match postgres/.env)
cp traefik/.env.example traefik/.env                  # edit: ACME_EMAIL
cp grafana/.env.example grafana/.env                  # edit: GRAFANA_PASSWORD
cp booking-app/booking.toml.example booking-app/booking.toml   # edit: passwords, must match .env files above
```

⚠️ `POSTGRES_PASSWORD` must be identical in `postgres/.env`, `pgbouncer/.env`,
and `booking-app/booking.toml`'s `[database].password`. `REDIS_PASSWORD` must
match between `redis/.env` and `booking.toml`'s `[redis].password`. Nothing
enforces this automatically across separate files — mismatches fail silently
at connection time, not at startup.

## Manual start order (fallback — prefer `./start.sh`)

Since each service is a separate compose project, `depends_on` doesn't work
across them — you must start services in an order where what each one needs
is already up and healthy:

```bash
# 1. Data layer first
cd postgres && docker-compose up -d --build && cd ..
cd redis && docker-compose up -d --build && cd ..

# 2. Wait for postgres to report healthy, then:
cd pgbouncer && docker-compose up -d --build && cd ..

# 3. The app (needs pgbouncer + redis already healthy)
cd booking-app && docker-compose up -d --build && cd ..

# 4. Reverse proxy (routes to booking-app)
# Traefik refuses to start unless acme.json exists with 600 permissions —
# bootstrap it once before first start (the traefik-letsencrypt volume is
# created automatically by docker-compose the first time you reference it,
# but starts empty):
docker volume create traefik_traefik-letsencrypt
docker run --rm -v traefik_traefik-letsencrypt:/letsencrypt alpine sh -c \
    'touch /letsencrypt/acme.json && chmod 600 /letsencrypt/acme.json'
cd traefik && docker-compose up -d && cd ..

# 5. Monitoring (order between these two doesn't matter)
cd prometheus && docker-compose up -d && cd ..
cd grafana && docker-compose up -d && cd ..
cd infra-metrics && docker-compose up -d --build && cd ..
```

Check a service is healthy before moving to the next:
```bash
docker-compose -f postgres/docker-compose.yml ps
```

## Services (8 containers, 8 independent compose files)

| Folder | Port | Description | Depends on (must be up first) |
|---|---|---|---|
| `postgres/` | 5432/9187 | PostgreSQL + postgres-exporter | — |
| `redis/` | 6379/9121 | Redis + redis-exporter | — |
| `pgbouncer/` | 6432/9127 | PgBouncer + exporter | postgres |
| `booking-app/` | 8000 | Laravel Octane + Queue + Scheduler | pgbouncer, redis |
| `traefik/` | 80/443 | Reverse proxy, auto-SSL, dashboard | booking-app (to route to it) |
| `prometheus/` | 9090 | Metrics collection | scrapes all of the above |
| `grafana/` | 3000 | Dashboards | prometheus |
| `infra-metrics/` | 9100/8080 | node-exporter + cadvisor | — |

## Stopping / restarting a single service

Since each is independent, manage them one at a time:
```bash
cd booking-app && docker-compose down
cd booking-app && docker-compose restart
cd booking-app && docker-compose logs -f --tail=100
```

Stopping `postgres` or `redis` this way does NOT remove their data — it's on
named volumes (`postgres-data`, `redis-data`) local to that service's compose
project, untouched until you `docker-compose down -v`.

## TOML Configuration

The application uses **TOML as primary config** (`booking-app/booking.toml`),
loaded via `bootstrap/load-toml-env.php`.

### Key mappings:
```toml
[app]
url = "https://booking.university.com"      -> APP_URL
debug = false                                -> APP_DEBUG

[database]
host = "127.0.0.1"                          -> DB_HOST
port = 6432                                  -> DB_PORT
database = "kare_campus"                    -> DB_DATABASE
username = "kare_app"                       -> DB_USERNAME
password = "..."                            -> DB_PASSWORD

[redis]
host = "127.0.0.1"                          -> REDIS_HOST
password = "..."                            -> REDIS_PASSWORD
port = 6379                                  -> REDIS_PORT
```

### Priority: Environment variables > TOML > Laravel defaults
- Docker env vars override TOML
- `ENV_TOML_PATH` (set per-container in each service's own compose file)
  points to `/etc/booking/booking.toml`

## Monitoring

- **Metrics endpoint**: `https://booking.university.com/metrics` (Prometheus format)
- **Prometheus**: `https://prometheus.booking.university.com`
- **Grafana**: `https://grafana.booking.university.com` (admin / GRAFANA_PASSWORD)
- **Traefik Dashboard**: `https://traefik.booking.university.com`

## File Structure

```
deployment/
├── README.md
├── traefik/
│   ├── docker-compose.yml
│   ├── .env.example
│   └── traefik.yml
├── booking-app/
│   ├── docker-compose.yml
│   ├── Dockerfile
│   ├── entrypoint.sh
│   ├── supervisord.conf
│   └── booking.toml.example
├── postgres/
│   ├── docker-compose.yml
│   ├── .env.example
│   ├── Dockerfile
│   ├── postgresql.conf
│   ├── init-extensions.sql
│   ├── queries.yaml
│   └── supervisord.conf
├── redis/
│   ├── docker-compose.yml
│   ├── .env.example
│   ├── Dockerfile
│   ├── redis.conf
│   └── supervisord.conf
├── pgbouncer/
│   ├── docker-compose.yml
│   ├── .env.example
│   ├── Dockerfile
│   └── supervisord.conf
├── prometheus/
│   ├── docker-compose.yml
│   ├── prometheus.yml
│   └── queries.yaml
├── grafana/
│   ├── docker-compose.yml
│   ├── .env.example
│   ├── datasources.yml
│   ├── dashboards.yml
│   └── dashboards/           # add your own dashboard JSON here
└── infra-metrics/
    ├── docker-compose.yml
    ├── Dockerfile
    └── supervisord.conf
```

## Production Notes

1. **Domains**: Update `booking.university.com` and its subdomains across
   every service's `docker-compose.yml` labels and in `booking.toml`.
2. **Let's Encrypt**: Traefik auto-provisions certs into its own
   `traefik-letsencrypt` volume. Set a real `ACME_EMAIL` in `traefik/.env`.
3. **Resources**: Adjust `deploy.resources` limits per service, per your
   server's actual specs — `postgres/docker-compose.yml` currently assumes
   a high-RAM server (32GB+).
4. **Backups**: Mount the `postgres-data` volume (owned by
   `postgres/docker-compose.yml`) to external storage.
5. **Secrets**: Never commit any `.env` or `booking-app/booking.toml` with
   real passwords.
6. **Networks are NOT managed by any compose file** — if you ever run
   `docker network rm booking-network`, every service silently stops being
   able to reach every other service until you recreate it and restart them.
