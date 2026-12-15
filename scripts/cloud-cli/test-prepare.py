import os
import subprocess
import runpy
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

mod = runpy.run_path(str(Path(__file__).with_name('prepare-upload.py')))
plan = mod['plan']
p = dict(id='synthetic', shortId='p-btsd26')
a = dict(projectId=p['id'], shortId='a-w11wuc')
info = "hostname: 'ssh.isenstedt.project.host'\nusername: 'ssh-uj28et@a-w11wuc'\ndirectory: '{}'"


class Prepare(unittest.TestCase):
    def test_fingerprint(self):
        verify = mod['verified_identity']
        with patch.dict(verify.__globals__, key_ready=lambda: True), \
                patch.dict(os.environ, MITTWALD_SSH_IDENTITY_FILE='/tmp/fixture'), \
                patch('subprocess.run') as run:
            run.return_value.stdout = b'synthetic YWJj comment'
            self.assertFalse(verify())
            with patch.dict(verify.__globals__, IDENTITY_SHA256='SHA256:ungWv48Bz+pBQUDeXa4iI7ADYaOWF3qctBD/YfIAFa0'):
                self.assertTrue(verify())
            self.assertEqual(run.call_args.kwargs['env'], {'SSH_ASKPASS_REQUIRE':'never'})
            run.return_value.stdout = b'invalid'
            self.assertFalse(verify())
            run.side_effect = subprocess.CalledProcessError(1, 'ssh-keygen')
            self.assertFalse(verify())

    def test_missing_identity(self):
        with patch.dict(os.environ, MITTWALD_SSH_IDENTITY_FILE=''), patch('subprocess.run') as run:
            self.assertFalse(mod['verified_identity']())
            run.assert_not_called()

    def test_subdir(self):
        cmd = plan({'project':p},{'appInstallation':a},info.format(mod['BASE']))
        self.assertTrue(cmd.endswith('--remote-sub-directory shop-staging'))
        self.assertIn('--dry-run',cmd)
        self.assertNotIn('--delete',cmd)

    def test_direct(self):
        cmd = plan(p,a,info.format(mod['TARGET']))
        self.assertNotIn('--remote-sub-directory',cmd)
        self.assertIn('--dry-run',cmd)

    def test_reject(self):
        valid = info.format(mod['TARGET'])
        for bad in (valid+'/shop-staging',valid+'/..',valid.replace('isenstedt','invalid'),
                    valid.replace('uj28et','invalid'),valid+'\ndirectory: other'):
            self.assertRaises(ValueError, plan, p,a,bad)
        self.assertRaises(ValueError,plan,p,dict(a,projectId='wrong'),valid)

    def test_private_directory(self):
        with tempfile.TemporaryDirectory(dir='/tmp') as d:
            k = Path(d)/'fixture'
            k.write_text('synthetic')
            k.chmod(0o400)
            with patch.dict(os.environ, MITTWALD_SSH_IDENTITY_FILE=str(k)):
                self.assertTrue(mod['key_ready']())
                k.parent.chmod(0o755)
                self.assertFalse(mod['key_ready']())
                k.parent.chmod(0o700)
                os.link(k, Path(d)/'alias')
                self.assertFalse(mod['key_ready']())

    def test_unsafe_paths(self):
        with tempfile.TemporaryDirectory(dir='/tmp') as d:
            k = Path(d)/'fixture'
            k.write_text('synthetic')
            k.chmod(0o600)
            (Path(d)/'symlink').symlink_to(k)
            for name in ['symlink', 'missing', 'bad path', 'bad;name', './fixture']:
                if name.startswith('bad'):
                    f = Path(d)/name
                    f.write_text('synthetic')
                    f.chmod(0o600)
                with patch.dict(os.environ, MITTWALD_SSH_IDENTITY_FILE=d+'/'+name):
                    self.assertFalse(mod['key_ready']())

    def test_permissions(self):
        with tempfile.TemporaryDirectory(dir='/tmp') as d:
            k=Path(d)/'fixture'
            k.write_text('synthetic')
            with patch.dict(os.environ,MITTWALD_SSH_IDENTITY_FILE=str(k)):
                k.chmod(0o600)
                self.assertTrue(mod['key_ready']())
                k.chmod(0o644)
                self.assertFalse(mod['key_ready']())


if __name__ == '__main__':
    unittest.main()
