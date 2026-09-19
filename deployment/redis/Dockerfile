# Dockerfile for redis + redis-exporter combined
# Build: docker build -f deployment/redis/Dockerfile -t booking-redis .

FROM redis:7-alpine AS base

# Install redis-exporter
ARG EXPORTER_VERSION=v1.58.0
RUN apk add --no-cache curl && \
    curl -sSL "https://github.com/oliver006/redis_exporter/releases/download/${EXPORTER_VERSION}/redis_exporter-${EXPORTER_VERSION}.linux-amd64.tar.gz" | tar -xz -C /usr/local/bin --strip-components=1 && \
    apk del curl && rm -rf /tmp/*

# Install supervisor
RUN apk add --no-cache supervisor

# Copy Redis config
COPY deployment/redis/redis.conf /usr/local/etc/redis/redis.conf

EXPOSE 6379 9121

CMD ["redis-server", "/usr/local/etc/redis/redis.conf"]