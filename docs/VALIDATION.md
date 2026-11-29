# Validación de Fork Panel Core

Fecha: 2026-11-29. Base XC_VM: `98cd2d7a36b64255b1cd72d5533e881750cfa48e`.

## Comprobado localmente

- Procedencia registrada; texto de AGPL idéntico al upstream.
- Nombre de respaldo, nombre inicial de instalación, logotipo/favicon y marcadores de atribución/código fuente.
- Sintaxis del instalador Python mediante AST, sin ejecutar sus operaciones privilegiadas.
- 8 pruebas propias: 7 del selector de paquetes (TAR/ZIP válidos, ausencia, archivos corruptos, TAR inválido con ZIP válido, rechazo de traversal ZIP y enlaces TAR), sin descargas ni servicios; y una regresión JavaScript de escape de comillas en los registros VOD, ejecutada con Node.js.
- Clasificador de rutas de CI heredado, adaptado a `quality/`.
- Límite de empaquetado de balanceadores: manifiesto de 864 archivos sin rutas obsoletas, sin árboles privilegiados y sin borrar archivos incluidos durante actualización.
- Construcción MAIN (`make new && make main`): permisos y ausencia de punteros LFS comprobados por el Makefile; sumas SHA-256 del TAR y ZIP verificadas.
- Contenido del paquete contrastado con el checkout: licencia, avisos, procedencia, SVGs, nombre inicial e instalador local.
- Parseo con Tree-sitter de los archivos PHP personalizados: sin errores de gramática detectados. Esto no sustituye `php -l` ni PHPUnit. La CI remota además comprueba PHP nativo.
- La primera ejecución remota detectó un helper heredado que no escapaba comillas en `vod_import_logs.php`; se corrigió sin omitir la prueba `AdminViewEscapeHelpersTest`.

## Pendiente de ejecución

- PHP nativo (`php -l`) y la suite completa de PHPUnit no pudieron ejecutarse localmente: este entorno no dispone de PHP, Docker ni Podman. La CI de GitHub (`.github/workflows/fork-ci.yml`) dispone de PHP 8.3, MariaDB 11.4 y Redis. Consulta el resultado del workflow y las notas de la release para su estado remoto.
- Instalación en VM con un sistema operativo compatible, base de datos, binarios externos y servicios.
- Acceso administrativo/revendedor, aislamiento de permisos, reproducción, balanceo y actualización en un entorno real.
- Verificación de licencias/disponibilidad de binarios y servicios externos según el despliegue.

No se han ejecutado instaladores como root ni cambiado servidores. La versión de distribución se identifica en `VERSION`; `scripts/package-release.sh` genera los archivos desde un commit limpio y el pie del panel enlaza la etiqueta de la release. Su publicación no constituye una certificación de seguridad ni de preparación para producción.
