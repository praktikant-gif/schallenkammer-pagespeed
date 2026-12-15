"""Integration tests with real Git and PHP. The Git transport is file-only."""
import fcntl
import json
import os
from pathlib import Path
import shutil
import subprocess
import unittest

import test_deploy as fixtures
from test_deploy import NAME, NEW, OLD


class PullTests(unittest.TestCase):
    def setUp(self):
        fixtures.Tests.setUp(self)
        self.admin = self.state / 'admin'
        self.admin.mkdir(mode=0o700)
        self.source = self.state.parent / 'synthetic'
        self.source.mkdir()
        self.approval = self.state / 'install.sha'
        self.cache = self.state / 'source.git'
        self.env = {'HOME': str(self.state.parent), 'PATH': str(self.tools),
                    'GIT_CONFIG_NOSYSTEM': '1', 'GIT_ALLOW_PROTOCOL': 'file'}
        (self.tools / 'git').symlink_to(shutil.which('git'))
        self.git('init', '-q', '--initial-branch=pagespeed-deploy')
        self.git('config', 'user.name', 'Synthetic tests')
        self.git('config', 'user.email', 'synthetic@example.invalid')
        self.base = self.commit(NAME, OLD)
        self.current.write_text(self.base)
        self.head = self.commit(NAME, NEW)
        for name in ['worker.php', 'pull.php', 'pull.sh']:
            code = Path(__file__).with_name(name).read_text()
            code = code.replace(str(fixtures.d.ROOT), str(self.root)).replace(
                str(fixtures.d.STATE), str(self.state))
            code = code.replace('git@github.com:praktikant-gif/schallenkammer-pagespeed.git',
                                self.source.as_uri())
            code = code.replace('protocol.ssh.allow=always', 'protocol.file.allow=always')
            code = code.replace('protocol.https.allow=always', 'protocol.https.allow=never')
            (self.admin / name).write_text(code)
            (self.admin / name).chmod(0o700)

    def git(self, *args):
        return subprocess.check_output(['git', *args], cwd=self.source, env=self.env).decode().strip()

    def commit(self, path, data):
        file = self.source / path
        file.parent.mkdir(parents=True, exist_ok=True)
        file.write_bytes(data)
        self.git('add', '--', path)
        self.git('commit', '-qm', 'synthetic')
        return self.git('rev-parse', 'HEAD')

    def run_pull(self, *args, ok=True):
        result = subprocess.run([self.tools / 'bash', self.admin / 'pull.sh', *args],
            cwd=self.state.parent, env=self.env, capture_output=True, timeout=20, text=True)
        self.assertEqual(result.returncode == 0, ok, result.stdout + result.stderr)
        return result.stdout + result.stderr

    def approve(self, commit=None):
        self.approval.write_text(commit or self.head)
        self.approval.chmod(0o600)

    def untouched(self):
        self.assertEqual(self.file.read_bytes(), OLD)
        self.assertEqual(self.current.read_text(), self.base)
        self.assertFalse(self.pending.exists())
        self.assertFalse(self.flag.exists())
        self.assertFalse(self.log.exists())

    def test_default_fetch_only(self):
        self.approve()
        self.assertIn(self.head, self.run_pull())
        self.assertIn('UPDATE AVAILABLE', self.run_pull('--fetch'))
        self.assertTrue((self.cache / 'objects').is_dir())
        self.assertFalse((self.cache / 'app').exists())
        self.assertTrue(self.approval.exists())
        self.untouched()

    def test_bootstrap_fetch_without_shop_or_current(self):
        self.current.unlink()
        self.root.rename(self.root.with_name('offline'))
        self.assertIn('BASELINE UNSET', self.run_pull('--fetch'))
        self.assertFalse(self.current.exists())

    def test_install_default_denied(self):
        self.assertIn('installation disabled', self.run_pull('--install', ok=False))
        self.untouched()

    def test_real_git_release_and_offline_rollback(self):
        self.approve()
        self.assertIn('DEPLOY OK', self.run_pull('--install'))
        self.assertEqual(self.current.read_text(), self.head)
        self.assertFalse(self.approval.exists())
        self.assertEqual(self.file.read_bytes(), NEW)
        self.assertIn('UP TO DATE', self.run_pull())
        token = next(self.state.glob('*/manifest.json')).parent.name
        self.assertEqual((self.state / token / NAME).read_bytes(), OLD)
        self.source.rename(self.source.with_name('offline'))
        self.assertIn('ROLLBACK OK', self.run_pull('--rollback', token))
        self.assertEqual(self.file.read_bytes(), OLD)
        self.assertEqual(self.current.read_text(), self.base)
        self.assertEqual(self.log.read_text().count('https://'), 9)

    def test_no_stale_install_after_fetch_failure(self):
        self.run_pull()
        self.approve()
        self.source.rename(self.source.with_name('offline'))
        self.run_pull('--install', ok=False)
        self.untouched()

    def test_branch_advanced(self):
        self.approve()
        self.commit(NAME, b'<?php echo 3;')
        self.assertIn('does not match', self.run_pull('--install', ok=False))
        self.untouched()

    def test_foreign_branch_ignored(self):
        self.git('switch', '-qc', 'unrelated')
        self.commit(NAME, b'<?php echo 4;')
        self.assertIn(self.head, self.run_pull())
        self.untouched()

    def test_management_cannot_update_itself(self):
        original = (self.admin / 'worker.php').read_bytes()
        new = self.commit('scripts/mittwald/worker.php', b'<?php exit(88);')
        self.approve(new)
        self.assertIn('DEPLOY OK', self.run_pull('--install'))
        self.assertEqual((self.admin / 'worker.php').read_bytes(), original)
        self.assertEqual(self.file.read_bytes(), NEW)

    def test_bad_path_rejected(self):
        self.approve(self.commit('app/etc/env.php', b'bad'))
        self.run_pull('--install', ok=False)
        self.untouched()

    def test_automatic_recovery_no_replay(self):
        self.approve()
        (self.root / 'failure').write_text('error500\n')
        self.assertIn('AUTO-ROLLBACK OK', self.run_pull('--install', ok=False))
        self.assertEqual(self.current.read_text(), self.base)
        self.assertEqual(self.file.read_bytes(), OLD)
        self.assertFalse(self.approval.exists())
        self.assertIn('installation disabled', self.run_pull('--install', ok=False))

    def test_reject_unsafe_approval(self):
        self.approve()
        self.approval.chmod(0o644)
        self.assertIn('unsafe approval', self.run_pull('--install', ok=False))
        self.untouched()

    def test_shared_lock(self):
        with (self.state / 'lock').open('w') as stream:
            fcntl.flock(stream, fcntl.LOCK_EX)
            self.assertIn('locked', self.run_pull(ok=False))
        self.untouched()

    def test_cache_symlink(self):
        self.cache.symlink_to(self.root)
        self.run_pull(ok=False)
        self.untouched()

    def test_remote_history_rewrite(self):
        self.run_pull()
        self.git('switch', '-qc', 'divergent', self.base)
        other = self.commit(NAME, b'<?php echo 7;')
        self.git('branch', '-f', 'pagespeed-deploy', other)
        self.approve(other)
        self.run_pull('--install', ok=False)
        self.untouched()

    def test_malformed_transport(self):
        (self.state / 'transport').write_text('file')
        self.assertIn('invalid transport', self.run_pull(ok=False))
        self.untouched()

    def test_wrong_identity(self):
        (self.state / 'identity.json').write_text(json.dumps([]))
        self.assertIn('wrong project', self.run_pull(ok=False))
        self.assertFalse(self.cache.exists())
        self.untouched()

    def test_binary_static_asset(self):
        path = 'app/design/frontend/demo/theme/web/image.webp'
        before = bytes(range(256)) * 512
        after = before[::-1] + b'\0\n'
        base = self.commit(path, before)
        self.current.write_text(base)
        self.file.write_bytes(NEW)
        asset = self.root / path
        asset.parent.mkdir(parents=True)
        asset.write_bytes(before)
        self.approve(self.commit(path, after))
        self.run_pull('--install')
        self.assertEqual(asset.read_bytes(), after)
        token = next(self.state.glob('*/manifest.json')).parent.name
        self.run_pull('--rollback', token)
        self.assertEqual(asset.read_bytes(), before)
        self.assertEqual(self.current.read_text(), base)

    def test_added_file_denied(self):
        self.approve(self.commit('app/code/New/Extra.php', NEW))
        self.assertIn('only existing', self.run_pull('--install', ok=False))
        self.untouched()

    def test_fetch_detects_divergent_installed_version(self):
        self.git('switch', '-qc', 'divergent', self.base)
        self.current.write_text(self.commit(NAME, b'unrelated'))
        self.run_pull('--fetch', ok=False)
        self.assertFalse(self.log.exists())

    def test_pending_blocks_install(self):
        self.approve()
        self.pending.write_text('a' * 32)
        self.assertIn('pending recovery', self.run_pull('--install', ok=False))
        self.assertTrue(self.approval.exists())
        self.assertFalse(self.log.exists())
