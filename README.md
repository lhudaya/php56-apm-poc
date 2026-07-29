# PHP 5.6 APM PoC — Zipkin Tracer (Zero Dependency)

Proof of concept for Application Performance Monitoring on PHP 5.6 using a pure-PHP Zipkin tracer with Jaeger and Grafana.

## Stack

| Service | Port | Purpose |
|---------|------|---------|
| PHP 5.6 (Apache) | 8088 | Demo app with inline tracing |
| Jaeger | 16686 (UI), 9411 (Zipkin) | Trace collector & UI |
| Grafana | 3000 | Trace visualization via Jaeger datasource |

## Quick Start

```bash
docker-compose up --build -d
curl http://localhost:8088/
curl http://localhost:8088/api.php
```

- Jaeger UI: http://localhost:16686 (service: `php56-demo`)
- Grafana: http://localhost:3000 (admin/admin)

## Architecture

```
PHP App → HTTP POST (Zipkin JSON) → Jaeger :9411
Grafana → Jaeger datasource → Jaeger :16686
```

The tracer (`php/src/ZipkinTracer.php`) has zero external dependencies — no Composer, no PECL extensions required beyond curl (with file_get_contents fallback).
