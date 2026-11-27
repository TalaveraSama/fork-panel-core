# Data plane

Go service that validates signed stream grants, fetches media segments once,
caches them on disk, and serves them with HTTP Range support.

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| GET | `/healthz` | Liveness |
| GET | `/readyz` | Readiness |
| GET | `/metrics` | Prometheus text |
| GET | `/v1/segments/{grant}` | Validated segment with Range |

## Security defaults

- HMAC-SHA256 grants, 5-minute TTL.
- Origin host allow-list (`GATEWAY_ALLOWED_HOSTS`).
- Loopback/private/link-local literal IPs rejected.
- Redirect targets re-validated (max 5).
- Max segment size and request timeouts.
- No shell execution.

## Local run

```bash
export GATEWAY_HMAC_SECRET=0123456789abcdef0123456789abcdef
export GATEWAY_ALLOWED_HOSTS=example.com
export GATEWAY_CACHE_DIR=./cache
go run ./cmd/gateway
```

## Tests

```bash
go test ./...
```
