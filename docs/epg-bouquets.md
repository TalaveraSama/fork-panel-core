# EPG and bouquets

## EPG

- `epg_channels` (tenant, XMLTV id, name, icon, optional stream link).
- `epg_programmes` (channel, title, description, start/end).
- XMLTV import: `POST /api/v1/epg/import` with the raw XMLTV body
  (`Content-Type: application/xml`, max 16 MB). Duplicate channel/slot rows are
  ignored.
- Browse: `GET /api/v1/epg/channels`, `GET /api/v1/epg/programmes?channel_id=`.
- Player export: `GET /xmltv.php?username=&password=` returns the tenant's
  channels and programmes for the last two hours onward (up to 5000 rows).

The import is intentionally idempotent at slot level. Mapping an EPG channel to a
stream is supported by the schema but not yet exposed in the UI.

## Bouquets

- `bouquets`: tenant-owned named groups.
- `bouquet_items`: ordered stream membership.
- API:
  - `GET/POST /api/v1/bouquets`
  - `GET/PATCH/DELETE /api/v1/bouquets/{id}`
  - `POST /api/v1/bouquets/{id}/streams`
  - `DELETE /api/v1/bouquets/{id}/streams/{streamId}`
- The admin panel can create bouquets and add/remove streams.

Bouquets are not yet assigned to lines or used to filter Xtream/M3U output; that
is the next compatibility step.

## Tests

- XMLTV import (channel + programme).
- XMLTV export via `/xmltv.php`.
- Bouquet create + add stream + item listing.
