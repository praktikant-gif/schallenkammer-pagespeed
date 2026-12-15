#!/usr/bin/env bash
# No remote writes. Use the same policy and tests as the pinned hosted service.
set -euo pipefail
cd "$(dirname "$0")/../.."
source scripts/cloud-cli/env.sh
source scripts/cloud-cli/versions.env
if ! command -v php >/dev/null; then export PATH="/workspace/.magento:$PATH"; fi
php -r 'exit(PHP_MAJOR_VERSION!==8 || PHP_MINOR_VERSION!==2);'
d=$(mktemp -d)
trap 'rm -rf -- "$d"' EXIT
git archive "$HOSTED_KIT:docs/pagespeed-hosted" | tar -xf - -C "$d"
case "${1:-}" in
  tests)
    node --input-type=module <<'JS'
import Provider from '/workspace/work/cloud-cli/lib/node_modules/@mittwald/cli/dist/lib/context/DotfileContextProvider.js'
import assert from 'node:assert/strict'
const context=await new Provider().getOverrides()
assert.equal(context['project-id'].value,'p-btsd26')
assert.deepEqual(Object.keys(context),['project-id'])
JS
    cp "$d"/runner/{release.py,test_session.py,followup.py,test_hosted.py} "$d/server/"
    cd "$d/server"
    env -i PATH="$PATH" HOME="$d" python3 -B -m unittest discover -q
    ;;
  preview)
    [[ $# == 2 && $2 =~ ^[0-9a-f]{40}$ ]]
    head=$(git rev-parse --verify refs/remotes/origin/pagespeed-deploy)
    env -i PATH="$PATH" HOME="$d" python3 -IB - "$d/runner" "$2" "$head" <<'PY'
import os,sys,json
sys.path.insert(0,sys.argv[1])
import release
def git(*args):
    return release.checked(['git',*args],os.environ)
r=dict(base=sys.argv[2],head=sys.argv[3],mode='local-preview',transferred=0)
release.check_diff(git,r['base'],r['head'],os.environ,r)
print(json.dumps(r,indent=2))
PY
    ;;
  *) echo 'verify.sh tests | preview BASE_SHA' >&2; exit 2 ;;
esac
