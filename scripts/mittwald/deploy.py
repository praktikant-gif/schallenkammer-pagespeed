#!/usr/bin/env python3
"""Runner for the PHP worker handling code-only releases. Python 3.10+."""
import argparse
import base64
import hashlib
import json
from pathlib import Path
import re
import shlex
import subprocess as sp
import sys

REPO = 'praktikant-gif/schallenkammer-pagespeed'
BRANCH = 'pagespeed-deploy'
PUSH_INSTALL_ENABLED = False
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


def worker_command():
    source = Path(__file__).with_name('worker.php').read_text()
    check(source.startswith('<?php'), 'invalid PHP worker')
    # Bash supplies the effective UID even on PHP builds without ext-posix.
    wrapper = 'exec php -d register_argc_argv=1 -d memory_limit=512M -d display_errors=0 -r "$1" -- "$EUID"'
    return shlex.join(['bash', '-c', wrapper, 'mittwald-worker', source[5:]])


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
        check(args.base is None or PUSH_INSTALL_ENABLED, 'push installation disabled')
        if args.rollback is not None:
            check(re.fullmatch('[0-9a-f]{32}', args.rollback), 'invalid backup ID')
        request = package(args.base) if args.base is not None else {'rollback': args.rollback}
        command = worker_command()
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


if __name__ == '__main__':
    main()
