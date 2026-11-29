# Fork Panel Core

Fork personalizado de [XC_VM, de Vateron Media](https://github.com/Vateron-Media/XC_VM), mantenido por **TalaveraSama**. Usa el código real del proyecto original y conserva **GNU AGPL-3.0**, sus créditos y los avisos de terceros.

> **Estado: personalización inicial, pendiente de validación de instalación en una VM.** Esta rama parte del repositorio vaciado y sustituye la implementación independiente anterior. No se han migrado datos, instalado servicios ni modificado servidores existentes.

## Qué se ha personalizado

- Nombre predeterminado: **Fork Panel Core** en nuevas instalaciones.
- Nombre de respaldo en administrador, revendedores, portal y reproductor web.
- Logotipo y favicon SVG propios.
- Enlace al código fuente del fork en acceso, pies de página y portal; atribución original a Vateron Media y AGPL conservada.
- Instalador que exige un paquete local del fork y no descarga el panel original como sustituto.
- Paquetes con `LICENSE`, `NOTICE`, procedencia y sumas SHA-256.
- CI propia, sin despliegues a servidores. La publicación de una pre-release requiere una solicitud explícita y todas las comprobaciones aprobadas. Las automatizaciones originales quedan archivadas en `docs/upstream-workflows/`.

El nombre configurado por el administrador en `settings.server_name` tiene prioridad. Se conservan los identificadores técnicos de XC_VM: namespaces PHP, protocolos, nombres de paquetes, servicios, usuario `xc_vm` y rutas `/home/xc_vm`. No se eliminan controles de licencia, activación ni integridad.

## Procedencia

Código importado de `main` de XC_VM en la revisión fija
[`98cd2d7a36b64255b1cd72d5533e881750cfa48e`](https://github.com/Vateron-Media/XC_VM/commit/98cd2d7a36b64255b1cd72d5533e881750cfa48e), obtenida el **29 de noviembre de 2026**.

Consulta [UPSTREAM.json](UPSTREAM.json), [NOTICE](NOTICE), [los archivos modificados](docs/FORK_MODIFIED_FILES.txt) y [el README original](docs/UPSTREAM_README.md). Esta es una importación del código en el repositorio actual: no importa todo el historial de XC_VM ni registra automáticamente una relación de fork en la interfaz de GitHub. El historial previo de este repositorio se conserva.

## Requisitos y precauciones

Revisa los sistemas operativos y dependencias admitidos en [las instrucciones originales](docs/UPSTREAM_README.md) y `docs/en/`. La aplicación usa PHP 8.3+, MariaDB, Nginx y componentes externos de XC_VM.

**Prueba primero en una máquina virtual desechable.** El instalador se ejecuta como root y modifica paquetes, usuarios, bases de datos y servicios del sistema. No lo ejecutes en un VPS con datos sin respaldo ni sobre la anterior implementación independiente.

El código incluye las dependencias PHP de producción proporcionadas por upstream; el instalador todavía descarga binarios y datos externos. Las funciones de balanceo/fanout mantienen los requisitos de activación y las condiciones originales. Este cambio no garantiza que los proveedores externos estén disponibles ni certifica el panel para producción.

## Release instalable desde GitHub

Versión preliminar: **v0.27.0-xcvm-fork.1**, para instalación nueva, no actualización de las versiones independientes v0.25/v0.26. Sigue [INSTALL.md](docs/INSTALL.md) para descargar el ZIP de esta versión, comprobar SHA-256 e instalarlo en un servidor de pruebas.

Para empaquetar una release desde una revisión confirmada y un árbol limpio:

```bash
bash scripts/package-release.sh
```

Genera MAIN, LB, instalador, documentación, código fuente completo y manifiesto SHA-256 en `dist/`. No publica ni instala nada por sí mismo.

El workflow `Fork Panel Core` puede publicar desde la rama de esta personalización con `workflow_dispatch` y `publish_release=true`, o con un push cuyo mensaje de commit comience por `release: publish `. El job de publicación depende de todas las comprobaciones, crea un borrador, verifica el SHA-256 de cada archivo subido y solo después lo hace público como pre-release, sin cambiar la release estable `latest`. Nunca sobrescribe una release existente.

## Construir el paquete personalizado

En un checkout con los archivos del fork añadidos a Git, y con Git, GNU Make, tar, zip y utilidades de permisos instalados:

```bash
make new && make main
(cd dist && sha256sum -c SHA256SUMS)
```

El empaquetado utiliza `git ls-files`: los archivos nuevos deben estar en el índice o confirmados. No ejecutes esta secuencia con `make -j`.

Resultados locales (generados, no versionados):

- `dist/XC_VM.zip`: instalador y archivo de la aplicación.
- `dist/xc_vm.tar.gz`: aplicación personalizada.
- `dist/SHA256SUMS`: verificaciones SHA-256.
- `dist/hashes.md5`: formato de compatibilidad heredado.

Los nombres técnicos se conservan para no romper el instalador.

### Instalación de prueba

1. Transfiere `XC_VM.zip` y `SHA256SUMS` desde una fuente de confianza al servidor de pruebas.
2. Comprueba su SHA-256. Extrae `XC_VM.zip` en un directorio vacío: debe contener `install` y `xc_vm.tar.gz`.
3. Revisa el script `install`; desde ese directorio ejecuta `sudo python3 install` siguiendo la documentación original.
4. Completa la configuración inicial y verifica autenticación, permisos, reproducción y balanceo antes de considerar producción.

No se proporciona un comando que descargue y ejecute scripts remotos sin revisión.

## Actualizaciones: atención

Los mecanismos de actualización de panel y balanceadores conservan los destinos del upstream. **No apliques actualizaciones del panel desde la interfaz ni actives actualizaciones automáticas de balanceadores sin revisarlas**: podrían reemplazar esta personalización por XC_VM original.

Para actualizar este fork, integra y revisa los cambios upstream en el código, reconstruye y prueba los paquetes. Las releases del fork se publican manualmente; no hay un canal de actualización remota propio configurado. Las actualizaciones de binarios externos conservan su comportamiento original.

## Pruebas

Comprobaciones sin PHP ni base de datos:

```bash
python3 tools/check-fork.py
python3 -m unittest discover -s tests/fork -p 'test_*.py' -v
bash tools/ci/verify-lb-archive.sh
bash tools/ci/classify-ci-paths-test.sh
```

Con PHP 8.3+ y las extensiones requeridas por PHPUnit:

```bash
php tests/phpunit.phar -c tests/phpunit.xml.dist
```

La CI ejecuta las pruebas y la comprobación de sintaxis PHP. Las configuraciones de análisis se encuentran en `quality/` (antes `build/`); los targets `make phpstan`, `make cs` y `make rector` usan esa ubicación. Consulta [VALIDATION.md](docs/VALIDATION.md) para conocer qué se ha comprobado localmente y qué sigue pendiente.

## Licencia y código fuente

El código derivado de XC_VM **no es propietario**. El texto original de AGPL se conserva en [LICENSE](LICENSE); los componentes de terceros mantienen sus respectivas licencias. Antes de distribuir el fork o ofrecer una versión modificada por red, cumple las obligaciones de AGPL, incluida la disponibilidad del código fuente correspondiente.

Publica la revisión exacta desplegada, sus modificaciones y los scripts de construcción antes de ponerla a disposición de usuarios. El enlace visible al código debe apuntar al código real que estés ofreciendo; no despliegues cambios no publicados enlazando una versión antigua o privada.

Este fork no representa ni implica patrocinio de Vateron Media. Utilízalo únicamente con contenido y servicios que tengas autorización para distribuir.
