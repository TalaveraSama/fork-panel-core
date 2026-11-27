# Roadmap

## Phase 0 — Foundation (current)

- [x] Clean-room repository and licensing boundary
- [x] Architecture, ADR, threat model, OpenAPI contract
- [x] Go data-plane skeleton: signed grants, SSRF allow-list, single-flight cache
- [x] Symfony control-plane skeleton and Docker Compose stack
- [ ] CI: Go tests, PHP lint, OpenAPI lint, image scan
- [ ] Provision staging environment

## Phase 1 — Identity, tenants, lines, catalog

- Users, tenants, RBAC, audit events
- Lines with bcrypt/argon2id secrets and `max_connections`
- Streams/categories CRUD with tenant isolation
- Xtream adapter: login, categories, live streams, M3U, XMLTV
- Grant issuance from control plane to data plane
- Contract tests for player_api/get.php/xmltv.php

## Phase 2 — Data plane and panel

- Go HLS playlist/segment gateway with fanout
- Redis session accounting; NATS revocation
- Vue 3 + TypeScript panel with OpenAPI client
- Stream monitoring, status history, alerts
- Load test: 500 concurrent sessions on a 1 Gbps node

## Phase 3 — VOD, EPG, resellers

- Movies, series, episodes, S3/MinIO storage
- EPG import/export
- Reseller wallets, credits, invoices
- Bouquets and playlist generation

## Phase 4 — Scale and operations

- Multi-node data plane + anycast/GeoDNS
- FFmpeg ingest/fanout, optional transcoding
- HA Postgres, Redis Sentinel, NATS JetStream
- SLO dashboards, on-call runbooks, disaster recovery drills
- External penetration test and legal review

## Definition of done (every phase)

- OpenAPI updated and linted.
- Unit + contract + integration tests green.
- Migration reversible.
- Metrics, logs, traces and alerts present.
- Threat model reviewed.
- No copied code; provenance recorded.
