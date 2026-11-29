# Paridad funcional con XC_VM 2.7.x (clean-room)

Objetivo: reproducir **comportamiento**, no código. Nada de este repositorio se
copia de Vateron/XC_VM; las funciones se especifican desde documentación pública,
la UI y pruebas de caja negra.

## Método

1. **Requisito**: una capacidad observable (pantalla, endpoint, efecto).
2. **Especificación**: entradas, salidas, estados y errores esperados.
3. **Prueba**: unitaria, contrato HTTP, integración o carga.
4. **Evidencia**: captura/log/fixture versionado.
5. **Provenance**: `docs/adr/0001-clean-room-architecture.md`; prohibido copiar
   código, plantillas o binarios del panel de referencia.

Estados:

- **Completo**: existe, tiene prueba y se verificó en el VPS.
- **Parcial**: existe la base, faltan estados/errores o prueba.
- **Faltante**: no existe.
- **Bloqueado**: depende de una decisión externa (licencia, hardware, dominio).

## Matriz

| Área | Capacidad | Estado | Hueco / criterio de aceptación |
|---|---|---|---|
| Identidad | Login JWT, `/auth/me` | Completo | — |
| Identidad | Tenants y RBAC owner/admin/reseller | Parcial | Faltan grupos y permisos por recurso; aceptar matriz rol×acción con tests |
| Líneas | CRUD, Argon2id, expiración, `max_connections` | Completo | — |
| Líneas | Bouquets por línea | Completo | — |
| Líneas | Límite de conexiones efectivo y rotación | Completo | Grant 429, heartbeat cliente/data plane, cierre y política rotate con expulsión de la sesión más antigua |
| Líneas | Bloqueo por IP, país, ISP/ASN, user-agent | Parcial | IP/CIDR y user-agent por línea aplicados en el grant; faltan país/ISP/ASN |
| Usuarios | Usuarios, resellers, wallet y créditos | Parcial | Falta auto-servicio reseller completo y grupos |
| Tickets | Soporte con mensajes y estados | Parcial | Hilos, estados y UI propios; faltan asignación, notificaciones y adjuntos |
| Auditoría | Log de acciones admin | Parcial | Mutaciones con actor/IP/estado, UI, exportación CSV y retención; faltan eventos de login |
| Catálogo | Streams live/movie/series | Completo | — |
| Catálogo | Categorías y orden | Parcial | Falta CRUD de categorías y orden estable |
| Catálogo | Bouquets ordenados | Completo | — |
| Catálogo | Providers/fuentes y salud por origen | Faltante | Alta de proveedor, reintentos, métricas |
| EPG | Import/export XMLTV, canales, programas | Completo | Falta importador incremental y mapeo automático |
| VOD | Películas, series, episodios, S3 | Completo | — |
| VOD | Timeshift / archivo | Faltante | Ventana, segmentos, playlist y retención |
| VOD | Grabaciones programadas | Faltante | Programación, cuota, descarga y limpieza |
| Motor | Copia/transcode FFmpeg, progreso, backoff | Completo | — |
| Motor | Cola VOD y MP4 fast-start | Completo | — |
| Motor | Ingesta RTMP | Faltante | Endpoint de publicación y conversión a HLS |
| Motor | Thumbnails y subtítulos | Faltante | Generación, almacenamiento y entrega |
| Entrega | Gateway HLS, caché, Range, SSRF | Completo | — |
| Entrega | Fanout multi-cliente | Faltante | Un proceso por canal, clientes adheridos, métricas |
| Entrega | Balanceo HTTP propio (sticky/least-active) | Completo | Ver `loadbalancer/` |
| Entrega | Registro de nodos y leases | Parcial | Heartbeat, UI y LB dinámico desde nodos sanos; faltan leases, drenaje y auto-registro del panel |
| Dispositivos | API Xtream (`player_api`, `get.php`, XMLTV) | Completo | — |
| Dispositivos | MAG / Stalker portal | Faltante | Endpoints, MAC, perfiles y contabilidad |
| Dispositivos | Enigma2 | Faltante | Endpoint y formato de canales |
| Web | Panel Vue, tema XUI.one, Engine | Completo | — |
| Web | Búsqueda global y acciones masivas | Parcial | Búsqueda global de líneas, streams, usuarios y tickets con UI; faltan acciones masivas |
| Facturación | Planes, facturas, wallet | Parcial | Falta renovación, impuestos, PDF y pasarela |
| Módulos | Registro de módulos | Parcial | Falta instalar/actualizar/desinstalar con firma |
| Operación | Backups cifrados y timer | Completo | Falta simulacro de restore |
| Operación | Updates y rollback del panel | Faltante | Canal de release, checksum y rollback |
| Operación | Métricas Prometheus y alertas | Parcial | `/v1/stats`; falta exporter y reglas |
| Seguridad | 2FA, rate limit login, bloqueo por fuerza bruta | Completo | TOTP con UI, códigos de recuperación de un solo uso, rate limit nginx y bloqueo 5/15 min |
| Seguridad | Blocklist IP/ASN/UA | Parcial | Blocklist global IP/CIDR y UA con API y UI; faltan ASN y país |
| Escala | HA multi-nodo y GeoDNS | Bloqueado | Requiere ≥2 servidores y DNS |
| Calidad | Carga 500 sesiones / 1 Gbps | Bloqueado | Requiere hardware de prueba |

## Puertas de aceptación

Cada capacidad nueva entra solo si:

- [ ] OpenAPI actualizado.
- [ ] Migración reversible.
- [ ] Test unitario + contrato HTTP.
- [ ] Prueba de integración en el VPS.
- [ ] Métrica/log y mensaje de error definidos.
- [ ] Amenaza revisada (SSRF, inyección, autorización).
- [ ] Sin código copiado; referencia de comportamiento en el ADR.

## Fases

### F1 — Núcleo operativo (prioridad ahora)

- Registro de servidores y heartbeat.
- Límite de conexiones y bloqueos por IP/UA.
- Tickets y auditoría.
- Matriz RBAC por recurso.
- Búsqueda global y acciones masivas.

### F2 — Streaming completo

- Timeshift/archivo y grabaciones.
- RTMP ingest.
- Thumbnails/subtítulos.
- Fanout multi-cliente.
- Pruebas de carga.

### F3 — Dispositivos y operación

- MAG/Stalker y Enigma2.
- Updates firmados y rollback.
- Módulos con ciclo de vida.
- Alertas Prometheus.

### F4 — Escala

- Nodos/leases, drenaje, cualquier/GeoDNS.
- Simulacro HA y restore.
- Capacidad medida.

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Copiar sin querer | Revisión de diff + provenance; nada de árboles de referencia en el repo |
| Streaming inestable | Pruebas con origen controlado y caos (cortes, 4xx, latencia) |
| Seguridad | Threat model por endpoint, fuzzing de entradas, SSRF allow-list |
| Recursos del VPS (1 vCPU/2 GB) | Pruebas en staging; producción en hardware mayor |
| Compatibilidad Xtream | Fixtures de caja negra, no código del panel original |

## Primer sprint (S1)

1. Entidad `Server` + heartbeat + API/UI; el LB lee nodos sanos.
2. Límite de conexiones aplicado al grant y pruebas de concurrencia.
3. Reglas de bloqueo por IP/UA en línea y global.
4. Tickets mínimo (crear, responder, cerrar).
5. Auditoría de acciones admin.

Cada punto con migración, tests y verificación en VPS.
