"""Offline regression tests. No network, no Magento installation required."""
import base64
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
from unittest.mock import patch

import deploy as d

BASE, HEAD = 'a' * 40, 'b' * 40
NAME = 'app/design/frontend/demo/theme/templates/test.phtml'
JS = 'app/code/Demo/Widget/view/frontend/web/test.js'
OLD, NEW = b'<?php echo 1;', b'<?php echo 2;'


def change(data=NEW):
    return [d.digest(OLD), base64.b64encode(data).decode()]


class Tests(unittest.TestCase):
    def invoke_preflight(self, user='ssh-uj28et@a-w11wuc', extra=()):
        argv = ['deploy.py', '--preflight', '--user', user, '--identity', str(self.file),
                '--known-hosts', str(self.file), *extra]
        with patch.object(sys, 'argv', argv):
            d.main()

    def test_exact_mittwald_user_and_ssh_config(self):
        real_run = subprocess.run
        with patch.object(d, 'package') as package, patch.object(subprocess, 'run') as run:
            run.return_value.returncode = 0
            self.invoke_preflight()
            package.assert_not_called()
            args = run.call_args.args[0]
            self.assertEqual(args[-4:], ['-l', 'ssh-uj28et@a-w11wuc',
                                        'ssh.isenstedt.project.host', 'sh -s'])
            self.assertEqual(run.call_args.kwargs['input'], Path(d.__file__).with_name('preflight.sh').read_bytes())
        # -G only prints the parsed configuration. No connection or authentication.
        parsed = real_run(['ssh', '-G', *args[1:-1]], capture_output=True, check=True, text=True)
        for line in ['user ssh-uj28et@a-w11wuc', 'hostname ssh.isenstedt.project.host',
                     'port 22', 'forwardagent no', 'identityagent none']:
            self.assertIn(line, parsed.stdout.splitlines())

    def test_reject_other_users_and_mixed_mode(self):
        with patch.object(subprocess, 'run') as run:
            for user in ['ssh-uj28et', 'ssh-uj28et@a-w11wuc ', 'SSH-uj28et@a-w11wuc',
                         'ssh-uj28et@a-other', 'other@a-w11wuc', d.SSH_USER + '@other']:
                with self.assertRaisesRegex(RuntimeError, 'invalid SSH user'):
                    self.invoke_preflight(user)
            with self.assertRaisesRegex(RuntimeError, 'cannot be combined'):
                self.invoke_preflight(extra=['--execute'])
            run.assert_not_called()

    def test_read_only_probe(self):
        import shutil
        tools = self.state / 'probe-tools'
        tools.mkdir()
        (tools / 'php').symlink_to(os.environ.get('TEST_PHP') or shutil.which('php'))
        for tool in ['curl', 'grep', 'sh']:
            (tools / tool).symlink_to(shutil.which(tool))
        (self.state / 'netrc').write_text('FAKE_PRIVATE_VALUE')
        (self.root / 'app/etc/env.php').write_text('FAKE_PRIVATE_VALUE')
        script = Path(d.__file__).with_name('preflight.sh').read_text()
        script = script.replace(str(d.ROOT), str(self.root)).replace(str(d.STATE), str(self.state))

        def snapshot():
            return {p: (p.stat().st_mtime_ns, p.stat().st_mode,
                        p.read_bytes() if p.is_file() and not p.is_symlink() else None)
                    for p in self.state.parent.rglob('*')}

        def probe():
            before = snapshot()
            result = subprocess.run(['/bin/sh', '-s'], input=script, text=True,
                                    capture_output=True, env={'PATH': str(tools)})
            self.assertEqual(before, snapshot())
            self.assertNotIn('FAKE_PRIVATE_VALUE', result.stdout + result.stderr)
            return result

        missing = probe()
        self.assertEqual(missing.returncode, 1)
        self.assertIn('FAIL python3', missing.stdout)
        self.assertIn('OK physical shop root', missing.stdout)
        (tools / 'python3').symlink_to(sys.executable)
        ready = probe()
        self.assertEqual(ready.returncode, 0, ready.stdout)
        self.assertIn('WARN deployment account can read env.php', ready.stdout)
        self.state.chmod(0o755)
        self.assertIn('FAIL state ownership', probe().stdout)

    def test_old_python_stops_before_lock(self):
        with patch.object(sys, 'version_info', (3, 9)), patch.object(d, 'Site') as site:
            with self.assertRaisesRegex(RuntimeError, '3.10'):
                d.worker()
            site.assert_not_called()

    def test_child_environment(self):
        with patch.dict(os.environ, {'CI_SECRET': 'dummy', 'SSH_AUTH_SOCK': 'fake'}):
            data = d.Site.command(self.site, sys.executable, '-IB', '-c',
                                  'import os;print(sorted(os.environ))')
        self.assertNotIn(b'CI_SECRET', data)
        self.assertNotIn(b'SSH_AUTH_SOCK', data)

    def test_bad_static_target(self):
        (self.root / 'pub/static').symlink_to(self.state)
        self.payload['changes'][JS] = change(b'new')
        with self.assertRaisesRegex(RuntimeError, 'static path'):
            self.site.apply(self.payload)
        self.original()

    def test_baseline_mismatch(self):
        self.payload['base'] = 'c' * 40
        with self.assertRaisesRegex(RuntimeError, 'baseline'):
            self.site.apply(self.payload)
        self.original()

    def test_runner_and_worker_offline(self):
        import shlex
        import fcntl
        import shutil
        tools = self.state / 'tools'
        tools.mkdir()
        php = os.environ.get('TEST_PHP') or shutil.which('php')
        (tools / 'php').symlink_to(php)
        (self.root / 'bin/magento').write_text('<?php exit($argv[1] === "cache:status" || '
                                               '$argv[1] === "cache:clean" ? 0 : 1);')
        # A local executable receives the curl arguments. It cannot issue HTTP requests.
        fake = tools / 'curl'
        fake.write_text('#!/bin/sh\nfor url do :; done\ncase "$url" in\n'
                        'https://pagespeed.schallenkammer.de/) echo -n cms-index-index200;;\n'
                        'https://pagespeed.schallenkammer.de/category) echo -n catalog-category-view200;;\n'
                        'https://pagespeed.schallenkammer.de/product) echo -n catalog-product-view200;;\n'
                        '*) exit 1;; esac\n')
        fake.chmod(0o700)
        real_run = subprocess.run

        def local_ssh(argv, input, check):
            self.assertEqual(argv[0], 'ssh')
            self.assertEqual(argv[-4:-1], ['-l', 'ssh-uj28et@a-w11wuc', 'ssh.isenstedt.project.host'])
            self.assertIn('-oStrictHostKeyChecking=yes', argv)
            parts = shlex.split(argv[-1])
            self.assertEqual(parts[:3], ['python3', '-IB', '-c'])
            source = parts[3].replace("HOME = Path('/home/p-btsd26')",
                                      f'HOME = Path({str(self.state.parent)!r})')
            source = source.replace("ROOT = HOME / 'html/staging-2-kopie/shop-staging'",
                                    "ROOT = HOME / 'shop'").replace(
                                    "STATE = HOME / '.pagespeed-a-w11wuc'", "STATE = HOME / 'private'")
            (self.state / 'identity.json').write_text(json.dumps(
                [*d.IDENTITY[:2], str(self.root), *d.IDENTITY[3:]]))
            result = real_run([sys.executable, '-I', '-c', source], input=input,
                              env={'PATH': str(tools)}, capture_output=True)
            if result.returncode:
                self.assertIn(b'BlockingIOError', result.stderr, result.stderr[-500:])
            return result

        def run(*args):
            argv = ['deploy.py', '--execute', '--user', 'ssh-uj28et@a-w11wuc', '--known-hosts', str(fake),
                    '--identity', str(fake), *args]
            with patch.object(sys, 'argv', argv), patch.object(d, 'package', return_value=self.payload), \
                    patch.object(subprocess, 'run', local_ssh):
                d.main()

        with (self.state / 'lock').open('w') as stream:
            fcntl.flock(stream, fcntl.LOCK_EX)
            with self.assertRaises(SystemExit):
                run('--base', BASE)
        self.original()
        run('--base', BASE)
        self.assertEqual(self.file.read_bytes(), NEW)
        run('--rollback', self.token())
        self.original()

    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        home = Path(tmp.name).resolve()
        self.root, self.state = home / 'shop', home / 'private'
        self.state.mkdir(mode=0o700)
        self.site = d.Site(self.root, self.state)
        self.site.current.write_text(BASE)
        (self.state / 'identity.json').write_text(json.dumps(d.IDENTITY))
        (self.state / 'routes.json').write_text(json.dumps({
            'cms-index-index': '/', 'catalog-category-view': '/category',
            'catalog-product-view': '/product'}))
        (self.state / 'netrc').touch(mode=0o600)
        (self.state / 'locales.json').write_text('["de_DE"]')
        (self.root / 'var').mkdir(parents=True)
        for name in [NAME, JS, 'app/etc/env.php', 'pub/index.php', 'bin/magento']:
            path = self.root / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_bytes(OLD)
        self.file = self.root / NAME
        self.payload = dict(base=BASE, head=HEAD, changes={NAME: change()})
        self.commands = []
        self.failure = None
        self.site.command = self.simulate

    def simulate(self, *args):
        self.commands.append(args)
        if args[0] == 'curl':
            if self.file.read_bytes() == NEW and self.failure:
                return self.failure
            return {'': b'cms-index-index200', 'category': b'catalog-category-view200',
                    'product': b'catalog-product-view200'}[args[-1].split('/')[-1]]
        if args[1] in ('-l', '-r'):
            php = os.environ.get('TEST_PHP', 'php')
            return d.Site.command(self.site, php, *args[1:])
        if 'setup:static-content:deploy' in args and self.failure == b'build':
            self.failure = None
            raise RuntimeError('simulated build failure')
        return b''

    def token(self):
        return next(self.state.glob('*/manifest.json')).parent.name

    def original(self):
        self.assertEqual(self.file.read_bytes(), OLD)
        self.assertEqual(self.site.current.read_text(), BASE)
        self.assertEqual((self.root / 'app/etc/env.php').read_bytes(), OLD)
        self.assertFalse(self.site.flag.exists())
        self.assertFalse(self.site.pending.exists())

    def test_release_and_manual_restore(self):
        self.file.chmod(0o644)
        self.site.apply(self.payload)
        self.assertEqual(self.file.read_bytes(), NEW)
        self.assertEqual(self.site.current.read_text(), HEAD)
        self.assertEqual((self.state / self.token() / NAME).read_bytes(), OLD)
        self.assertEqual(sum(cmd[0] == 'curl' for cmd in self.commands), 6)
        self.site.restore(self.token())
        self.assertEqual(self.file.stat().st_mode & 0o777, 0o644)
        self.original()
        with self.assertRaises(RuntimeError):
            self.site.restore(self.token())

    def test_http_failure_and_wrong_page(self):
        for result in [b'cms-index-index401', b'cms-index-index302', b'error200']:
            self.failure = result
            with self.assertRaisesRegex(RuntimeError, 'storefront'):
                self.site.apply(self.payload)
            self.original()

    def test_build_failure(self):
        self.payload['changes'][JS] = change(b'alert(1)')
        self.failure = b'build'
        with self.assertRaisesRegex(RuntimeError, 'build failure'):
            self.site.apply(self.payload)
        self.assertEqual((self.root / JS).read_bytes(), OLD)
        self.assertEqual(sum('setup:static-content:deploy' in c for c in self.commands), 2)
        self.original()

    def test_partial_write(self):
        self.payload['changes'][JS] = change(b'new')
        atomic = d.atomic

        def inject(path, data, *args):
            if path == self.root / JS and data == b'new':
                self.assertEqual(self.file.read_bytes(), NEW)
                raise OSError('injected')
            atomic(path, data, *args)

        with patch.object(d, 'atomic', inject), self.assertRaises(OSError):
            self.site.apply(self.payload)
        self.original()

    def test_failed_rollback_then_resume(self):
        self.failure = b'error500'
        simulate = self.simulate

        def down(*args):
            if args[0] == 'curl' and self.site.pending.exists():
                return b'error500'
            return simulate(*args)

        self.site.command = down
        with self.assertRaises(RuntimeError):
            self.site.apply(self.payload)
        self.assertTrue(self.site.flag.exists())
        self.assertTrue(self.site.pending.exists())
        self.site.command = simulate
        self.site.restore(self.token())
        self.original()

    def test_corrupt_backup(self):
        self.site.apply(self.payload)
        (self.state / self.token() / NAME).write_bytes(b'corrupt')
        with self.assertRaises(RuntimeError):
            self.site.restore(self.token())
        self.assertEqual(self.file.read_bytes(), NEW)

    def test_invalid_php(self):
        self.payload['changes'][NAME] = change(b'<?php if (')
        with self.assertRaisesRegex(RuntimeError, 'command failed'):
            self.site.apply(self.payload)
        self.original()

    def test_paths(self):
        for path in ['../bad', '/tmp/bad', 'app/code/../bad.php', 'app/etc/env.php',
                     'app/code/Demo/Setup/Patch.php', 'app/code/A/etc/di.xml',
                     'pub/media/a.jpg', '.github/workflows/test.yml', 'vendor/test.php']:
            with self.assertRaises(RuntimeError):
                d.allowed(path)

    def test_symlink(self):
        self.file.unlink()
        self.file.symlink_to(self.root / 'app/etc/env.php')
        with self.assertRaises(RuntimeError):
            self.site.apply(self.payload)
        self.original()

    def test_wrong_identity(self):
        (self.state / 'identity.json').write_text('[]')
        with self.assertRaises(RuntimeError):
            self.site.apply(self.payload)
        self.assertEqual(self.commands, [])

    def test_drift(self):
        self.file.write_bytes(b'local')
        with self.assertRaisesRegex(RuntimeError, 'drift'):
            self.site.apply(self.payload)
        self.assertEqual(self.file.read_bytes(), b'local')

    def test_existing_maintenance(self):
        self.site.flag.write_text('other')
        with self.assertRaises(RuntimeError):
            self.site.apply(self.payload)
        self.assertEqual(self.site.flag.read_text(), 'other')

    def test_git_guards(self):
        with patch.object(d, 'git', return_value=b'wrong'):
            with self.assertRaisesRegex(RuntimeError, 'repository'):
                d.package(BASE)
        origin = ('https://github.com/' + d.REPO + '.git').encode()
        with patch.object(d, 'git', side_effect=[origin, HEAD.encode(), BASE.encode()]):
            with self.assertRaisesRegex(RuntimeError, 'tip'):
                d.package(BASE)
        with patch.object(d, 'git', side_effect=[origin, HEAD.encode(), HEAD.encode(), b'', b'',
                NAME.encode() + b'\0', b'100644 blob x', OLD, b'100644 blob y', NEW]):
            self.assertEqual(d.package(BASE), self.payload)

    def test_no_execution_without_flag(self):
        with patch.object(sys, 'argv', ['deploy.py', '--base', BASE, '--user', 'ssh-uj28et@a-w11wuc',
               '--identity', 'none', '--known-hosts', 'none']), patch.object(subprocess, 'run') as run:
            with self.assertRaisesRegex(RuntimeError, 'execute'):
                d.main()
            run.assert_not_called()


if __name__ == '__main__':
    unittest.main()
