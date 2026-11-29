#!/usr/bin/env python3
"""Offline checks for Fork Panel Core; never starts or changes a server."""
import ast
import hashlib
import json
from pathlib import Path
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]


def main():
    provenance = json.loads((ROOT / 'UPSTREAM.json').read_text())
    assert provenance['commit'] == '98cd2d7a36b64255b1cd72d5533e881750cfa48e'
    license_text = (ROOT / 'LICENSE').read_bytes()
    assert hashlib.sha256(license_text).hexdigest() == provenance['license_sha256']
    assert b'GNU AFFERO GENERAL PUBLIC LICENSE' in license_text
    helpers = (ROOT / 'src/Core/Util/AdminHelpers.php').read_text()
    for marker in (provenance['fork'], provenance['repository'], '>Vateron Media<', 'https://www.gnu.org/licenses/agpl-3.0.html'):
        assert marker in helpers, f'Missing source or attribution: {marker}'
    for name in ('admin/login.php', 'admin/header.php', 'admin/menu.php', 'reseller/login.php', 'layouts/reseller/header.php', 'player_v2/login.php', 'portal/index.php'):
        text = (ROOT / 'src/Public/Views' / name).read_text()
        assert "?: 'Fork Panel Core'" in text, name
        assert 'server_name' in text, f'Configured panel names must remain supported: {name}'
    for name in ('layouts/player_v2/footer.php', 'player_v2/login.php', 'portal/index.php'):
        assert 'AdminHelpers::getAttribution()' in (ROOT / 'src/Public/Views' / name).read_text(), name
    assert "(1, 'Fork Panel Core', 'Europe/London'" in (ROOT / 'src/bin/install/database.sql').read_text()
    for asset in ('fork-panel-core.svg', 'fork-panel-core-icon.svg'):
        ET.parse(ROOT / 'src/Public/assets/admin/img' / asset)
    for name in ('admin/menu.php', 'layouts/reseller/menu.php', 'layouts/player_v2/header.php'):
        text = (ROOT / 'src/Public/Views' / name).read_text()
        assert 'fork-panel-core-icon.svg' in text, f'Use compact icon beside the menu label: {name}'
    for path in ROOT.glob('src/Public/Views/**/*.php'):
        assert 'logo-topbar.png' not in path.read_text(), str(path)
        assert 'favicon.ico' not in path.read_text(), str(path)
    ast.parse((ROOT / 'install').read_text())
    assert {path.name for path in (ROOT / '.github/workflows').glob('*.yml')} == {'fork-ci.yml'}
    makefile = (ROOT / 'Makefile').read_text()
    assert 'cp LICENSE NOTICE UPSTREAM.json "$(TEMP_DIR)/"' in makefile
    assert makefile.count('>> SHA256SUMS') == 3
    assert (ROOT / 'quality/phpstan.dist.neon').is_file()
    assert 'build/phpstan' not in makefile
    print('Fork checks passed: provenance, AGPL, branding, attribution, installer syntax and packaging.')


if __name__ == '__main__':
    main()
