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
        -H "Cache-Control: no-cache" -o "$2" -w '%{http_code}' "$origin$1"
}

routes=(/ /magnetfolien/ /ampeln.html '/catalogsearch/result/?q=Magnet' /magnete-fuer-lean-management)
if [[ "${SPRINT_CHECK_CRITICAL:-}" == 1 ]]; then
    routes+=(/en/ /en/magnetfolien/ /en/traffic-lights.html '/en/catalogsearch/result/?q=Magnet')
fi
if [[ "${SPRINT_CHECK_GLASSBOARD_FRAGMENTS:-}" == 1 ]]; then
    routes=(/whiteboards/glassboards/ /glas-whiteboard.html /glas-whiteboard-premium.html)
fi
for route in "${routes[@]}"; do
    [[ "$(fetch "$route" "$scratch/page")" == 200 ]]
    grep -qi '<html\b' "$scratch/page"
    grep -q 'page-wrapper' "$scratch/page"
    if [[ "${SPRINT_CHECK_GLASSBOARD_FRAGMENTS:-}" == 1 && "$route" == /whiteboards/glassboards/ ]]; then
        [[ "$(grep -c 'function pagespeedLoadGlassboardFragment(' "$scratch/page")" == 2 ]]
        echo '::notice::Glassboards: beide Fragment-Loader ausgeliefert'
    fi
    if [[ "${SPRINT_CHECK_GALLERY:-}" == 1 && "$route" == /ampeln.html ]]; then
        grep -q 'data-pagespeed-lcp-gallery="1"' "$scratch/page" || {
            printf '::error::Galerie-Priorisierung fehlt (%s)\n' "$route"
            exit 1
        }
    fi
    if [[ "${SPRINT_CHECK_CRITICAL:-}" == 1 ]]; then
        case "$route" in
            /|/magnete-fuer-lean-management) ;;
            *)
                grep -q 'id="pagespeed-critical-sprint"' "$scratch/page" &&
                    grep -q 'media="not all and (max-width: 767px)"' "$scratch/page" || {
                        printf '::error::Mobiles Critical CSS fehlt (%s)\n' "$route"
                        exit 1
                    }
                ;;
        esac
    fi
    if [[ "${SPRINT_CHECK_CONSENT:-}" == 1 ]]; then
        grep -q 'id="pagespeed-cookieyes-loader"' "$scratch/page" || {
            printf '::error::CookieYes-Loader fehlt (%s)\n' "$route"
            exit 1
        }
    fi
    if [[ "${SPRINT_CHECK_IMAGE_LABELS:-}" == 1 ]]; then
        case "$route" in
            /magnetfolien/|/ampeln.html|'/catalogsearch/result/?q=Magnet')
                grep -q 'id="pagespeed-altimage-idle"' "$scratch/page" || {
                    printf '::error::Altimage-Idle-Loader fehlt (%s)\n' "$route"
                    exit 1
                }
                ;;
        esac
    fi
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
    [[ -n "$bundle" && "$(fetch "$bundle" "$scratch/bundle")" == 200 ]]
    [[ -s "$scratch/bundle" ]]
    if [[ -n "${SPRINT_SPLIT_MANIFEST:-}" ]]; then
        case "$route" in
            /magnetfolien/|'/catalogsearch/result/?q=Magnet')
                asset=$(sed -E 's#^/static/version[0-9]+/#/static/#' <<< "$bundle")
                expected=$(awk -v path="pub$asset" '$3 == path { print $2 }' "$SPRINT_SPLIT_MANIFEST")
                actual=$(sha256sum -- "$scratch/bundle" | cut -d' ' -f1)
                [[ "$actual" == "$expected" ]] || {
                    printf '::error::Ausgelagertes JS-Bundle fehlt (%s)\n' "$route"
                    exit 1
                }
                ;;
        esac
    fi
    if grep -aiqE '^ *(<!doctype html|<html)' "$scratch/bundle"; then exit 1; fi
    printf 'HTTP 200, HTML und JS-Bundle bestätigt (%s)\n' "$route"
done
