"""Trusted runner entry. Never execute scripts or dependencies from a candidate."""
import base64
import json
import os
from pathlib import Path
import re
import select
import subprocess as sp
import sys
import tempfile
import time
import xml.etree.ElementTree as ET

REPO = 'praktikant-gif/schallenkammer-pagespeed'
BRANCH = 'pagespeed-deploy'
FIXED = dict(MW_PROJECT='p-btsd26', MW_APP='a-w11wuc',
             MW_PATH='/home/p-btsd26/html/staging-2-kopie/shop-staging',
             MW_HOST='ssh.isenstedt.project.host', MW_USER='ssh-uj28et@a-w11wuc',
             SHOP_URL='https://pagespeed.schallenkammer.de/', GITHUB_REPOSITORY=REPO,
             GITHUB_REF='refs/heads/'+BRANCH)
HERE = Path(__file__).resolve().parent
LIMIT = 32 * 1024 * 1024


def require(ok):
    if not ok:
        raise ValueError('check failed')


def checked(args, env, data=None):
    return sp.run(args, input=data, env=env, stdout=sp.PIPE, stderr=sp.DEVNULL,
                  check=True, timeout=300).stdout


def check_diff(git, base, head, env, report):
    git('merge-base', '--is-ancestor', base, head)
    raw = git('diff-tree', '--no-commit-id', '-r', '-z', '--raw', '--no-abbrev',
              '--no-renames', '--no-ext-diff', base, head, '--').split(b'\0')
    require(raw.pop() == b'' and len(raw) % 2 == 0)
    total = 0
    report['files'] = []
    for meta, name in zip(raw[::2], raw[1::2]):
        path = name.decode()
        if path.startswith(('.github/', 'scripts/mittwald/')):
            continue
        require(re.fullmatch(r'app/(code|design/frontend)/[A-Za-z0-9_./@-]+', path))
        require(all(x and x[0] != '.' and x not in ('Setup','etc') for x in path.split('/')))
        require(Path(path).name != 'registration.php')
        suffix = Path(path).suffix
        require(suffix in '.php .phtml .less .css .js .html .svg .woff2 .woff .png .webp .jpg'.split()
                or (suffix == '.xml' and '/layout/' in path))
        before, after, _, blob, status = meta.decode().split()
        require((status == 'A' and before == ':000000' and after == '100644') or
                (status == 'M' and before == ':'+after and after in ('100644','100755')))
        total += int(git('cat-file','-s',blob))
        require(total <= LIMIT)
        content = git('cat-file','blob',blob)
        if suffix in ('.php','.phtml'):
            checked(['php','-n','-l'], env, content)
        elif suffix == '.js':
            checked(['node','--check'], env, content)
        elif suffix in ('.xml','.svg'):
            require(b'<!ENTITY' not in content.upper())
            ET.fromstring(content)
        report['files'].append(dict(path=path, change=status))
    return bool(report['files'])


def proof(base, head, env):
    issued = int(time.time())
    expires = issued + 900
    msg = '\n'.join(['mittwald-v1','release',FIXED['MW_PROJECT'],FIXED['MW_APP'],
                    FIXED['MW_PATH'],REPO,BRANCH,'checks-passed',base,head,str(issued),str(expires)])
    code = """[$seed,$message]=json_decode(stream_get_contents(STDIN),true);
    $keys=sodium_crypto_sign_seed_keypair(base64_decode($seed,true));
    echo base64_encode(sodium_crypto_sign_detached($message,sodium_crypto_sign_secretkey($keys)));"""
    sig = checked(['php','-r',code],env,json.dumps([os.environ['SIGN_SEED'],msg]).encode())
    require(len(base64.b64decode(sig,validate=True)) == 64)
    return json.dumps(dict(issued=issued,expires=expires,signature=sig.decode())).encode()+b'\n'


def session(proc, git, head, env, report, measure):
    def line(timeout):
        require(select.select([proc.stdout], [], [], timeout)[0])
        value = proc.stdout.readline(512)
        require(value.endswith(b'\n'))
        return value.decode().strip()

    report['phase'] = 'server-preflight'
    ready = line(400).split()
    require(len(ready) == 3 and ready[0] == 'READY' and ready[2] == head
            and re.fullmatch('[a-f0-9]{40}',ready[1]))
    base = report['base'] = ready[1]
    if base == head:
        report['status'] = 'unchanged'
        return
    report['phase'] = 'source-check'
    if not check_diff(git,base,head,env,report):
        report['status'] = 'no-shop-diff'
        return
    report['phase'] = 'installation'
    proc.stdin.write(proof(base, head, env))
    proc.stdin.flush()
    require(line(400) == 'FETCH OK '+head)
    require(re.fullmatch('BACKUP [0-9a-f]{32}',line(500)))
    report['rollback'] = 'unconfirmed'
    reply = line(1100)
    if reply.startswith('AUTO-ROLLBACK OK '):
        report['rollback'] = 'confirmed'
        raise ValueError('server failure')
    require(reply == 'VERIFY '+head)
    report['phase'] = 'lighthouse'
    try:
        report['measurements'] = measure()
        require(len(report['measurements']) == 6)
    except Exception:
        proc.stdin.write(b'FAIL\n')
        proc.stdin.flush()
        if line(1100).startswith('AUTO-ROLLBACK OK '):
            report['rollback'] = 'confirmed'
        raise
    report['phase'] = 'commit'
    proc.stdin.write(('PASS '+head+'\n').encode())
    proc.stdin.flush()
    require(line(60) == 'DEPLOY OK '+head and proc.wait(timeout=30) == 0)
    report.update(status='passed', rollback='not-required', phase='complete')


def release(tmp, report):
    head = report['sha']
    require(re.fullmatch('[a-f0-9]{40}',head))
    require(all(os.environ[k] == v for k,v in FIXED.items()))
    for key in ['GH_READ','SSH_KEY','SSH_HOSTS','SIGN_SEED','SHOP_AUTH']:
        require(os.environ.get(key))
    env = dict(PATH=os.environ['PATH'], HOME=str(tmp), GIT_CONFIG_NOSYSTEM='1', GIT_TERMINAL_PROMPT='0')
    checkout = str(tmp/'git')
    checked(['git','init','--bare','--template=',checkout],env)
    def git(*args):
        return checked(['git','--git-dir='+checkout,*args],env)
    auth = base64.b64encode(('x-access-token:'+os.environ['GH_READ']).encode()).decode()
    checked(['git','--git-dir='+checkout,'-c','http.followRedirects=false',
             'fetch','--no-tags','--no-recurse-submodules','https://github.com/'+REPO+'.git',
             'refs/heads/'+BRANCH],dict(env,GIT_CONFIG_COUNT='1',
             GIT_CONFIG_KEY_0='http.https://github.com/.extraheader',
             GIT_CONFIG_VALUE_0='AUTHORIZATION: basic '+auth))
    require(git('rev-parse','FETCH_HEAD').decode().strip() == head)
    for name in ['SSH_KEY','SSH_HOSTS']:
        (tmp/name).write_text(os.environ[name].strip()+'\n')
        (tmp/name).chmod(0o600)
    enabled = os.environ.get('RELEASE_MODE') == 'active'
    ssh = ['ssh','-T','-F','/dev/null','-p','22','-oBatchMode=yes','-oIdentityAgent=none',
           '-oIdentitiesOnly=yes','-oForwardAgent=no','-oClearAllForwardings=yes',
           '-oStrictHostKeyChecking=yes','-oGlobalKnownHostsFile=/dev/null','-oUpdateHostKeys=no',
           '-oConnectTimeout=20','-oServerAliveInterval=30','-oServerAliveCountMax=3',
           '-oUserKnownHostsFile='+str(tmp/'SSH_HOSTS'),'-i',str(tmp/'SSH_KEY'),
           '-l',FIXED['MW_USER'],FIXED['MW_HOST'],'pagespeed-event-v1' if enabled else 'pagespeed-check-v1']
    def measure():
        # No signing material, GitHub token or SSH configuration in the browser environment.
        data = sp.run(['/usr/bin/sudo','-n','-H','-u','pagespeed-audit','/opt/pagespeed/node',str(HERE/'measure.mjs')],env={'PATH':env['PATH']},
                      cwd='/opt/pagespeed',input=os.environ['SHOP_AUTH'].encode(), capture_output=True,
                      check=True,timeout=1320)
        return json.loads(data.stdout)
    if not enabled:
        report['phase'] = 'hosted-check'
        check, base, remote, pin = checked(ssh,env).decode().split()
        require(check == 'CHECKED' and remote == head and re.fullmatch('[a-f0-9]{40}', base))
        public = checked(['php','-r',
            'echo bin2hex(sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair(base64_decode(stream_get_contents(STDIN),true))));'],
            env,os.environ['SIGN_SEED'].encode())
        require(public.decode() == pin)
        check_diff(git,base,head,env,report)
        report.update(status='checked',base=base)
        return
    proc = sp.Popen(ssh,env=env,stdin=sp.PIPE,stdout=sp.PIPE,stderr=sp.DEVNULL,bufsize=0)
    try:
        session(proc,git,head,env,report,measure)
    finally:
        proc.stdin.close()
        if proc.poll() is None:
            try:
                proc.wait(timeout=30)
            except sp.TimeoutExpired:
                proc.kill()
                proc.wait()
        proc.stdout.close()


if __name__ == '__main__':
    report = dict(sha=os.environ['GITHUB_SHA'],run=os.environ['GITHUB_RUN_ID'],
                  attempt=os.environ['GITHUB_RUN_ATTEMPT'],phase='runner-preflight',status='failed')
    try:
        with tempfile.TemporaryDirectory() as directory:
            release(Path(directory),report)
    finally:
        Path(sys.argv[1]).write_text(json.dumps(report,indent=2))
