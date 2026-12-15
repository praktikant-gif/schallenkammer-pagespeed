#!/usr/bin/env bash
# Run from the operator-pinned archive in a Codex setup or maintenance step.
set -euo pipefail
umask 077
cd "$(dirname "$0")"
unset MITTWALD_API_TOKEN MITTWALD_SSH_IDENTITY_FILE GH_TOKEN GITHUB_TOKEN
source env.sh
source versions.env
bash install.sh
[[ $(mw --version) == "@mittwald/cli/$MW_VERSION "* ]]
# Local smoke tests, including the Node 24 code paths. Never contact an app.
for spec in 'ssh --info --test' 'upload --source --dry-run' 'download --target --dry-run' 'exec --installation-id --workdir'; do
  read -ra flags <<< "$spec"
  help=$(mw app "${flags[0]}" --help </dev/null)
  for flag in "${flags[@]:1}" --ssh-identity-file --ssh-user; do
    grep -Fq -- "$flag" <<< "$help"
  done
  echo "OK mw app ${flags[0]} --help"
done
node test-upload.mjs
install -m 600 env.sh /workspace/work/cloud-cli/session.env
