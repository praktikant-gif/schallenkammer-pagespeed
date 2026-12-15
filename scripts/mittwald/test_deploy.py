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
            self.assertEqual(argv[-2], 'test@ssh.isenstedt.project.host')
            self.assertIn('-oStrictHostKeyChecking=yes', argv)
            parts = shlex.split(argv[-1])
            self.assertEqual(parts[:3], ['python3', '-I', '-c'])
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
            argv = ['deploy.py', '--execute', '--user', 'test', '--known-hosts', str(fake),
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
        with patch.object(sys, 'argv', ['deploy.py', '--base', BASE, '--user', 'test',
               '--identity', 'none', '--known-hosts', 'none']), patch.object(subprocess, 'run') as run:
            with self.assertRaisesRegex(RuntimeError, 'execute'):
                d.main()
            run.assert_not_called()


if __name__ == '__main__':
    unittest.main()
