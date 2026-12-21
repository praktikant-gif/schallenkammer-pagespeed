#!/usr/bin/env bash
# Called by the staging workflow after the Mittwald project and app checks.
set -euo pipefail
umask 077
: "${SPRINT_SSH_IDENTITY:?}"
root=$(git rev-parse --show-toplevel)
cd "$root"
[[ "$(git branch --show-current)" == pagespeed-deploy || "${GITHUB_REF:-}" == refs/heads/pagespeed-deploy ]]
package="${1:?Package ID required}"
[[ "$package" =~ ^[0-9]+-[0-9]+$ ]]
operation="${2:?Operation required}"
script=$(cat tools/pagespeed/sprint-deploy.sh)

remote() {
    local command
    printf -v command 'bash -c %q -- %q %q' "$script" "$1" "$package"
    ssh -i "$SPRINT_SSH_IDENTITY" -l ssh-uj28et@a-w11wuc ssh.isenstedt.project.host "$command"
}

case "$operation" in
    accept) remote accept; exit;;
    rollback) remote rollback; bash tools/pagespeed/sprint-smoke.sh; exit;;
    apply) ;;
    *) exit 2;;
esac

manifest="${3:?Manifest required}"
archive=$(mktemp -d)
trap 'rm -rf -- "$archive"' EXIT
if [[ "$package" == 2-* ]]; then
    bash tools/pagespeed/sprint-build-js.sh "$archive" "$manifest"
    manifest="$archive/package.tsv"
    export SPRINT_SPLIT_MANIFEST="$manifest"
fi
cp -- "$manifest" "$archive/manifest"
test -s "$archive/manifest"
while read -r previous candidate path; do
    [[ "$path" =~ ^app/(design/frontend/econsor/schallenkammer|code/[a-zA-Z0-9_]+/[a-zA-Z0-9_]+)/[a-zA-Z0-9_./-]+\.(php|phtml|xml|less|css|js)$ ||
       "$path" =~ ^pub/static/_cache/merged/(9714acf302896ba8ed0e2749e06abbfb|14c92a89f0f0b0b44e24d23f27c1228d)\.min\.js$ ]]
    [[ "$(realpath "$path")" == "$root/$path" ]]
    [[ -f "$path" && "$candidate" =~ ^[a-f0-9]{64}$ ]]
    [[ "$(sha256sum -- "$path" | cut -d' ' -f1)" == "$candidate" ]]
    install -D -m 0644 -- "$path" "$archive/$path"
    case "$path" in *.php|*.phtml) php -l "$path" >&2;; esac
    printf '%s\0' "$path"
done < "$manifest" > "$archive/files"
tar -cf "$archive/payload.tar" -C "$archive" manifest --null -T "$archive/files"
if [[ "$package" == 3-* ]]; then export SPRINT_CHECK_CONSENT=1; fi
remote apply < "$archive/payload.tar"
if ! bash tools/pagespeed/sprint-smoke.sh; then
    remote rollback
    exit 1
fi
