#!/usr/bin/python3 -I
"""Fail closed if mw 1.31.2 changes its rsync arguments or destination."""
import os
from pathlib import Path
import subprocess
import sys


def checked_args(d, args):
    flags = ['--archive','--recursive','--verbose','--progress','--exclude=typo3temp','--dry-run']
    dest = 'ssh-uj28et@a-w11wuc@ssh.isenstedt.project.host:/home/p-btsd26/html/staging-2-kopie/shop-staging/'
    source = d/'verified'
    if (len(args) != 10 or args[:7] != flags+['--rsh']
            or args[-2:] != [str(source)+'/',dest]):
        raise ValueError
    f = source/'pagespeed-cli-check.txt'
    if (source.is_symlink() or list(source.iterdir()) != [f] or f.is_symlink()
            or not f.is_file() or f.stat().st_nlink != 1
            or f.read_bytes() != b'PageSpeed CLI connectivity check\n'):
        raise ValueError
    ssh = ('/usr/bin/ssh -F /dev/null -p 22 -oBatchMode=yes -oIdentitiesOnly=yes '
           '-oForwardAgent=no -oClearAllForwardings=yes -oStrictHostKeyChecking=yes '
           '-oUpdateHostKeys=no -oGlobalKnownHostsFile=/dev/null -oConnectTimeout=15 '
           f'-oUserKnownHostsFile={d}/hosts -i {d}/codex_pagespeed')
    return flags + ['--rsh',ssh,str(source)+'/',dest]


if __name__ == '__main__':
    d = Path(__file__).resolve().parents[1]
    result = subprocess.run(['/usr/bin/rsync', *checked_args(d,sys.argv[1:])],
                            env={'PATH':'/usr/bin:/bin','SSH_AUTH_SOCK':str(d/'socket')},
                            stdin=subprocess.DEVNULL, capture_output=True, timeout=90, check=True)
    (d/'preview-ok').touch(exist_ok=False)
