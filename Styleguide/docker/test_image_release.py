"""Exercise the release resolver against local Git objects only."""

import json
import os
import subprocess
import tempfile
import unittest
from pathlib import Path

SCRIPT = Path(__file__).resolve().with_name('image_release.sh')


class ImageReleaseTest(unittest.TestCase):
    def git(self, *args):
        return subprocess.check_output(['git', *args], cwd=self.repo, text=True).strip()

    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.repo = Path(tmp.name)
        self.git('init', '-q')
        self.git('config', 'user.email', 'test@example.com')
        self.git('config', 'user.name', 'test')
        (self.repo / 'Styleguide').mkdir()
        (self.repo / 'Styleguide/index.php').touch()
        (self.repo / 'package.json').write_text(json.dumps({'version': '1.2.3'}))
        self.git('add', '.')
        self.git('commit', '-qm', 'bumped source')
        self.source = self.git('rev-parse', 'HEAD')
        self.git('update-ref', 'refs/remotes/origin/main', self.source)
        self.git('rm', '-qr', 'Styleguide')
        self.git('commit', '-qm', 'Release build from ' + 'a' * 40)

    def resolve(self, tag, target='HEAD'):
        self.git('tag', '-am', 'release', tag, target)
        output = self.repo / 'output'
        result = subprocess.run(['bash', str(SCRIPT)], cwd=self.repo,
                                env={**os.environ, 'RELEASE_TAG': tag, 'GITHUB_OUTPUT': str(output)})
        return result.returncode, output.read_text() if output.exists() else ''

    def test_selects_parent_not_cleaned_tag(self):
        self.assertEqual(self.resolve('1.2.3'), (0, f'source={self.source}\ntag=1.2.3\n'))

    def test_rejects_mismatch(self):
        self.assertNotEqual(self.resolve('1.2.4')[0], 0)

    def test_rejects_source_tag(self):
        self.assertNotEqual(self.resolve('1.2.3', self.source)[0], 0)

    def test_skips_invalid_semver(self):
        self.assertEqual(self.resolve('1.2.3-rc.01'), (0, ''))
