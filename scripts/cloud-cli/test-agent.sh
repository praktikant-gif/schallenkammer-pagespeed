#!/usr/bin/env bash
# Only temporary synthetic keys. Never provision or register them.
set +x
set -euo pipefail
umask 077
cd "$(dirname "$0")"
d=$(mktemp -d /tmp/mw-test.XXXXXXXX)
trap 'rm -rf -- "$d"' EXIT
export GITHUB_REPOSITORY=praktikant-gif/schallenkammer-pagespeed GITHUB_REF=refs/heads/pagespeed-deploy
export RUNNER_ENVIRONMENT=github-hosted GITHUB_EVENT_NAME=push
export MITTWALD_SSH_PASSPHRASE=$(openssl rand -hex 18)
printf '%s\n' '#!/bin/sh' 'printf "%s\n" "$MITTWALD_SSH_PASSPHRASE"' >"$d/ask"
chmod 700 "$d/ask"
SSH_ASKPASS_REQUIRE=force SSH_ASKPASS="$d/ask" ssh-keygen -q -t ed25519 -f "$d/test" </dev/null
ssh-keygen -q -t ed25519 -N '' -f "$d/host"
export MITTWALD_KNOWN_HOSTS="ssh.isenstedt.project.host $(cat "$d/host.pub")"
export MITTWALD_SSH_PRIVATE_KEY="$(cat "$d/test")"
fp=$(ssh-keygen -lf "$d/test.pub" | awk '{print $2}')
# Substitute only in disposable test copy. Use a private test directory to verify cleanup.
mkdir "$d/state"
sed -e "s|^expected=.*|expected='$fp'|" -e "s|/tmp/mw-agent|$d/state/mw-agent|" agent-check.sh >"$d/check"
expect() {
  local rc=0
  bash "$2" >"$d/output" 2>&1 || rc=$?
  [[ $rc == "$1" ]] || { echo "unexpected status $rc, expected $1"; exit 1; }
  [[ ! -s "$d/output" || $rc == 0 ]]
  [[ -z $(ls -A "$d/state") ]]
}
expect 0 "$d/check"
expect 7 agent-check.sh
MITTWALD_SSH_PASSPHRASE=wrong expect 6 "$d/check"
MITTWALD_SSH_PRIVATE_KEY="$(cat "$d/host")" expect 4 "$d/check"
MITTWALD_KNOWN_HOSTS=invalid expect 3 "$d/check"
GITHUB_REF=refs/heads/main expect 2 "$d/check"
echo '6 offline agent tests passed'
