## Fork Panel Core v0.27.0-xcvm-fork.1

**Pre-release instalable para pruebas en un servidor vacío.** Esta versión cambia la base a un fork real de XC_VM. No es una actualización compatible con Fork Panel Core v0.25/v0.26 (implementación independiente Symfony/Vue/Go).

### Instalación

Recomendado: Ubuntu 22.04/24.04 LTS o Debian 12/13, en una VM o VPS de pruebas vacío y con respaldo/instantánea.

```bash
sudo apt update
sudo apt install -y curl unzip python3
mkdir fork-panel-core-v0.27.0-xcvm-fork.1
cd fork-panel-core-v0.27.0-xcvm-fork.1
curl -fL --retry 3 -o XC_VM.zip https://github.com/TalaveraSama/fork-panel-core/releases/download/v0.27.0-xcvm-fork.1/XC_VM.zip
curl -fL --retry 3 -o SHA256SUMS https://github.com/TalaveraSama/fork-panel-core/releases/download/v0.27.0-xcvm-fork.1/SHA256SUMS
sha256sum --ignore-missing -c SHA256SUMS
# Continúa únicamente si aparece XC_VM.zip: OK
unzip XC_VM.zip
less install
sudo python3 install
```

El instalador necesita root y modifica paquetes, bases de datos y servicios. Revisa el script antes de ejecutarlo. Usa el TAR local incluido: no sustituye el fork descargando XC_VM original. No uses `/releases/latest/download/`: la release estable anterior permanece como `latest`.

### Archivos

- **XC_VM.zip**: instalador + MAIN; opción recomendada para instalación nueva.
- **xc_vm.tar.gz**: aplicación MAIN.
- **loadbalancer.tar.gz**: paquete LB, para el flujo de balanceadores de XC_VM, no para instalar MAIN.
- **install**: instalador por separado.
- **fork-panel-core-0.27.0-xcvm-fork.1-source.tar.gz**: código fuente completo, scripts de construcción y pruebas del commit publicado.
- **SHA256SUMS**: integridad SHA-256 de los archivos de distribución. No es una firma independiente.
- **INSTALL.md**, **LICENSE**, **NOTICE**, **UPSTREAM.json**, **VERSION**, **hashes.md5**.

### Cambios y comprobaciones

- Nombre Fork Panel Core, logotipo/favicon propios y enlace al código de esta etiqueta.
- XC_VM base `98cd2d7a36b64255b1cd72d5533e881750cfa48e`; identificador interno del motor `2.7.4` conservado.
- Licencia AGPL-3.0 y atribución original de Vateron Media conservadas.
- Corrección de escape de comillas en el helper de registros VOD detectada por la suite heredada, con regresión JavaScript adicional.
- La publicación está condicionada al éxito de GitHub Actions: sintaxis PHP 8.3, PHPUnit con MariaDB 11.4/Redis, 8 pruebas propias y comprobación de aislamiento del paquete LB.
- Paquetes generados desde un commit limpio. Todos los archivos subidos se contrastan con el SHA-256 calculado por GitHub antes de publicar la release.

### Limitaciones importantes

No se ha ejecutado una instalación completa en VPS ni se certifica para producción. Los binarios/datos externos dependen de los proveedores originales, y balanceo/fanout conservan los requisitos de activación de XC_VM.

**No actualices desde el panel original ni actives actualizaciones automáticas de balanceadores sin revisión**: no hay un canal de actualización remota propio del fork y podrían perderse las personalizaciones.

[Guía completa de instalación](https://github.com/TalaveraSama/fork-panel-core/blob/v0.27.0-xcvm-fork.1/docs/INSTALL.md) · [Código de esta versión](https://github.com/TalaveraSama/fork-panel-core/tree/v0.27.0-xcvm-fork.1)
