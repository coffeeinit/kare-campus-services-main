#!/usr/bin/env bash
#
# start.sh — brings up all 8 KARE Campus Services in the order the README
# specifies, waiting for each stage's healthcheck before starting the next.
#
# This exists because `depends_on` doesn't work across separate Compose
# projects (each service folder is its own project) — so nothing enforces
# order automatically. This script is what enforces it.
#
# Usage:
#   ./start.sh              # full first-time boot, all stages
#   ./start.sh --from app   # resume from a given stage (see STAGES below)
#
# Safe to re-run: every step is idempotent (docker-compose up -d on an
# already-running service is a no-op; network/volume/acme.json creation
# checks for existence first).

set -euo pipefail
cd "$(dirname "$0")"

STAGES=(networks acme data pgbouncer app traefik monitoring)
FROM_STAGE="networks"

if [[ "${1:-}" == "--from" && -n "${2:-}" ]]; then
    FROM_STAGE="$2"
fi

skip_until_from() {
    local stage="$1"
    local found=0
    for s in "${STAGES[@]}"; do
        [[ "$s" == "$FROM_STAGE" ]] && found=1
        [[ "$s" == "$stage" ]] && { [[ $found -eq 1 ]] && return 0 || return 1; }
    done
    return 1
}

log()  { echo -e "\033[1;34m==>\033[0m $*"; }
warn() { echo -e "\033[1;33m!!\033[0m $*"; }
ok()   { echo -e "\033[1;32mOK\033[0m $*"; }
die()  { echo -e "\033[1;31mFAIL\033[0m $*" >&2; exit 1; }

# Wait for a container's Docker healthcheck to report "healthy".
# Falls back to just "running" if the container defines no healthcheck.
wait_healthy() {
    local container="$1"
    local timeout="${2:-120}"
    local waited=0

    if ! docker inspect "$container" >/dev/null 2>&1; then
        die "$container is not running — start it before continuing (check 'docker-compose logs' in its folder)"
    fi

    local has_check
    has_check=$(docker inspect --format='{{if .State.Health}}yes{{else}}no{{end}}' "$container")

    if [[ "$has_check" == "no" ]]; then
        warn "$container has no healthcheck defined — assuming ready"
        return 0
    fi

    log "waiting for $container to report healthy (timeout ${timeout}s)..."
    while (( waited < timeout )); do
        status=$(docker inspect --format='{{.State.Health.Status}}' "$container")
        if [[ "$status" == "healthy" ]]; then
            ok "$container is healthy"
            return 0
        elif [[ "$status" == "unhealthy" ]]; then
            docker logs --tail 30 "$container" || true
            die "$container reported unhealthy — see logs above"
        fi
        sleep 2
        waited=$((waited + 2))
    done
    die "$container did not become healthy within ${timeout}s"
}

# ---------------------------------------------------------------------------
# Stage: networks — the two shared external networks, created once
# ---------------------------------------------------------------------------
if skip_until_from networks; then
    log "stage: networks"
    docker network inspect booking-network >/dev/null 2>&1 \
        || docker network create booking-network --subnet 172.28.0.0/16
    docker network inspect monitoring-network >/dev/null 2>&1 \
        || docker network create monitoring-network --subnet 172.29.0.0/16
    ok "networks ready"
fi

# ---------------------------------------------------------------------------
# Stage: acme — bootstrap acme.json before Traefik ever starts
# ---------------------------------------------------------------------------
if skip_until_from acme; then
    log "stage: acme.json bootstrap"
    docker volume inspect traefik_traefik-letsencrypt >/dev/null 2>&1 \
        || docker volume create traefik_traefik-letsencrypt
    docker run --rm -v traefik_traefik-letsencrypt:/letsencrypt alpine sh -c \
        'test -f /letsencrypt/acme.json || touch /letsencrypt/acme.json; chmod 600 /letsencrypt/acme.json'
    ok "acme.json ready"
fi

# ---------------------------------------------------------------------------
# Stage: data — postgres + redis, in parallel, then wait on both
# ---------------------------------------------------------------------------
if skip_until_from data; then
    log "stage: data layer (postgres, redis)"
    [[ -f postgres/.env ]] || die "postgres/.env missing — cp postgres/.env.example postgres/.env and edit it first"
    [[ -f redis/.env ]] || die "redis/.env missing — cp redis/.env.example redis/.env and edit it first"
    (cd postgres && docker-compose up -d --build)
    (cd redis && docker-compose up -d --build)
    wait_healthy booking-postgres
    wait_healthy booking-redis
fi

# ---------------------------------------------------------------------------
# Stage: pgbouncer — needs postgres healthy (already guaranteed above)
# ---------------------------------------------------------------------------
if skip_until_from pgbouncer; then
    log "stage: pgbouncer"
    [[ -f pgbouncer/.env ]] || die "pgbouncer/.env missing — cp pgbouncer/.env.example pgbouncer/.env and edit it first"
    (cd pgbouncer && docker-compose up -d --build)
    wait_healthy booking-pgbouncer
fi

# ---------------------------------------------------------------------------
# Stage: app — needs pgbouncer + redis healthy (already guaranteed above)
# ---------------------------------------------------------------------------
if skip_until_from app; then
    log "stage: booking-app"
    [[ -f booking-app/booking.toml ]] || die "booking-app/booking.toml missing — cp booking-app/booking.toml.example booking-app/booking.toml and edit it first"
    (cd booking-app && docker-compose up -d --build)
    wait_healthy booking-app
fi

# ---------------------------------------------------------------------------
# Stage: traefik — needs booking-app up (to route to it) and acme.json ready
# ---------------------------------------------------------------------------
if skip_until_from traefik; then
    log "stage: traefik"
    [[ -f traefik/.env ]] || die "traefik/.env missing — cp traefik/.env.example traefik/.env and edit it first"
    (cd traefik && docker-compose up -d)
    wait_healthy booking-traefik
fi

# ---------------------------------------------------------------------------
# Stage: monitoring — prometheus, grafana, infra-metrics (order among these
# three doesn't matter, so they go up together)
# ---------------------------------------------------------------------------
if skip_until_from monitoring; then
    log "stage: monitoring (prometheus, grafana, infra-metrics)"
    [[ -f grafana/.env ]] || die "grafana/.env missing — cp grafana/.env.example grafana/.env and edit it first"
    (cd prometheus && docker-compose up -d)
    (cd infra-metrics && docker-compose up -d --build)
    (cd grafana && docker-compose up -d)
    ok "monitoring stack started (no healthchecks defined on these — check 'docker-compose ps' in each folder if unsure)"
fi

log "all stages complete."
echo
echo "  App:        https://booking.university.com"
echo "  Traefik:    https://traefik.booking.university.com"
echo "  Prometheus: https://prometheus.booking.university.com"
echo "  Grafana:    https://grafana.booking.university.com"
