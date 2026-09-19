# Dockerfile for node-exporter + cadvisor combined
# Build: docker build -f deployment/infra-metrics/Dockerfile -t booking-infra-metrics .

FROM alpine:3.20 AS base

# Install node-exporter
ARG NODE_EXPORTER_VERSION=v1.7.0
RUN apk add --no-cache curl && \
    curl -sSL "https://github.com/prometheus/node_exporter/releases/download/${NODE_EXPORTER_VERSION}/node_exporter-${NODE_EXPORTER_VERSION}.linux-amd64.tar.gz" | tar -xz -C /usr/local/bin --strip-components=1 && \
    apk del curl && rm -rf /tmp/*

# Install cadvisor
ARG CADVISOR_VERSION=v0.49.0
RUN apk add --no-cache curl && \
    curl -sSL "https://github.com/google/cadvisor/releases/download/${CADVISOR_VERSION}/cadvisor" -o /usr/local/bin/cadvisor && \
    chmod +x /usr/local/bin/cadvisor && \
    apk del curl && rm -rf /tmp/*

# Install supervisor
RUN apk add --no-cache supervisor

EXPOSE 9100 8080

CMD ["sh", "-c", "echo 'no default cmd - use supervisord'"]