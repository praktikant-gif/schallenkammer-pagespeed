#!/usr/bin/env bash
# Read only the stylesheet links and existing Critical CSS markers.
set -euo pipefail
umask 077
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
origin=https://pagespeed.schallenkammer.de
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT

routes=(/ /magnetfolien/ /ampeln.html '/catalogsearch/result/?q=Magnet' /magnete-fuer-lean-management)
if [[ "${SPRINT_CSS_BOTH_STORES:-}" == 1 ]]; then
    routes+=(/en/ /en/magnetfolien/ /en/traffic-lights.html '/en/catalogsearch/result/?q=Magnet' /en/magnete-fuer-lean-management)
fi
for route in "${routes[@]}"; do
    test "$(curl -sS --max-time 30 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" \
        -o "$scratch/page" -w '%{http_code}' "$origin$route")" = 200
    python3 - "$route" "$scratch/page" <<'PY'
import re
import sys
from html.parser import HTMLParser
from urllib.parse import urlsplit


class HeadStyles(HTMLParser):
    in_head = False

    def handle_starttag(self, tag, attributes):
        if tag == "head":
            self.in_head = True
        if not self.in_head:
            return

        attrs = dict(attributes)
        identifier = attrs.get("id") or ""
        if re.fullmatch(r"pagespeed-critical-[a-z\d-]+", identifier):
            print(f"{sys.argv[1]} | inline | {identifier}")
        if tag != "link" or attrs.get("rel") != "stylesheet":
            return

        href = urlsplit(attrs.get("href") or "")
        if href.netloc not in ("", "pagespeed.schallenkammer.de"):
            print(f"{sys.argv[1]} | stylesheet | external")
        elif re.fullmatch(r"/(?:static|media)/[a-zA-Z0-9_./-]+\.css", href.path):
            media = attrs.get("media") or "all"
            if not re.fullmatch(r"[a-z0-9 (:)-]{1,60}", media):
                media = "other"
            print(f"{sys.argv[1]} | stylesheet | {media} | {href.path}")

    def handle_endtag(self, tag):
        if tag == "head":
            self.in_head = False


with open(sys.argv[2], encoding="utf-8") as page:
    HeadStyles().feed(page.read())
PY
done
