"""Read-only comparison. Never log response bodies or supplied values."""
import json
import os
import subprocess
import sys

BASE = 'repos/praktikant-gif/schallenkammer-pagespeed/environments/pagespeed-staging/'
EXPECTED = dict(MITTWALD_PROJECT_ID='p-btsd26', MITTWALD_APP_ID='a-w11wuc',
                MITTWALD_SSH_HOST='ssh.isenstedt.project.host',
                MITTWALD_SSH_USER='ssh-uj28et@a-w11wuc',
                MAGENTO_PATH='/home/p-btsd26/html/staging-2-kopie/shop-staging',
                PAGESPEED_URL='https://pagespeed.schallenkammer.de/',
                PAGESPEED_MODE='check', PAGESPEED_CODEX_ENABLED='false')
SECRETS = ('MITTWALD_SSH_PRIVATE_KEY', 'MITTWALD_KNOWN_HOSTS',
           'PAGESPEED_RELEASE_SEED', 'PAGESPEED_HTTP_AUTH')


def compare(kind, rows):
    fields = EXPECTED if kind == 'variables' else SECRETS
    actual = {item['name']: item.get('value') for item in rows}
    return [k for k in fields if k not in actual or
            (kind == 'variables' and actual[k] != EXPECTED[k])]


def main():
    failed = False
    for kind in ('variables', 'secrets'):
        result = subprocess.run(['gh', 'api', '--hostname', 'github.com',
                                 '--paginate', BASE+kind+'?per_page=100',
                                 '--jq', '.'+kind+'[] | @json'],
                                env={k:v for k,v in os.environ.items()
                                     if k in ('GH_TOKEN','GITHUB_TOKEN','PATH','HOME','GH_CONFIG_DIR',
                                              'HTTPS_PROXY','HTTP_PROXY','NO_PROXY','SSL_CERT_FILE')},
                                capture_output=True, timeout=40)
        if result.returncode:
            print(kind, 'HTTP 403' if b'403' in result.stderr else 'not verified')
            failed = True
            continue
        bad = compare(kind, [json.loads(row) for row in result.stdout.splitlines()])
        print(kind, 'missing or mismatch '+','.join(bad) if bad else 'OK')
        failed |= bool(bad)
    return int(failed)


if __name__ == '__main__':
    sys.exit(main())
