# Web panel (Phase 2)

The admin, reseller and subscriber UI will live here as a Vue 3 + TypeScript
application generated against `api/openapi.yaml`.

Planned stack:

- Vue 3, TypeScript, Vite, Pinia, Vue Router, Tailwind CSS.
- OpenAPI-generated API client (`openapi-typescript` + `openapi-fetch`).
- Playwright end-to-end tests and Vitest unit tests.
- No code or design assets copied from another panel.

Until Phase 2, the control-plane API is the integration surface.
