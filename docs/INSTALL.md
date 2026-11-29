# Instalar Fork Panel Core v0.27.0-xcvm-fork.1

**Versión preliminar para instalación nueva en un servidor de pruebas vacío.** No actualizar con este paquete una instalación de Fork Panel Core v0.25/v0.26 (Symfony/Vue/Go): son bases de código y esquemas de datos diferentes. No se ha ejecutado una instalación completa en un VPS como parte de esta release.

## Sistema y precauciones

- Usa Ubuntu 22.04/24.04 LTS o Debian 12/13, según los requisitos de XC_VM.
- Haz una instantánea/respaldo antes de ejecutar el instalador. Evita servidores con otros paneles, sitios o bases de datos.
- El script necesita root y administra paquetes, MariaDB, Nginx, usuarios y servicios.
- Necesita acceso a Internet para binarios, GeoIP y demás dependencias del upstream. El balanceo y fanout conservan las condiciones y claves de activación originales.

## Descargar y verificar desde tu GitHub

Ejecuta en el servidor de pruebas:

```bash
sudo apt update
sudo apt install -y curl unzip python3
mkdir fork-panel-core-v0.27.0-xcvm-fork.1
cd fork-panel-core-v0.27.0-xcvm-fork.1

curl -fL --retry 3 -o XC_VM.zip \
  https://github.com/TalaveraSama/fork-panel-core/releases/download/v0.27.0-xcvm-fork.1/XC_VM.zip
curl -fL --retry 3 -o SHA256SUMS \
  https://github.com/TalaveraSama/fork-panel-core/releases/download/v0.27.0-xcvm-fork.1/SHA256SUMS

sha256sum --ignore-missing -c SHA256SUMS
```

**No continúes si no aparece `XC_VM.zip: OK`**. No uses `/releases/latest/download/`: esta release es preliminar y `latest` puede apuntar a la implementación anterior. Los SHA-256 comprueban integridad frente al manifiesto publicado, no son una firma independiente.

## Revisar e instalar

```bash
unzip XC_VM.zip
# Revisa el script antes de ejecutarlo. Por ejemplo:
less install
sudo python3 install
```

El ZIP contiene `install` y `xc_vm.tar.gz`. El instalador utiliza ese TAR local; no descarga un panel original como sustituto. Sigue los pasos que muestra el instalador, guarda las credenciales en un lugar seguro y comprueba el acceso y la configuración inicial.

No se proporciona una contraseña fija ni se recomienda ejecutar scripts mediante `curl | bash`.

## Qué contiene la release

- `XC_VM.zip`: opción recomendada para instalar; incluye el instalador y MAIN.
- `xc_vm.tar.gz`: aplicación MAIN para uso del instalador.
- `loadbalancer.tar.gz`: paquete LB; no se ejecuta como instalador MAIN y requiere la configuración/activación de XC_VM.
- `install`: copia suelta del instalador, también incluida en el ZIP.
- `fork-panel-core-0.27.0-xcvm-fork.1-source.tar.gz`: código fuente completo de la revisión publicada, con scripts de construcción y pruebas.
- `SHA256SUMS`, `LICENSE`, `NOTICE`, `UPSTREAM.json`, `VERSION` e `INSTALL.md`.
- `hashes.md5`: compatibilidad heredada de los paquetes; para verificación manual usa SHA-256.

## Actualizaciones y soporte

La versión comercial/nombre del fork es `0.27.0-xcvm-fork.1`; el identificador interno heredado del motor sigue siendo XC_VM `2.7.4`. No se ha configurado un canal de actualizaciones remotas propio. **No apliques actualizaciones del panel original ni actualizaciones automáticas de balanceadores sin revisión**: pueden reemplazar las personalizaciones.

El código deriva de XC_VM `98cd2d7a36b64255b1cd72d5533e881750cfa48e`, bajo AGPL-3.0. El pie del panel enlaza el código de esta etiqueta. Consulta `docs/VALIDATION.md` del código publicado para conocer el alcance de la validación.

Usa solamente contenido y servicios que estés autorizado a distribuir. No se garantiza la disponibilidad de los proveedores externos ni se certifica esta versión para producción.
