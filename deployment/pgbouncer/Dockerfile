# Dockerfile for pgbouncer + pgbouncer-exporter combined
# Build: docker build -f deployment/pgbouncer/Dockerfile -t booking-pgbouncer .

FROM edoburu/pgbouncer:latest AS base

# Install pgbouncer-exporter
ARG EXPORTER_VERSION=latest
RUN apk add --no-cache curl && \
    curl -sSL "https://github.com/zhongfox/pgbouncer-exporter/releases/download/v0.1.0/pgbouncer-exporter-linux-amd64" -o /usr/local/bin/pgbouncer-exporter && \
    chmod +x /usr/local/bin/pgbouncer-exporter && \
    apk del curl && rm -rf /tmp/*

# Install supervisor
RUN apk add --no-cache supervisor

EXPOSE 6432 9127

CMD ["pgbouncer"]