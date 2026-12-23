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

# 11-0xx packages only read the test shop: cron history, cache inventory and a render profile.
if [[ "$package" == 11-0[0-9][0-9] ]]; then
    php8.3 -l tools/pagespeed/server-diagnosis.php
    remote cache-diagnosis < tools/pagespeed/server-diagnosis.php
    exit
fi

case "$operation" in
    diagnose|consent-source) remote "$operation"; exit;;
    accept) remote accept; exit;;
    rollback) remote rollback; bash tools/pagespeed/sprint-smoke.sh; exit;;
    apply) ;;
    *) exit 2;;
esac

php83=
for binary in php8.3 php83 php; do
    candidate=$(command -v "$binary") || continue
    if "$candidate" -r 'exit(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 3 ? 0 : 1);'; then
        php83="$candidate"
        break
    fi
done
[[ -n "$php83" ]] || { echo '::error::PHP 8.3 CLI auf dem Runner fehlt' >&2; exit 1; }
if [[ "$package" == 3-* ]]; then
    "$php83" -l tools/pagespeed/sprint-consent.php
    remote consent-apply < tools/pagespeed/sprint-consent.php
    if [[ "${SPRINT_DEPLOY_ONLY:-}" == 1 ]]; then exit; fi
    if ! SPRINT_CHECK_CONSENT=1 bash tools/pagespeed/sprint-smoke.sh; then
        remote rollback
        exit 1
    fi
    exit
fi
manifest="${3:?Manifest required}"
archive=$(mktemp -d)
trap 'rm -rf -- "$archive"' EXIT
cp -- "$manifest" "$archive/manifest"
test -s "$archive/manifest"
while read -r previous candidate path; do
    [[ "$path" =~ ^app/(design/frontend/econsor/schallenkammer|code/[a-zA-Z0-9_]+/[a-zA-Z0-9_]+)/[a-zA-Z0-9_./-]+\.(php|phtml|xml|less|css|js)$ ||
       "$path" =~ ^pub/static/_cache/merged/(9714acf302896ba8ed0e2749e06abbfb|14c92a89f0f0b0b44e24d23f27c1228d)\.min\.js$ ||
       "$path" =~ ^pub/media/pagespeed-fonts/[a-z0-9-]+-v[0-9]+\.woff2$ ]]
    [[ "$(realpath "$path")" == "$root/$path" ]]
    [[ -f "$path" && "$candidate" =~ ^[a-f0-9]{64}$ ]]
    [[ "$(sha256sum -- "$path" | cut -d' ' -f1)" == "$candidate" ]]
    install -D -m 0644 -- "$path" "$archive/$path"
    case "$path" in *.php|*.phtml) "$php83" -l "$path" >&2;; esac
    printf '%s\0' "$path"
done < "$manifest" > "$archive/files"
tar -cf "$archive/payload.tar" -C "$archive" manifest --null -T "$archive/files"
if [[ "$package" == 1-* ]]; then export SPRINT_CHECK_GALLERY=1; fi
if [[ "$package" == 2-* ]]; then export SPRINT_CHECK_CRITICAL=1; fi
if [[ "$package" == 4-* ]]; then export SPRINT_CHECK_IMAGE_LABELS=1; fi
if [[ "$package" == 10-* ]]; then
    bash tools/pagespeed/menu-parity.sh capture "$archive/menu-before"
    remote apply < "$archive/payload.tar"
    # Independent checks run side by side; both must pass.
    bash tools/pagespeed/menu-parity.sh compare "$archive/menu-before" & parity=$!
    checked=0
    bash tools/pagespeed/page-assets-check.sh || checked=1
    wait "$parity" || checked=1
    if (( checked )); then
        remote rollback
        exit 1
    fi
    remote accept
    exit
fi
if [[ "$package" == 9-004 ]]; then
    remote apply < "$archive/payload.tar"
    if ! page=$(curl --fail --silent --show-error --max-time 30 \
        --user "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" https://pagespeed.schallenkammer.de/) \
        || grep -Eq '(Codex|Claude) arbeitet</p>' <<< "$page" \
        || ! grep -Eiq '<html[^>]+lang="de(-DE)?"' <<< "$page"; then
        echo '::error::Installationsprüfung fehlgeschlagen: Hinweisbalken auf deutscher Startseite noch vorhanden oder HTTP-Abruf fehlgeschlagen.'
        remote rollback
        exit 1
    fi
    remote accept
    echo '::notice::Hinweisbalken von deutscher Startseite entfernt; layout, block_html und full_page bereinigt.'
    exit
fi
if [[ "$package" == 8-001 || "$package" == 8-002 ]]; then
    node tools/pagespeed/altimage-search-smoke.mjs before "$archive/altimage.json" "$package"
    remote apply < "$archive/payload.tar"
    if ! node tools/pagespeed/altimage-search-smoke.mjs after "$archive/altimage.json" "$package"; then
        remote rollback
        exit 1
    fi
    exit
fi
if [[ "$package" == 7-001 ]]; then
    export SPRINT_CHECK_LISTING_LINKS=1
    export U="$PAGESPEED_HTTP_USER" P="$PAGESPEED_HTTP_PASSWORD"
    node tools/pagespeed/category-navigation.mjs before "$archive/product-links.json"
    remote apply < "$archive/payload.tar"
    if ! node tools/pagespeed/category-navigation.mjs after "$archive/product-links.json"; then
        remote rollback
        exit 1
    fi
    exit
fi
remote apply < "$archive/payload.tar"
if [[ "${SPRINT_DEPLOY_ONLY:-}" == 1 && "$package" != 6-001 ]]; then exit; fi
if [[ "$package" == 6-001 ]]; then export SPRINT_CHECK_GLASSBOARD_FRAGMENTS=1; fi
if ! bash tools/pagespeed/sprint-smoke.sh; then
    remote rollback
    exit 1
fi
