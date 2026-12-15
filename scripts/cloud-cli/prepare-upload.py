"""Mittwald CLI 1.31.2. Validate metadata and print a template only."""
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import sys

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
        if sys.argv[1:] == ['--prepare']:
            if not key_ready():
                sys.exit('Geschützte SSH-Datei fehlt oder Dateirechte ungeeignet.')
            print('Nur Vorlage. Keine Verbindung über SSH hergestellt.')
            print(template)
    except Exception:
        sys.exit('API-Antwort oder Ziel nicht bestätigt. Keine Upload-Vorlage.')
