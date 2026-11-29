"""Regression: DOM text encoding alone does not escape HTML attribute quotes."""
import json
from pathlib import Path
import re
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[2]


class VodLogEscapeTests(unittest.TestCase):
    @unittest.skipUnless(shutil.which('node'), 'Node.js is needed to execute the view helper')
    def test_attribute_quotes_are_encoded(self):
        source = (ROOT / 'src/Public/Views/admin/vod_import_logs.php').read_text()
        helper = re.search(r'var esc = function\(value\) \{.*?\n        \};', source, re.S)
        self.assertIsNotNone(helper)
        # Match browser div.innerHTML after setting textContent: quotes are left
        # untouched by the DOM and must be escaped by the real view helper.
        setup = '''
          const assert = require('node:assert/strict');
          const document = {createElement() {return {
            textContent: '',
            get innerHTML() {
              return String(this.textContent).replace(/&/g, '&amp;')
                .replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
          }}};
        '''
        cases = [
            (None, ''),
            ('', ''),
            (7, '7'),
            ('\" onmouseover=\"alert(1)', '&quot; onmouseover=&quot;alert(1)'),
            ("' onclick='alert(1)", '&#39; onclick=&#39;alert(1)'),
            ('<img src=x> & "test"', '&lt;img src=x&gt; &amp; &quot;test&quot;'),
        ]
        assertions = '\n'.join('assert.equal(esc(%s), %s);' % (json.dumps(value), json.dumps(expected))
                               for value, expected in cases)
        result = subprocess.run(['node', '-e', setup + helper.group(0) + assertions],
                                text=True, capture_output=True)
        self.assertEqual(result.returncode, 0, result.stderr)


if __name__ == '__main__':
    unittest.main()
