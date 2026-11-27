# Web panel

Original Vue 3 + TypeScript admin shell for Fork Panel Core.

## Implemented

- JWT login and session bootstrap.
- Dashboard (lines/streams counts, recent streams).
- Lines: list, create, enable/disable, connection limit, delete.
- Streams: list, create, enable/disable, delete.
- Movies: catalog cards, metadata, S3/HTTP sources and player.
- Series: series list, episode management and episode playback.
- EPG: XMLTV import, channel/programme browser.
- Bouquets: create and curate stream groups.
- Resellers (owner/admin): create, credit/debit and inspect wallet ledger.
- Billing (owner/admin): plans, invoices and wallet-charged payments.
- Settings: panel/media paths and encrypted TMDB key.
- Library: preview/import folder scans for movies and series.
- Player: panel-owned test player; issues an internal test grant without
  consuming a client line.
- Docker image with nginx reverse proxy for `/api` and `/v1`.

## Development

The Symfony API must be on `http://127.0.0.1:8080`.

```bash
npm install
npm run dev
```

Vite proxies `/api` to the control plane. The player calls the gateway URL from
`STREAM_GATEWAY_PUBLIC_URL`; the Go data plane allows CORS for media GETs.

## Build

```bash
npm run build
```

## Roadmap

- Reseller and subscriber role views.
- Category/EPG/VOD management screens.
- Audit log and billing screens.
- Playwright end-to-end suite in CI.
