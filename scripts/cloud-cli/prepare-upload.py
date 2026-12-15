"""Mittwald CLI 1.31.2. Validate metadata and prepare a template or run a guarded preview."""
import base64
import hashlib
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import sys

IDENTITY_SHA256 = 'SHA256:kvXllw6S58tk6rEqcC8It9zkEsR8NQJyTUt0/idjJww'
HOST = 'ssh.isenstedt.project.host'
USER = 'ssh-uj28et@a-w11wuc'
BASE = '/home/p-btsd26/html/staging-2-kopie'
TARGET = BASE + '/shop-staging'


def plan(project, app, info):
    p = project.get('project', project)
    a = app.get('appInstallation', app)
    if (p['shortId'] != 'p-btsd26' or a['shortId'] != 'a-w11wuc'
            or not p['id'] or a['projectId'] != p['id']):
        raise ValueError
    lines = info.strip().splitlines()
    for path in (BASE, TARGET):
        fields = [('hostname', HOST), ('username', USER), ('directory', path)]
        if len(lines) == 3 and all(line in (f"{k}: '{v}'", f'{k}: {v}')
                                  for line, (k,v) in zip(lines, fields)):
            return ('mw app upload a-w11wuc --source "${VERIFIED_SOURCE_DIRECTORY:?}/" '
                    '--ssh-identity-file "${MITTWALD_SSH_IDENTITY_FILE:?}" --dry-run'
                    + (' --remote-sub-directory shop-staging' if path == BASE else ''))
    raise ValueError


def key_ready():
    raw = os.environ.get('MITTWALD_SSH_IDENTITY_FILE', '')
    # mw 1.31.2 interpolates the identity path into rsync's SSH command.
    if not re.fullmatch(r'/(?:tmp|run|dev/shm)/[A-Za-z0-9_./-]+', raw):
        return False
    key = Path(raw)
    try:
        if str(key.resolve(strict=True)) != raw or key.is_relative_to(Path(__file__).resolve().parents[2]):
            return False
        parent = key.parent.stat()
        if parent.st_uid != os.getuid() or stat.S_IMODE(parent.st_mode) != 0o700:
            return False
        s = key.lstat()
    except (OSError, RuntimeError):
        return False
    return (stat.S_ISREG(s.st_mode) and s.st_uid == os.getuid() and s.st_nlink == 1
            and stat.S_IMODE(s.st_mode) in (0o400, 0o600) and s.st_size > 0)


def verified_identity():
    """Derive only the public key in memory, without agent, prompts or CLI secrets."""
    if not key_ready():
        return False
    try:
        result = subprocess.run(
            ['/usr/bin/ssh-keygen', '-y', '-P', '', '-f', os.environ['MITTWALD_SSH_IDENTITY_FILE']],
            env={'SSH_ASKPASS_REQUIRE': 'never'}, stdin=subprocess.DEVNULL,
            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, timeout=10, check=True)
        blob = base64.b64decode(result.stdout.split()[1], validate=True)
        digest = base64.b64encode(hashlib.sha256(blob).digest()).decode('ascii').rstrip('=')
        return 'SHA256:' + digest == IDENTITY_SHA256
    except (OSError, subprocess.SubprocessError, IndexError, ValueError):
        return False


def mw(*args):
    return subprocess.run(['mw', *args], stdin=subprocess.DEVNULL, stdout=subprocess.PIPE,
                          stderr=subprocess.DEVNULL, text=True, timeout=45, check=True).stdout


if __name__ == '__main__':
    if not os.environ.get('MITTWALD_API_TOKEN'):
        sys.exit('MITTWALD_API_TOKEN fehlt')
    try:
        project = json.loads(mw('project','get','p-btsd26','-o','json'))
        app = json.loads(mw('app','get','a-w11wuc','-o','json'))
        template = plan(project, app, mw('app','ssh','a-w11wuc','--info'))
        print('API-Ziel bestätigt. Kein SSH-Login.')
        if sys.argv[1:] == ['--agent-preview']:
            root = Path.cwd()
            if (not key_ready() or os.environ['MITTWALD_SSH_USER'] != 'ssh-uj28et'
                    or os.environ['MITTWALD_SSH_IDENTITY_FILE'] != str(root/'codex_pagespeed')
                    or os.environ['SSH_AUTH_SOCK'] != str(root/'socket')):
                sys.exit('Agent-Kontext fehlt')
            args = ['app','upload','a-w11wuc','--source',str(root/'verified')+'/',
                    '--ssh-identity-file',str(root/'codex_pagespeed'),'--dry-run']
            if '--remote-sub-directory' in template:
                args.extend(['--remote-sub-directory','shop-staging'])
            mw(*args)
        if sys.argv[1:] == ['--prepare']:
            if not verified_identity():
                sys.exit('SSH-Datei, nichtinteraktive Lesbarkeit oder Fingerabdruck nicht bestätigt.')
            print('Nur Vorlage. Keine Verbindung über SSH hergestellt.')
            print(template)
    except Exception:
        sys.exit('API-Antwort oder Ziel nicht bestätigt. Keine Upload-Vorlage.')
