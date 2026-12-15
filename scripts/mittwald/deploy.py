#!/usr/bin/env python3
"""Runner and remote worker for code-only releases. Python 3.10+."""
import argparse
import base64
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import shlex
import signal
import subprocess as sp
import sys
import tempfile
import uuid

REPO = 'praktikant-gif/schallenkammer-pagespeed'
BRANCH = 'pagespeed-deploy'
SSH_USER = 'ssh-uj28et@a-w11wuc'
HOST = 'ssh.isenstedt.project.host'
HOME = Path('/home/p-btsd26')
ROOT = HOME / 'html/staging-2-kopie/shop-staging'
STATE = HOME / '.pagespeed-a-w11wuc'
IDENTITY = ['p-btsd26', 'a-w11wuc', str(ROOT), REPO, BRANCH]
LIMIT = 32 * 1024 * 1024


def check(ok, reason):
    if not ok:
        raise RuntimeError(reason)


def digest(data):
    return hashlib.sha256(data).hexdigest()


def sha(value):
    check(re.fullmatch('[0-9a-f]{40}', value), 'invalid commit')
    return value


def allowed(name):
    check(re.fullmatch(r'[A-Za-z0-9_./@-]+', name) and
          all(not x.startswith('.') and x for x in name.split('/')), 'unsafe path')
    check(name.startswith(('app/code/', 'app/design/frontend/')) and
          '/Setup/' not in name and '/etc/' not in name and
          (name.endswith(('.phtml', '.php', '.less', '.css', '.js', '.html', '.svg',
                          '.woff2', '.woff', '.png', '.webp', '.jpg')) or
           ('/layout/' in name and name.endswith('.xml'))) and
          Path(name).name != 'registration.php', 'unsupported change: ' + name)


def git(*args):
    return sp.check_output(['git', *args])


def package(base):
    sha(base)
    url = git('remote', 'get-url', 'origin').decode().strip()
    check(url in [prefix + REPO + suffix for prefix in
                  ('https://github.com/', 'git@github.com:', 'ssh://git@github.com/')
                  for suffix in ('', '.git')], 'wrong repository')
    head = sha(git('rev-parse', 'HEAD').decode().strip())
    check(git('ls-remote', '--exit-code', 'origin', 'refs/heads/' + BRANCH)
          .split()[0].decode() == head, 'HEAD is not remote deployment tip')
    check(git('rev-parse', '--show-prefix').strip() == b'', 'run from repository root')
    git('merge-base', '--is-ancestor', base, head)
    changes = {}
    total = 0
    for raw in git('diff', '--no-renames', '--name-only', '-z', base, head, '--').split(b'\0'):
        if not raw:
            continue
        name = raw.decode()
        if name.startswith(('scripts/mittwald/', '.github/')):
            continue
        allowed(name)
        blobs = []
        for commit in (base, head):
            entry = git('ls-tree', commit, '--', name)
            check(entry.startswith((b'100644 blob ', b'100755 blob ')),
                  'only existing regular files supported: ' + name)
            blobs.append(git('show', commit + ':' + name))
        total += len(blobs[1])
        check(total <= LIMIT, 'release too large')
        changes[name] = [digest(blobs[0]), base64.b64encode(blobs[1]).decode()]
    check(changes, 'no deployable changes')
    return dict(base=base, head=head, changes=changes)


def regular(path):
    check(path.resolve(strict=True) == path and path.is_file() and
          path.stat().st_nlink == 1, 'unsafe file: ' + str(path))


def atomic(path, data, mode=0o600):
    fd, tmp = tempfile.mkstemp(dir=path.parent)
    try:
        with os.fdopen(fd, 'wb') as stream:
            stream.write(data)
            stream.flush()
            os.fchmod(fd, mode)
            os.fsync(fd)
        os.replace(tmp, path)
    finally:
        Path(tmp).unlink(missing_ok=True)


class Site:
    def __init__(self, root, state):
        self.root, self.state = root, state
        self.flag = root / 'var/.maintenance.flag'
        self.pending = state / 'pending'
        self.current = state / 'current'

    def validate(self):
        for path in (self.root, self.state, self.root / 'var', self.root / 'pub'):
            check(path.is_dir() and path.resolve(strict=True) == path, 'unsafe directory')
        check(self.state.stat().st_uid == os.geteuid() and
              not self.state.stat().st_mode & 0o077, 'private state directory required')
        for path in (self.state / 'identity.json', self.current, self.root / 'bin/magento',
                     self.root / 'app/etc/env.php', self.root / 'pub/index.php'):
            regular(path)
        check(json.loads((self.state / 'identity.json').read_text()) == IDENTITY,
              'wrong project, app or path')
        return sha(self.current.read_text().strip())

    def command(self, *args):
        # Never forward arbitrary session variables to Magento or curl.
        runtime = {k: os.environ[k] for k in ('PATH', 'HOME', 'LANG', 'LC_ALL') if k in os.environ}
        result = sp.run(args, cwd=self.root, env=runtime, stdin=sp.DEVNULL, stdout=sp.PIPE,
                        stderr=sp.DEVNULL, timeout=900)
        check(result.returncode == 0, 'command failed: ' + ' '.join(args[:3]))
        return result.stdout

    def smoke(self):
        self.command('php', 'bin/magento', 'cache:status')
        auth = self.state / 'netrc'
        regular(auth)
        check(not auth.stat().st_mode & 0o077, 'netrc permissions')
        routes = self.state / 'routes.json'
        regular(routes)
        pages = json.loads(routes.read_text())
        check(set(pages) == {'cms-index-index', 'catalog-category-view', 'catalog-product-view'},
              'three storefront routes required')
        for marker, route in pages.items():
            check(re.fullmatch(r'/[A-Za-z0-9_./-]*', route) and '//' not in route
                  and '..' not in route, 'unsafe route')
            data = self.command('curl', '-q', '--silent', '--fail', '--noproxy', '*',
                                '--proto', '=https', '--max-time', '30', '--netrc-file',
                                str(auth), '-w', '%{http_code}',
                                'https://pagespeed.schallenkammer.de' + route)
            check(data[-3:] == b'200' and marker.encode() in data[:-3],
                  'storefront check failed: ' + marker)

    def static_config(self):
        for path in (self.root / 'pub/static', self.root / 'var/view_preprocessed'):
            if os.path.lexists(path):
                check(path.is_dir() and path.resolve(strict=True) == path, 'unsafe static path')
        locales = self.state / 'locales.json'
        regular(locales)
        langs = json.loads(locales.read_text())
        check(isinstance(langs, list) and langs and
              all(re.fullmatch('[a-z]{2}_[A-Z]{2}', lang) for lang in langs),
              'invalid locales')
        return langs

    def rebuild(self, files):
        if any(not n.endswith(('.php', '.phtml', '.xml')) for n in files):
            langs = self.static_config()
            self.command('php', 'bin/magento', 'setup:static-content:deploy', '-f', *langs)
        self.command('php', 'bin/magento', 'cache:clean')

    def maintain(self, token):
        if os.path.lexists(self.flag):
            regular(self.flag)
            check(self.flag.read_text() == token, 'foreign maintenance flag')
        else:
            with self.flag.open('x') as out:
                out.write(token)

    def release(self, token):
        regular(self.flag)
        check(self.flag.read_text() == token, 'maintenance ownership lost')
        self.flag.unlink()

    def restore(self, token, automatic=False):
        check(re.fullmatch('[0-9a-f]{32}', token), 'invalid backup ID')
        folder = self.state / token
        meta = folder / 'manifest.json'
        regular(meta)
        manifest = json.loads(meta.read_text())
        base, head = sha(manifest['base']), sha(manifest['head'])
        active = self.validate()
        recovering = self.pending.exists()
        if recovering:
            regular(self.pending)
            check(self.pending.read_text() == token and active in (base, head), 'wrong recovery')
        else:
            check(active == head and not os.path.lexists(self.flag), 'stale backup or maintenance')
        files = manifest['files']
        for name, (old, new, mode) in files.items():
            allowed(name)
            src, dst = folder / name, self.root / name
            regular(src)
            regular(dst)
            check(digest(src.read_bytes()) == old and
                  digest(dst.read_bytes()) in ([old, new] if recovering else [new])
                  and 0 <= mode <= 0o777, 'backup or target mismatch')
        if not recovering:
            atomic(self.pending, token.encode())
        self.maintain(token)
        for name, (old, _, mode) in files.items():
            dst = self.root / name
            atomic(dst, (folder / name).read_bytes(), mode)
            check(digest(dst.read_bytes()) == old, 'restore verification failed')
        self.rebuild(files)
        self.release(token)
        try:
            self.smoke()
        except BaseException:
            self.maintain(token)
            raise
        atomic(self.current, base.encode())
        self.pending.unlink()
        print('AUTO-ROLLBACK OK' if automatic else 'ROLLBACK OK', token, flush=True)

    def apply(self, payload):
        base, head = sha(payload['base']), sha(payload['head'])
        check(base != head and base == self.validate(), 'baseline mismatch')
        check(not os.path.lexists(self.pending) and not os.path.lexists(self.flag),
              'pending recovery or maintenance')
        changes = payload['changes']
        check(changes, 'empty release')
        self.command('php', '-r', 'exit(PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 80300 ? 0 : 1);')
        if any(not n.endswith(('.php', '.phtml', '.xml')) for n in changes):
            self.static_config()
        self.smoke()
        token = uuid.uuid4().hex
        folder = self.state / token
        folder.mkdir(mode=0o700)
        files, content = {}, {}
        for name, (expected, encoded) in changes.items():
            allowed(name)
            dst = self.root / name
            regular(dst)
            old = dst.read_bytes()
            check(digest(old) == expected, 'server drift: ' + name)
            data = base64.b64decode(encoded, validate=True)
            backup = folder / name
            backup.parent.mkdir(parents=True, exist_ok=True)
            atomic(backup, old)
            check(digest(backup.read_bytes()) == expected, 'backup verification failed')
            if name.endswith(('.php', '.phtml')):
                with tempfile.NamedTemporaryFile(dir=folder) as source:
                    source.write(data)
                    source.flush()
                    self.command('php', '-l', source.name)
            files[name] = [expected, digest(data), dst.stat().st_mode & 0o777]
            content[name] = data
        atomic(folder / 'manifest.json', json.dumps(dict(base=base, head=head, files=files)).encode())
        print('BACKUP', token, flush=True)
        atomic(self.pending, token.encode())
        try:
            self.maintain(token)
            for name, data in content.items():
                dst = self.root / name
                regular(dst)
                check(digest(dst.read_bytes()) == files[name][0], 'late drift')
                atomic(dst, data, files[name][2])
                check(digest(dst.read_bytes()) == files[name][1], 'write verification failed')
            self.rebuild(files)
            self.release(token)
            self.smoke()
            atomic(self.current, head.encode())
            self.pending.unlink()
        except BaseException:
            self.restore(token, automatic=True)
            raise
        print('DEPLOY OK', head)


def interrupted(signum, frame):
    raise InterruptedError('signal ' + str(signum))


def worker():
    check(sys.version_info >= (3, 10), 'remote Python 3.10+ required')
    for sig in (signal.SIGHUP, signal.SIGTERM):
        signal.signal(sig, interrupted)
    site = Site(ROOT, STATE)
    site.validate()
    fd = os.open(STATE / 'lock', os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
    fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
    request = json.loads(sys.stdin.buffer.read(2 * LIMIT))
    if 'rollback' in request:
        site.restore(request['rollback'])
    else:
        site.apply(request)


def main():
    parser = argparse.ArgumentParser()
    group = parser.add_mutually_exclusive_group(required=True)
    group.add_argument('--preflight', action='store_true', help='read-only SSH compatibility checks')
    group.add_argument('--base')
    group.add_argument('--rollback')
    parser.add_argument('--user', required=True)
    parser.add_argument('--known-hosts', type=Path, required=True)
    parser.add_argument('--identity', type=Path, required=True)
    parser.add_argument('--execute', action='store_true')
    args = parser.parse_args()
    check(args.user == SSH_USER, 'invalid SSH user')
    if args.preflight:
        check(not args.execute, '--preflight cannot be combined with --execute')
        command = 'sh -s'
        payload = Path(__file__).with_name('preflight.sh').read_bytes()
    else:
        check(args.execute, 'explicit --execute required')
        if args.rollback is not None:
            check(re.fullmatch('[0-9a-f]{32}', args.rollback), 'invalid backup ID')
        request = package(args.base) if args.base is not None else {'rollback': args.rollback}
        source = Path(__file__).read_text().rsplit('# RUNNER ENTRY', 1)[0]
        command = 'python3 -IB -c ' + shlex.quote(source + '\nworker()')
        payload = json.dumps(request).encode()
    result = sp.run(['ssh', '-F', '/dev/null', '-T', '-p', '22', '-oBatchMode=yes',
            '-oStrictHostKeyChecking=yes', '-oGlobalKnownHostsFile=/dev/null',
            '-oIdentitiesOnly=yes', '-oIdentityAgent=none', '-oForwardAgent=no',
            '-oClearAllForwardings=yes', '-oUpdateHostKeys=no', '-oConnectTimeout=15',
            '-oUserKnownHostsFile=' + str(args.known_hosts.resolve(strict=True)),
            '-i', str(args.identity.resolve(strict=True)), '-l', SSH_USER, HOST, command],
           input=payload, check=False)
    if result.returncode:
        raise SystemExit(result.returncode)


# RUNNER ENTRY
if __name__ == '__main__':
    main()
