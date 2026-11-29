"""Exercise the actual archive selector without importing the privileged installer."""
import ast
from contextlib import contextmanager
import io
import os
from pathlib import Path
import stat
from types import SimpleNamespace
import tarfile
import tempfile
import unittest
import zipfile

ROOT = Path(__file__).resolve().parents[2]


@contextmanager
def working_directory(path):
    before = Path.cwd()
    os.chdir(path)
    try:
        yield
    finally:
        os.chdir(before)


class InstallerTests(unittest.TestCase):
    def setUp(self):
        tree = ast.parse((ROOT / 'install').read_text())
        wanted = {'download_xc_vm', 'is_valid_tar', 'is_valid_zip', '_safe_tar_members', '_safe_zip_members'}
        functions = [node for node in tree.body if isinstance(node, ast.FunctionDef) and node.name in wanted]
        self.assertEqual(len(functions), len(wanted))
        self.messages = []
        # No network or process module is provided. Any attempted use fails the test.
        self.namespace = {'os': os, 'stat': stat, 'tarfile': tarfile, 'zipfile': zipfile,
                          'printc': lambda message, *args: self.messages.append(message),
                          'col': SimpleNamespace(OKGREEN='', FAIL='')}
        exec(compile(ast.Module(body=functions, type_ignores=[]), '<installer-selector>', 'exec'), self.namespace)
        self.directory = tempfile.TemporaryDirectory()
        self.addCleanup(self.directory.cleanup)

    def select(self):
        with working_directory(self.directory.name):
            return self.namespace['download_xc_vm']()

    def make_zip(self, member='fork.txt'):
        with zipfile.ZipFile(Path(self.directory.name) / 'XC_VM.zip', 'w') as archive:
            archive.writestr(member, 'fork fixture')

    def test_missing_packages_fail_without_network(self):
        self.assertFalse(self.select())
        self.assertIn('Upstream panel downloads are disabled', self.messages[-1])
        self.assertEqual(list(Path(self.directory.name).iterdir()), [])

    def test_valid_local_tar_is_accepted(self):
        with tarfile.open(Path(self.directory.name) / 'xc_vm.tar.gz', 'w:gz') as archive:
            data = b'fork fixture'
            member = tarfile.TarInfo('fork.txt')
            member.size = len(data)
            archive.addfile(member, io.BytesIO(data))
        self.assertTrue(self.select())

    def test_valid_local_zip_is_accepted(self):
        self.make_zip()
        self.assertTrue(self.select())

    def test_invalid_tar_does_not_hide_valid_zip(self):
        (Path(self.directory.name) / 'xc_vm.tar.gz').write_text('invalid tar')
        self.make_zip()
        self.assertTrue(self.select())

    def test_zip_path_traversal_is_rejected(self):
        self.make_zip('../../etc/unsafe')
        self.assertFalse(self.select())

    def test_tar_symlink_is_rejected(self):
        with tarfile.open(Path(self.directory.name) / 'xc_vm.tar.gz', 'w:gz') as archive:
            member = tarfile.TarInfo('unsafe')
            member.type = tarfile.SYMTYPE
            member.linkname = '/etc/passwd'
            archive.addfile(member)
        self.assertFalse(self.select())

    def test_corrupt_archives_are_rejected_and_not_overwritten(self):
        for name in ('xc_vm.tar.gz', 'XC_VM.zip'):
            (Path(self.directory.name) / name).write_text('not an archive')
        self.assertFalse(self.select())
        self.assertTrue(all(path.read_text() == 'not an archive' for path in Path(self.directory.name).iterdir()))


if __name__ == '__main__':
    unittest.main()
