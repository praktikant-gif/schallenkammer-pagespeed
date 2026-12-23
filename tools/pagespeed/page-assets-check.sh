#!/usr/bin/env bash
# Delivery check for 10-* packages: shop smoke test, then page-type CSS and every asset it names.
set -euo pipefail
umask 077
origin=https://pagespeed.schallenkammer.de
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
bash tools/pagespeed/sprint-smoke.sh
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT
get() { curl -sS --max-time 30 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" -o "$2" -w '%{http_code}' "$origin$1"; }
fail() { printf '::error::%s\n' "$1"; exit 1; }
for route in /magnetfolien/ /magnethaftflachen/ /alle-produkte/ '/catalogsearch/result/?q=Magnet' /ampeln.html \
    /glas-whiteboard.html /en/magnetfolien/ '/en/catalogsearch/result/?q=Magnet' /en/traffic-lights.html; do
    [[ "$(get "$route" "$scratch/page")" == 200 ]] || fail "HTTP-Status ($route)"
    [[ "$(grep -o 'id="pagespeed-critical-sprint"' "$scratch/page" | wc -l)" == 1 ]] || fail "Critical CSS fehlt ($route)"
    grep -q 'media="not all and (max-width: 767px)" onload=' "$scratch/page" || fail "CSS blockiert weiterhin ($route)"
    [[ "$(grep -o 'id="altnative_text_value"' "$scratch/page" | wc -l)" == 1 ]] || fail "Bildtext-Ausgabe fehlt ($route)"
    if grep -q '<!--pagespeed-altimage-->' "$scratch/page"; then fail "Bildtext-Platzhalter nicht ersetzt ($route)"; fi
    awk -v route="$route" '/^ *var (name|sku|color|manufacturer) = / { bytes += length($0) } END { printf "Bildtext-Tabellen %s: %d Byte\n", route, bytes; exit bytes > 20000 }' \
        "$scratch/page" || fail "Bildtext-Tabellen enthalten mehr als die gezeigten Produkte ($route)"
    [[ "$(grep -o 'id="pagespeed-fonts"' "$scratch/page" | wc -l)" == 1 ]] || fail "Schrift-Teilmengen fehlen ($route)"
    grep -oE '<style id="pagespeed-[^>]*>[^<]*' "$scratch/page" \
        | { grep -oE 'url\(["'\'']?/[^)"'\'']+' || true; } | sed -E "s/^url\\([\"']?//" >> "$scratch/assets"
done
for route in / /en/ /magnete-fuer-lean-management /checkout/cart/ /customer/account/login/ /kontakt; do
    status=$(curl -sSL --max-redirs 3 --max-time 30 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" \
        -o "$scratch/page" -w '%{http_code}' "$origin$route")
    [[ "$status" == 200 ]] || fail "HTTP-Status $status ($route)"
    grep -qi '</html>' "$scratch/page" || fail "Seite unvollständig ($route)"
    grep -q 'id="altnative_text_value"' "$scratch/page" || fail "Bildtext-Ausgabe fehlt ($route)"
    if grep -q '<!--pagespeed-altimage-->' "$scratch/page"; then fail "Bildtext-Platzhalter nicht ersetzt ($route)"; fi
done
[[ "$(get /whiteboards/glassboards/ "$scratch/page")" == 200 ]] || fail "HTTP-Status (Glassboards)"
[[ "$(grep -c 'mage.applyFor(form, component\[name\], name)' "$scratch/page")" == 2 ]] || fail "Warenkorb-Formulare der Glassboards werden nicht gestartet"
# One cached page per address: ad clicks reuse it and script requests never replace it.
created() {
    curl -sS --max-time 40 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" "${@:2}" -D "$scratch/headers" -o "$scratch/page" "$origin$1"
    awk 'tolower($1) == "expires:" { sub(/\r$/, ""); $1 = ""; print; exit }' "$scratch/headers"
}
premium=/glas-whiteboard-premium.html
created "$premium" -H 'X-Requested-With: XMLHttpRequest' > /dev/null
[[ "$(grep -c 'product-info-main' "$scratch/page")" -ge 1 ]] || fail "Produktfragment fehlt in der Skriptantwort"
first=$(created "$premium")
[[ "$(grep -o 'loading="lazy"' "$scratch/page" | wc -l)" -ge 30 ]] || fail "Skriptantwort ersetzt die Produktseite im Cache"
sleep 2
for query in 'gclid=pruefung' 'srsltid=pruefung' 'utm_source=google&utm_medium=cpc&gad_source=1'; do
    [[ -n "$first" && "$(created "$premium?$query")" == "$first" ]] || fail "Seite mit $query kommt nicht aus dem Cache"
    if grep -q 'pruefung' "$scratch/page"; then fail "Kampagnenparameter im Seiteninhalt"; fi
done
[[ "$(created '/catalogsearch/result/?q=Magnet&gclid=pruefung')" == "$(created '/catalogsearch/result/?q=Magnet')" ]] || fail "Suche mit gclid kommt nicht aus dem Cache"
grep -q 'product-item-link' "$scratch/page" || fail "Suchtreffer fehlen"
created '/ampeln.html?auswahl=11078&gclid=pruefung' > /dev/null
for route in /magnetfolien '/index.php/magnetfolien/'; do
    location=$(curl -sS --max-time 40 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" -o /dev/null -w '%{redirect_url}' "$origin$route?gclid=pruefung")
    [[ -z "$location" || "$location" == *gclid=pruefung* ]] || fail "Weiterleitung verliert gclid ($route)"
    printf '::notice::Weiterleitung %s: %s\n' "$route" "${location:-keine}"
done
printf '::notice::Werbeaufrufe kommen aus dem Seitencache, Skriptabrufe sind getrennt\n'

sort -u "$scratch/assets" > "$scratch/unique"
while read -r asset; do
    [[ "$(get "$asset" "$scratch/asset")" == 200 && -s "$scratch/asset" ]] || fail "Datei fehlt: $asset"
done < "$scratch/unique"
printf '::notice::Critical CSS auf 9 Seiten und %s eingebundene Dateien bestätigt\n' "$(wc -l < "$scratch/unique")"
# Report delivery headers; no page score is measured here.
for asset in /magnetfolien/ "$(head -1 "$scratch/unique")" "$(grep -m1 '\.woff2$' "$scratch/unique")" \
    "$(grep -oE '/static/(version[0-9]+/)?_cache/merged/[a-f0-9]{32}\.min\.(css|js)' "$scratch/page" | sort -u | tail -1)"; do
    curl -sS --max-time 30 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" -H 'Accept-Encoding: br, gzip' \
        -D - -o /dev/null "$origin$asset" | tr -d '\r' \
        | awk -v asset="$asset" 'NR == 1 || tolower($1) ~ /^(cache-control|expires|content-encoding|vary|etag|age):$/ { line = line " | " $0 } END { print "::notice::Header " asset line }'
done
