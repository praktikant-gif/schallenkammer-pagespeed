#!/usr/bin/env bash
set -euo pipefail
umask 077
origin=https://pagespeed.schallenkammer.de
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT
for route in / /magnetfolien/ /ampeln.html '/catalogsearch/result/?q=Magnet' /magnete-fuer-lean-management; do
    for attempt in 1 2 3; do
        url="$origin$route"
        chain=
        for hop in 0 1 2 3 4; do
            response=$(curl -sS -I --max-time 25 -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" \
                -D "$scratch/headers" -o /dev/null -w '%{http_code} %{time_starttransfer} %{redirect_url}' "$url")
            read -r status ttfb redirect <<< "$response"
            chain="${chain:+$chain → }$status"
            if [[ "$status" == 3* && "$redirect" == "$origin/"* ]]; then
                url="$redirect"
                continue
            fi
            if [[ "$status" == 3* ]]; then chain="$chain (extern/ohne Ziel)"; fi
            break
        done
        cache=$(awk 'tolower($1)=="x-magento-cache-debug:" && toupper($2) ~ /^(HIT|MISS|UNCACHEABLE)\r?$/ {gsub(/\r/, "", $2); print toupper($2); exit}' "$scratch/headers")
        printf '%s | HEAD %s | %s | TTFB letzter Hop %s s | Cache %s\n' "$route" "$attempt" "$chain" "$ttfb" "${cache:-ohne Debug-Header}"
    done
done
