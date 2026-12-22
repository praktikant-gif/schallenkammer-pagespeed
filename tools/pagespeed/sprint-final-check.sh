#!/usr/bin/env bash
set -euo pipefail
umask 077
origin=https://pagespeed.schallenkammer.de
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT
[[ "$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "$origin/")" == 401 ]]
echo 'HTTP 401 ohne Anmeldung bestätigt'
fail=0
for route in /glas-whiteboard-premium.html /glas-whiteboard.html /alle-produkte/ /magnethaftflachen/ /magnetfolien/magnetfolie-selbstklebend/ /en/ /en/alle-produkte/ /en/magnethaftflachen/ /en/magnetfolien/magnetfolie-selbstklebend/ '/catalogsearch/result/?q=Magnet'; do
    code=$(curl -sS --max-time 30 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD"         -o "$scratch/page" -w '%{http_code}' "$origin$route")
    if [[ "$code" != 200 ]] || ! grep -qi '<html\b' "$scratch/page"; then
        printf '::error::%s HTTP %s oder HTML fehlt\n' "$route" "$code"
        fail=1
        continue
    fi
    python3 - "$route" "$scratch/page" <<'PY'
from html.parser import HTMLParser
import sys

route, path = sys.argv[1:]
class Markup(HTMLParser):
    image = None
    script = False
    loader = False
    cookie_script = False

    def handle_starttag(self, tag, attrs):
        data = dict(attrs)
        if tag == "script":
            src = data.get("src") or ""
            self.script |= "/static/" in src and ".js" in src
            self.loader |= data.get("id") == "pagespeed-cookieyes-loader"
            self.cookie_script |= "cdn-cookieyes.com" in src
        if tag != "img" or self.image is not None:
            return
        classes = (data.get("class") or "").split()
        src = data.get("src") or ""
        if ((route.endswith(".html") and "gallery-placeholder__image" in classes)
                or ("magnethaftflachen" in route and "/category/haftflaech" in src)
                or ("magnethaftflachen" not in route and not route.endswith(".html") and "product-image-photo" in classes)):
            self.image = data

parser = Markup()
with open(path, encoding="utf-8") as page:
    parser.feed(page.read())
img = parser.image or {}
priority = img.get("fetchpriority") == "high" and img.get("loading") == "eager"
size = all((img.get(k) or "").isdigit() and int(img[k]) > 0 for k in ("width", "height"))
print(f"{route} | HTTP 200 | JS {'ja' if parser.script else 'offen'} | Bildpriorität {'ja' if priority else 'offen'} | Dimensionen {'ja' if size else 'offen'} | CookieYes-Loader {'ja' if parser.loader else 'nein'} | CookieYes-Skript {'ja' if parser.cookie_script else 'nein'}")
PY
done
exit "$fail"
