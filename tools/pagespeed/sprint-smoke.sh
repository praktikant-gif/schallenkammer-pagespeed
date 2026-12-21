#!/usr/bin/env bash
# Run in the staging Actions job with Pagespeed HTTP credentials.
set -euo pipefail
umask 077
origin=https://pagespeed.schallenkammer.de
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT
[[ "$(curl -sS --max-time 30 -o /dev/null -w '%{http_code}' "$origin/")" == 401 ]]

fetch() {
    curl -sS --max-time 30 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" \
        -o "$2" -w '%{http_code}' "$origin$1"
}

for route in / /magnetfolien/ /ampeln.html '/catalogsearch/result/?q=Magnet' /magnete-fuer-lean-management; do
    [[ "$(fetch "$route" "$scratch/page")" == 200 ]]
    grep -qi '<html\b' "$scratch/page"
    grep -q 'page-wrapper' "$scratch/page"
    bundle=$(python3 - "$scratch/page" <<'PY'
import sys
from html.parser import HTMLParser
from urllib.parse import urlsplit


class Scripts(HTMLParser):
    def handle_starttag(self, tag, attributes):
        if tag != "script":
            return
        src = urlsplit(dict(attributes).get("src") or "")
        if src.netloc not in ("", "pagespeed.schallenkammer.de"):
            return
        if not src.path.startswith("/static/") or not src.path.endswith(".js"):
            return
        if "/_cache/merged/" in src.path or "/bundles/" in src.path:
            print(src.path)
            raise SystemExit


with open(sys.argv[1], encoding="utf-8") as page:
    Scripts().feed(page.read())
PY
    )
    if [[ "${SPRINT_CHECK_SPLIT:-}" == 1 ]]; then
        case "$route" in
            /magnetfolien/|'/catalogsearch/result/?q=Magnet')
                [[ "$bundle" =~ /_cache/merged/pagespeed-sprint-[a-f0-9]{32}\.min\.js$ ]] || {
                    printf '::error::Ausgelagertes JS-Bundle fehlt (%s)\n' "$route"
                    exit 1
                }
                ;;
        esac
    fi
    [[ -n "$bundle" && "$(fetch "$bundle" "$scratch/bundle")" == 200 ]]
    [[ -s "$scratch/bundle" ]]
    if grep -aiqE '^ *(<!doctype html|<html)' "$scratch/bundle"; then exit 1; fi
    printf 'HTTP 200, HTML und JS-Bundle bestätigt (%s)\n' "$route"
done
