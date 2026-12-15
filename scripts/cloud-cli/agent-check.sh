#!/usr/bin/env bash
# Default: offline agent check. Explicit --preview: official mw dry-run only.
set +x
set -euo pipefail
umask 077
[[ ${GITHUB_REPOSITORY:-} == praktikant-gif/schallenkammer-pagespeed &&
   ${GITHUB_REF:-} == refs/heads/pagespeed-deploy &&
   ${RUNNER_ENVIRONMENT:-} == github-hosted &&
   ${GITHUB_EVENT_NAME:-} == push ]] || exit 2
[[ -n ${MITTWALD_SSH_PRIVATE_KEY:-} && -n ${MITTWALD_SSH_PASSPHRASE:-} &&
   -n ${MITTWALD_KNOWN_HOSTS:-} ]] || exit 2
# Do not pass these inputs to unrelated subprocesses.
export -n MITTWALD_SSH_PRIVATE_KEY MITTWALD_SSH_PASSPHRASE MITTWALD_KNOWN_HOSTS
unset SSH_AUTH_SOCK SSH_AGENT_PID SSH_ASKPASS
export -n MITTWALD_API_TOKEN
[[ $# == 0 || ( $# == 1 && $1 == --preview && -n ${MITTWALD_API_TOKEN:-} ) ]] || exit 2
kit=$(cd "$(dirname "$0")" && pwd -P)
runner_path=$PATH
export PATH=/usr/bin:/bin
d=$(mktemp -d /tmp/mw-agent.XXXXXXXX)
cleanup() {
  if [[ -n ${pid:-} ]]; then
    kill "$pid" 2>/dev/null || true
    wait "$pid" 2>/dev/null || true
  fi
  rm -rf -- "$d"
}
pid=''
trap cleanup EXIT
trap 'exit 1' INT TERM HUP
export MITTWALD_SSH_USER=ssh-uj28et MITTWALD_SSH_IDENTITY_FILE="$d/codex_pagespeed"
export SSH_AUTH_SOCK="$d/socket"
printf '%s\n' "${MITTWALD_SSH_PRIVATE_KEY//$'\r'/}" >"$MITTWALD_SSH_IDENTITY_FILE"
printf '%s\n' "${MITTWALD_KNOWN_HOSTS//$'\r'/}" >"$d/hosts"
unset MITTWALD_SSH_PRIVATE_KEY MITTWALD_KNOWN_HOSTS
host=ssh.isenstedt.project.host
ssh-keygen -F "$host" -f "$d/hosts" >/dev/null 2>&1 || exit 3
# Reject a key that can be opened without its passphrase.
if ssh-keygen -y -P '' -f "$MITTWALD_SSH_IDENTITY_FILE" </dev/null >/dev/null 2>&1; then exit 4; fi
cat >"$d/askpass" <<'ASK'
#!/bin/sh
/bin/mkdir "${0%/*}/asked" 2>/dev/null || exit 1
set +x
printf '%s\n' "$MITTWALD_SSH_PASSPHRASE"
ASK
chmod 700 "$d/askpass"
ssh-agent -D -a "$SSH_AUTH_SOCK" -t 300 >/dev/null 2>&1 &
pid=$!
for i in {1..100}; do [[ -S $SSH_AUTH_SOCK ]] && break; sleep .02; done
[[ -S $SSH_AUTH_SOCK ]] || exit 5
SSH_ASKPASS_REQUIRE=force SSH_ASKPASS="$d/askpass" MITTWALD_SSH_PASSPHRASE="$MITTWALD_SSH_PASSPHRASE" \
  timeout 15 ssh-add -t 300 -H "$d/hosts" -h "$host" "$MITTWALD_SSH_IDENTITY_FILE" </dev/null >/dev/null 2>&1 || exit 6
unset MITTWALD_SSH_PASSPHRASE
rm -f -- "$d/askpass"
expected='SHA256:kvXllw6S58tk6rEqcC8It9zkEsR8NQJyTUt0/idjJww'
actual=$(ssh-add -l -E sha256 2>/dev/null | awk '{print $2}')
[[ "$actual" == "$expected" ]] || exit 7
# Never run caller-provided commands.
echo 'OK: encrypted identity matched in temporary destination-constrained agent'
if [[ ${1:-} == --preview ]]; then
  cd "$d"
  mkdir verified bin config
  printf '%s\n' 'PageSpeed CLI connectivity check' > verified/pagespeed-cli-check.txt
  install -m 700 "$kit/preview-rsync.py" bin/rsync
  export PATH="$d/bin:$runner_path" MW_CONFIG_DIR="$d/config" NO_COLOR=1
  export MITTWALD_API_TOKEN
  [[ $(mw --version) == '@mittwald/cli/1.31.2 '* ]] || exit 8
  timeout 45 mw login status </dev/null >/dev/null 2>&1 || exit 9
  timeout 45 mw context set --project-id=p-btsd26 </dev/null >/dev/null 2>&1 || exit 10
  python3 -IB "$kit/prepare-upload.py" --agent-preview
  test -f "$d/preview-ok"
  echo 'OK: rsync dry-run only'
fi
