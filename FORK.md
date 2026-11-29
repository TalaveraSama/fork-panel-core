# Fork Panel Core

Fork de personalización de **XC_VM** (Vateron Media), mantenido como
`fork-panel-core`.

- Upstream: https://github.com/Vateron-Media/XC_VM
- Base: rama `main`, commit `98cd2d7` (2.7.4-dev, 97 commits después de 2.7.4)
- Instalación del VPS: XC_VM 2.7.2 con los mismos assets de marca
- Licencia: **AGPL-3.0** (ver `LICENSE`)

## Cambios de este fork

| Cambio | Archivo |
|---|---|
| Logo propio "FORK PANEL CORE" | `src/Public/assets/admin/img/logo-topbar.png` |
| Hoja de estilos de marca | `src/Public/assets/admin/css/fork-panel.css` |
| Carga de la hoja en el panel | `src/Public/Views/admin/header.php` |
| Nombre por defecto "Fork Panel Core" | `header.php`, `menu.php`, `login.php` |
| Documentación del fork | `FORK.md` |

La personalización es de **marca y presentación**. No se elimina ni se altera la
atribución del pie del panel (`Vateron Media · AGPL-3.0`), que el propio XC_VM
verifica en cada petición.

## Cumplimiento AGPL-3.0

- El código de este fork se distribuye bajo AGPL-3.0.
- Se conservan los avisos de copyright, la licencia y la atribución del panel.
- Cualquier despliegue como servicio debe ofrecer el código de esta versión.
- La extensión `xcvm_core` incluida por XC_VM es un binario separado con su
  propia licencia propietaria; no forma parte de este fork.

## Instalación

Se instala igual que XC_VM:

```bash
wget https://github.com/Vateron-Media/XC_VM/releases/download/2.7.2/XC_VM.zip
unzip XC_VM.zip
sudo python3 install
```

Después de instalar, aplicar el branding:

```bash
cp src/Public/assets/admin/img/logo-topbar.png /home/xc_vm/Public/assets/admin/img/
cp src/Public/assets/admin/css/fork-panel.css /home/xc_vm/Public/assets/admin/css/
# insertar el <link> de fork-panel.css en el header instalado
```

## Estado

Fork de referencia para el panel del VPS 81. No incluye cambios en el motor ni
en la base de datos más allá del nombre del servidor y la marca visual.
