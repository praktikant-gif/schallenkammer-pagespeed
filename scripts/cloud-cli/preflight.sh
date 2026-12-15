#!/usr/bin/env bash
set +x
set -euo pipefail
umask 077
cd "$(dirname "$0")/../.."
source scripts/cloud-cli/env.sh
[[ -n ${MITTWALD_API_TOKEN:-} ]] || { echo 'MITTWALD_API_TOKEN fehlt' >&2; exit 2; }
# Transient context prevents normalized UUIDs from replacing the local short IDs.
d=$(mktemp -d)
trap 'rm -rf -- "$d"' EXIT
export MW_CONFIG_DIR="$d" NO_COLOR=1
check() {
  timeout 45 mw "$@" </dev/null >/dev/null 2>&1 || { echo "Fehler bei mw $1 $2" >&2; exit 3; }
  echo "OK mw $1 $2"
}
check login status
check context set --project-id=p-btsd26
check project get p-btsd26
check app get a-w11wuc
info=$(timeout 45 mw app ssh a-w11wuc --info </dev/null 2>/dev/null | tr -d "'")
for field in 'hostname: ssh.isenstedt.project.host' 'username: ssh-uj28et@a-w11wuc' 'directory: /home/p-btsd26/html/staging-2-kopie/shop-staging'; do
  grep -Fxq "$field" <<<"$info" || { echo 'SSH-Ziel nicht bestätigt' >&2; exit 4; }
done
echo 'API-Ziel bestätigt. Kein SSH-Login.'
