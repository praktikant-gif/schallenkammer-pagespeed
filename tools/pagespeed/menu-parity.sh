#!/usr/bin/env bash
# Compare the delivered main menu before and after a deployment, ignoring its random element IDs.
set -euo pipefail
umask 077
operation="${1:?}" store="${2:?}"
origin=https://pagespeed.schallenkammer.de
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
[[ "$operation" == capture || "$operation" == compare ]]
target="$store"
if [[ "$operation" == compare ]]; then target="$store-after"; fi
mkdir -p -- "$target"
routes=(/ /magnetfolien /magnetfolien/ /whiteboards/glassboards/ /ampeln.html '/catalogsearch/result/?q=Magnet' /checkout/cart/ /en/ /en/magnetfolien/)
agents=('Mozilla/5.0 (X11; Linux x64) Chrome/140 Safari/537.36' 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Chrome/140 Mobile Safari/537.36')
cat > "$target/extract.py" <<'PY'
import re, sys
page = sys.stdin.read()
menu = re.search(r'<nav class="navigation" role="navigation" data-action="navigation">.*?</nav>', page, re.S)
if not menu:
    sys.exit("Menü nicht gefunden")
text = menu.group(0)
alias = re.search(r'<ul id="([^"]+)"', text)
if alias:
    text = text.replace(alias.group(1), "MENU")
text = re.sub(r"vesitem-\d+", "vesitem", text)
# Reserved image sizes and lazy loading do not change what the menu contains.
text = re.sub(r"<img\b[^>]*>", lambda m: re.sub(r' (?:width="\d+"|height="\d+"|loading="lazy")', "", m.group(0)), text)
print(re.sub(r"\s+", " ", text))
PY
collect() {
    local index="$1" number
    for number in "${!routes[@]}"; do
        curl -fsSL --max-redirs 3 --max-time 40 -A "${agents[index]}" -u "$PAGESPEED_HTTP_USER:$PAGESPEED_HTTP_PASSWORD" \
            "$origin${routes[number]}" | python3 "$target/extract.py" > "$target/$index-$number" || return 1
    done
}
# One request at a time per device; both devices run side by side.
collect 0 & first=$!
collect 1 & second=$!
failed=0
wait "$first" || failed=1
wait "$second" || failed=1
(( ! failed ))
if [[ "$operation" == compare ]]; then
    for index in "${!agents[@]}"; do
        for number in "${!routes[@]}"; do
            if ! cmp -s "$store/$index-$number" "$target/$index-$number"; then
                printf '::error::Menü weicht ab: %s (Gerät %s)\n' "${routes[number]}" "$index"
                diff <(sed 's/></>\n</g' "$store/$index-$number") <(sed 's/></>\n</g' "$target/$index-$number") | cut -c1-300 | head -12 || true
                exit 1
            fi
        done
    done
    printf '::notice::Menü auf %s Ansichten unverändert, %s aktive Einträge\n' "$(( ${#routes[@]} * ${#agents[@]} ))" \
        "$(cat "$target"/[01]-* | { grep -oE 'nav-item[^"]* active"' || true; } | wc -l)"
fi
