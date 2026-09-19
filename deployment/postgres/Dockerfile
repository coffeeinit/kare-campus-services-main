# Dockerfile for postgres + postgres-exporter combined
# Build: docker build -f deployment/postgres/Dockerfile -t booking-postgres .

FROM postgres:16-alpine AS base

# Install postgres-exporter
ARG EXPORTER_VERSION=v0.15.0
RUN apk add --no-cache curl && \
    curl -sSL "https://github.com/prometheuscommunity/postgres_exporter/releases/download/${EXPORTER_VERSION}/postgres_exporter-${EXPORTER_VERSION}.linux-amd64.tar.gz" | tar -xz -C /usr/local/bin --strip-components=1 && \
    apk del curl && rm -rf /tmp/*

# Install supervisor
RUN apk add --no-cache supervisor

# Copy PostgreSQL config
COPY deployment/postgres/postgresql.conf /etc/postgresql/postgresql.conf
COPY deployment/postgres/init-extensions.sql /docker-entrypoint-initdb.d/init-extensions.sql

# Healthcheck script
RUN echo '#!/bin/sh\npg_isready -U kare_app -d kare_campus' > /healthcheck.sh && chmod +x /healthcheck.sh

EXPOSE 5432 9187

CMD ["postgres", "-c", "config_file=/etc/postgresql/postgresql.conf"]