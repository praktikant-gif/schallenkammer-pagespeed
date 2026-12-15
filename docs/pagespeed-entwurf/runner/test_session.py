"""Run alongside patched test_pull.py. No external hosts."""
import base64
import os
import subprocess
from unittest.mock import patch
import unittest
import release
import test_pull
from test_deploy import NAME, NEW, OLD


class Session(unittest.TestCase):
    def setUp(self):
        self.fixture = test_pull.PullTests('test_default_fetch_only')
        self.fixture.setUp()
        self.addCleanup(self.fixture.doCleanups)

    def simulate(self, fail):
        f = self.fixture
        extra = NAME.replace('test.phtml', 'extra.phtml')
        head = f.commit(extra, NEW)
        report = {}
        def git(*args):
            return subprocess.check_output(['git', *args], cwd=f.source, env=f.env)
        def measure():
            self.assertEqual((f.root / extra).read_bytes(), NEW)
            if fail:
                raise RuntimeError('synthetic audit failure')
            return [{} for _ in range(6)]
        with patch.dict(os.environ,PATH=str(f.tools)+':'+os.environ['PATH']), patch.dict(release.FIXED, MW_PATH=str(f.root)), patch.dict(os.environ,
                  SIGN_SEED=base64.b64encode(bytes.fromhex(f.seeds['release'])).decode()), subprocess.Popen(
                  [f.tools / 'bash', f.admin / 'pull.sh','--event'], env=f.env,
                  stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE,bufsize=0) as proc:
            if fail:
                with self.assertRaises(RuntimeError):
                    release.session(proc,git,head,os.environ.copy(),report,measure)
                self.assertEqual(report['rollback'],'confirmed')
                self.assertEqual(f.file.read_bytes(),OLD)
                self.assertFalse((f.root / extra).exists())
            else:
                release.session(proc,git,head,os.environ.copy(),report,measure)
                self.assertEqual(report['status'],'passed')
                self.assertEqual(f.current.read_text(),head)

    def test_confirm(self):
        self.simulate(False)

    def test_audit_failure(self):
        self.simulate(True)

    def test_invalid_js(self):
        f=self.fixture
        head=f.commit(NAME.replace('.phtml','.js'),b'if (')
        def git(*args):
            return subprocess.check_output(['git',*args],cwd=f.source,env=f.env)
        with self.assertRaises(subprocess.CalledProcessError):
            release.check_diff(git,f.base,head,os.environ.copy(),{})
