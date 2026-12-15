#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
source scripts/cloud-cli/versions.env
for f in scripts/cloud-cli/*.sh; do bash -n "$f"; done
if env -u MITTWALD_API_TOKEN bash scripts/cloud-cli/preflight.sh; then
  exit 1
else
  test "$?" = 2
fi
git show "$HOSTED_DOCS:docs/pagespeed-hosted/pagespeed-staging.yml" |
  sed -e '/^  next-candidate:/,$d' -e 's/RELEASE_MODE:.*/RELEASE_MODE: check/' \
    -e 's/Check staging or release and measure/Verify staging without installing/' \
    -e 's/PageSpeed hosted staging/PageSpeed staging check/' |
  cmp - scripts/cloud-cli/pagespeed-check.yml
grep -Fxq "  KIT: $HOSTED_KIT" scripts/cloud-cli/pagespeed-check.yml
if scripts/cloud-cli/verify.sh preview 'HEAD;exit' >/dev/null; then exit 1; fi
echo 'CLI checks OK'
bash scripts/cloud-cli/verify.sh tests
