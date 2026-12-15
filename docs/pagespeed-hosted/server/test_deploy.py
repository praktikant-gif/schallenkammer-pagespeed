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


def sign_test_record(case, kind, expected, *, age=0, lifetime=900, signer=None):
    """Ephemeral test-only keys. Never serialize private keys to a file."""
    import time
    import shutil
    issued = int(time.time()) - age
    expires = issued + lifetime
    values = ['mittwald-v1', kind, *d.IDENTITY[:2], str(case.root), *d.IDENTITY[3:],
              *expected, str(issued), str(expires)]
    php = os.environ.get('TEST_PHP') or shutil.which('php')
    result = subprocess.check_output([php, '-r', """
        [$seed, $msg] = json_decode(stream_get_contents(STDIN), true);
        $pair = sodium_crypto_sign_seed_keypair(hex2bin($seed));
        echo json_encode([bin2hex(sodium_crypto_sign_publickey($pair)),
            base64_encode(sodium_crypto_sign_detached($msg, sodium_crypto_sign_secretkey($pair)))]);
    """], input=json.dumps([case.seeds[signer or kind], '\n'.join(values)]).encode())
    pin, sig = json.loads(result)
    record = case.state / (kind + '.json')
    record.write_text(json.dumps(dict(issued=issued, expires=expires, signature=sig)))
    record.chmod(0o600)
    return pin


def test_pins(case, source):
    return source.replace("const ISOLATION_PIN = '';", f"const ISOLATION_PIN = '{case.isolation_pin}';").replace(
        "const RELEASE_PIN = '';", f"const RELEASE_PIN = '{case.release_pin}';")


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
        for tool in ['curl', 'grep', 'sh', 'bash']:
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

        ready = probe()
        self.assertEqual(ready.returncode, 0, ready.stdout)
        self.assertIn('WARN deployment account can read env.php', ready.stdout)
        self.state.chmod(0o755)
        self.assertIn('FAIL state ownership', probe().stdout)
        php = tools / 'php'
        php.rename(tools / 'real-php')
        php.write_text('#!/bin/sh\nexec real-php -d disable_functions=proc_open "$@"\n')
        php.chmod(0o700)
        self.assertIn('FAIL PHP 8.2', probe().stdout)
        php.unlink()
        self.assertIn('FAIL PHP 8.2', probe().stdout)

    def setUp(self):
        import shutil
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        home = Path(tmp.name).resolve()
        self.root, self.state, self.tools = home / 'shop', home / 'private', home / 'tools'
        self.tools.mkdir()
        self.state.mkdir(mode=0o700)
        self.current = self.state / 'current'
        self.current.write_text(BASE)
        self.pending = self.state / 'pending'
        self.flag = self.root / 'var/.maintenance.flag'
        (self.state / 'identity.json').write_text(json.dumps(
            [*d.IDENTITY[:2], str(self.root), *d.IDENTITY[3:]]))
        (self.state / 'routes.json').write_text(json.dumps({
            'cms-index-index': '/', 'cms-whiteboards': '/whiteboards',
            'catalog-product-view': '/magnetfolie-190-roh.html'}))
        (self.state / 'netrc').touch(mode=0o600)
        (self.state / 'locales.json').write_text('["de_DE"]')
        (self.root / 'var').mkdir(parents=True)
        for name in [NAME, JS, 'app/etc/env.php', 'pub/index.php', 'bin/magento']:
            path = self.root / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_bytes(OLD)
        self.file = self.root / NAME
        self.payload = dict(base=BASE, head=HEAD, changes={NAME: change()})
        self.log = self.root / 'commands'
        (self.tools / 'bash').symlink_to(shutil.which('bash'))
        (self.tools / 'php').symlink_to(os.environ.get('TEST_PHP') or shutil.which('php'))
        (self.root / 'bin/magento').write_text("""<?php
if (getenv('CI_SECRET') || getenv('SSH_AUTH_SOCK')) exit(12);
file_put_contents('commands', implode(' ', $argv)."\\n", FILE_APPEND);
if ($argv[1] === 'setup:static-content:deploy' && file_exists('fail-build')) {
    unlink('fail-build');
    exit(4);
}
exit(in_array($argv[1], ['cache:clean','cache:status','setup:static-content:deploy']) ? 0 : 1);
""")
        fake = self.tools / 'curl'
        fake.write_text("""#!/bin/sh
for url do :; done
echo "$url" >> commands
if [ -e down ] && [ -f ../private/pending ]; then echo -n error500; exit 0; fi
if [ -e failure ] && [ -f ../private/pending ]; then
    read -r reply < failure
    echo -n "$reply"
    : > failed
    exit 0
fi
case "$url" in
https://pagespeed.schallenkammer.de/) echo -n cms-index-index200;;
https://pagespeed.schallenkammer.de/whiteboards) echo -n cms-whiteboards200;;
https://pagespeed.schallenkammer.de/magnetfolie-190-roh.html) echo -n catalog-product-view200;;
*) exit 1;; esac
""".replace('[ -e failure ]', '[ -e failure ] && [ ! -e failed ]'))
        fake.chmod(0o700)
        self.local_run = subprocess.run
        self.seeds = {kind: os.urandom(32).hex() for kind in ['isolation', 'release']}
        self.isolation_pin = sign_test_record(self, 'isolation', ['isolation-verified'])
        self.release_pin = sign_test_record(self, 'release', ['checks-passed', BASE, HEAD])
        (self.state / 'release.json').unlink()

    def execute(self, payload=None, *, command=None, edit=None, success=True):
        raw = command or d.worker_command()
        self.assertNotIn('python', raw.lower())
        raw = raw.replace(str(d.ROOT), str(self.root)).replace(str(d.STATE), str(self.state))
        if getattr(self, 'trusted_fixture', True):
            import shlex
            parsed = shlex.split(raw)
            parsed[-1] = test_pins(self, parsed[-1])
            raw = shlex.join(parsed)
        if edit:
            import shlex
            args = shlex.split(raw)
            self.assertIn(edit[0], args[-1])
            args[-1] = args[-1].replace(*edit)
            raw = shlex.join(args)
        result = self.local_run(['/bin/sh', '-c', raw],
            input=payload if isinstance(payload, bytes) else json.dumps(payload or self.payload).encode(),
            env={'PATH': str(self.tools), 'CI_SECRET': 'dummy', 'SSH_AUTH_SOCK': 'fake'},
            capture_output=True, timeout=15)
        self.assertEqual(result.returncode == 0, success, result.stdout + result.stderr)
        return result

    def token(self):
        return next(self.state.glob('*/manifest.json')).parent.name

    def original(self):
        self.assertEqual(self.file.read_bytes(), OLD)
        self.assertEqual(self.current.read_text(), BASE)
        self.assertEqual((self.root / 'app/etc/env.php').read_bytes(), OLD)
        self.assertFalse(self.flag.exists())
        self.assertFalse(self.pending.exists())

    def test_runner_and_worker_offline(self):
        import fcntl
        fake = self.tools / 'curl'
        locked = True

        def local_ssh(argv, input, check):
            self.assertEqual(argv[0], 'ssh')
            self.assertEqual(argv[-4:-1], ['-l', 'ssh-uj28et@a-w11wuc', 'ssh.isenstedt.project.host'])
            self.assertIn('-oStrictHostKeyChecking=yes', argv)
            result = self.execute(input, command=argv[-1], success=not locked)
            if locked:
                self.assertIn(b'deployment locked', result.stderr)
            return result
        def run(*args):
            argv = ['deploy.py', '--execute', '--user', 'ssh-uj28et@a-w11wuc', '--known-hosts', str(fake),
                    '--identity', str(fake), *args]
            with patch.object(d, 'PUSH_INSTALL_ENABLED', True), patch.object(sys, 'argv', argv), patch.object(d, 'package', return_value=self.payload), \
                    patch.object(subprocess, 'run', local_ssh):
                d.main()

        with (self.state / 'lock').open('w') as stream:
            fcntl.flock(stream, fcntl.LOCK_EX)
            with self.assertRaises(SystemExit):
                run('--base', BASE)
        self.original()
        locked = False
        run('--base', BASE)
        self.assertEqual(self.file.read_bytes(), NEW)
        run('--rollback', self.token())
        self.original()

    def test_incompatible_php_stops_before_lock(self):
        # Replaces the old remote Python version guard.
        result = self.execute(edit=('PHP_VERSION_ID >= 80200', 'PHP_VERSION_ID >= 99999'), success=False)
        self.assertIn(b'PHP 8.2 required', result.stderr)
        self.assertFalse((self.state / 'lock').exists())
        self.original()

    def test_child_environment(self):
        self.execute()
        self.assertIn('cache:clean', self.log.read_text())

    def test_bad_static_target(self):
        (self.root / 'pub/static').symlink_to(self.state)
        self.payload['changes'][JS] = change(b'new')
        self.assertIn(b'unsafe directory', self.execute(success=False).stderr)
        self.original()

    def test_baseline_mismatch(self):
        self.payload['base'] = 'c' * 40
        self.assertIn(b'baseline mismatch', self.execute(success=False).stderr)
        self.original()

    def test_release_and_manual_restore(self):
        self.file.chmod(0o644)
        self.execute()
        self.assertEqual(self.file.read_bytes(), NEW)
        self.assertEqual(self.current.read_text(), HEAD)
        self.assertEqual((self.state / self.token() / NAME).read_bytes(), OLD)
        self.assertEqual(self.log.read_text().count('https://'), 6)
        self.execute({'rollback': self.token()})
        self.assertEqual(self.file.stat().st_mode & 0o777, 0o644)
        self.original()
        self.assertIn(b'stale backup', self.execute({'rollback': self.token()}, success=False).stderr)

    def test_http_failure_and_wrong_page(self):
        for result in ['cms-index-index401', 'cms-index-index302', 'error200']:
            (self.root / 'failure').write_text(result + '\n')
            (self.root / 'failed').unlink(missing_ok=True)
            attempt = self.execute(success=False)
            self.assertIn(b'storefront', attempt.stderr)
            self.assertIn(b'AUTO-ROLLBACK OK', attempt.stdout)
            self.original()

    def test_build_failure(self):
        self.payload['changes'][JS] = change(b'new')
        (self.root / 'fail-build').touch()
        self.assertIn(b'AUTO-ROLLBACK OK', self.execute(success=False).stdout)
        self.assertEqual((self.root / JS).read_bytes(), OLD)
        self.assertEqual(self.log.read_text().count('setup:static-content:deploy -f de_DE'), 2)
        self.original()

    def test_partial_write(self):
        self.payload['changes'][JS] = change(b'new')
        line = 'atomic($dst, base64_decode($changes[$name][1], true), $mode);'
        injection = """if (str_ends_with($name, '.js') && readFileSafe(ROOT.'/%s') === '<?php echo 2;')
            throw new RuntimeException('partial write injected');
        """ % NAME
        result = self.execute(edit=(line, injection + line), success=False)
        self.assertIn(b'partial write injected', result.stderr)
        self.assertIn(b'AUTO-ROLLBACK OK', result.stdout)
        self.original()

    def test_failed_rollback_then_resume(self):
        (self.root / 'down').touch()
        self.execute(success=False)
        self.assertTrue(self.flag.exists())
        self.assertTrue(self.pending.exists())
        (self.root / 'down').unlink()
        self.execute({'rollback': self.token()})
        self.original()

    def test_corrupt_backup(self):
        self.execute()
        (self.state / self.token() / NAME).write_bytes(b'corrupt')
        self.assertIn(b'backup or target mismatch',
                      self.execute({'rollback': self.token()}, success=False).stderr)
        self.assertEqual(self.file.read_bytes(), NEW)

    def test_invalid_php(self):
        self.payload['changes'][NAME] = change(b'<?php if (')
        self.assertIn(b'command failed', self.execute(success=False).stderr)
        self.original()

    def test_paths(self):
        for path in ['../bad', '/tmp/bad', 'app/code/../bad.php', 'app/etc/env.php',
                     'app/code/Demo/Setup/Patch.php', 'app/code/A/etc/di.xml',
                     'pub/media/a.jpg', '.github/workflows/test.yml', 'vendor/test.php']:
            with self.assertRaises(RuntimeError):
                d.allowed(path)
            self.execute(dict(self.payload, changes={path: change()}), success=False)
        self.original()

    def test_symlink(self):
        self.file.unlink()
        self.file.symlink_to(self.root / 'app/etc/env.php')
        self.assertIn(b'unsafe file', self.execute(success=False).stderr)
        self.original()

    def test_wrong_identity(self):
        (self.state / 'identity.json').write_text('[]')
        self.assertIn(b'wrong project', self.execute(success=False).stderr)
        self.assertFalse(self.log.exists())

    def test_drift(self):
        self.file.write_bytes(b'local')
        self.assertIn(b'server drift', self.execute(success=False).stderr)
        self.assertEqual(self.file.read_bytes(), b'local')

    def test_existing_maintenance(self):
        self.flag.write_text('other')
        self.assertIn(b'maintenance', self.execute(success=False).stderr)
        self.assertEqual(self.flag.read_text(), 'other')

    def test_legacy_recovery_without_python(self):
        token = '1' * 32
        folder = self.state / token
        (folder / NAME).parent.mkdir(parents=True)
        (folder / NAME).write_bytes(OLD)
        (folder / 'manifest.json').write_text(json.dumps(dict(base=BASE, head=HEAD,
            files={NAME: [d.digest(OLD), d.digest(NEW), 0o640]})))
        self.file.write_bytes(NEW)
        self.pending.write_text(token)
        self.flag.write_text(token)
        self.execute({'rollback': token})
        self.original()
        self.assertEqual(self.file.stat().st_mode & 0o777, 0o640)

    def test_php_static_release_and_restore(self):
        self.payload['changes'][JS] = change(b'new')
        self.execute()
        self.assertEqual((self.root / JS).read_bytes(), b'new')
        self.execute({'rollback': self.token()})
        self.assertEqual((self.root / JS).read_bytes(), OLD)
        self.original()

    def test_unsafe_route(self):
        path = self.state / 'routes.json'
        routes = json.loads(path.read_text())
        routes['cms-index-index'] = '//invalid.example/'
        path.write_text(json.dumps(routes))
        self.assertIn(b'unsafe route', self.execute(success=False).stderr)
        self.assertNotIn('https://', self.log.read_text())
        self.original()

    def test_no_optional_signal_extension(self):
        cmd = d.worker_command().replace('exec php ', 'exec php -d disable_functions=pcntl_signal,pcntl_async_signals ')
        self.execute(command=cmd)
        self.execute({'rollback': self.token()}, command=cmd)
        self.original()

    def test_disabled_proc_open(self):
        cmd = d.worker_command().replace('exec php ', 'exec php -d disable_functions=proc_open ')
        result = self.execute(command=cmd, success=False)
        self.assertIn(b'missing PHP function proc_open', result.stderr)
        self.assertFalse((self.state / 'lock').exists())
        self.original()

    def test_php_missing_process_support(self):
        self.assertIn(b'missing PHP function', self.execute(
            edit=("'proc_open',", "'nonexistent_worker_function',"), success=False).stderr)
        self.assertFalse((self.state / 'lock').exists())

    def test_hardlinked_target(self):
        os.link(self.file, self.root / 'other')
        self.assertIn(b'unsafe file', self.execute(success=False).stderr)
        self.original()

    def test_invalid_recovery_id(self):
        self.assertIn(b'invalid backup ID', self.execute({'rollback': '../bad'}, success=False).stderr)
        self.original()

    def test_unconfigured_push_worker_blocks_installation(self):
        self.trusted_fixture = False
        self.assertIn(b'installation disabled', self.execute(success=False).stderr)
        self.original()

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

    def test_push_locked_before_git_or_ssh(self):
        argv = ['deploy.py', '--base', BASE, '--user', d.SSH_USER, '--identity', 'none',
                '--known-hosts', 'none', '--execute']
        with patch.object(sys, 'argv', argv), patch.object(subprocess, 'run') as run:
            with self.assertRaisesRegex(RuntimeError, 'push installation disabled'):
                d.main()
            run.assert_not_called()

    def test_no_execution_without_flag(self):
        with patch.object(sys, 'argv', ['deploy.py', '--base', BASE, '--user', 'ssh-uj28et@a-w11wuc',
               '--identity', 'none', '--known-hosts', 'none']), patch.object(subprocess, 'run') as run:
            with self.assertRaisesRegex(RuntimeError, 'execute'):
                d.main()
            run.assert_not_called()


if __name__ == '__main__':
    unittest.main()
