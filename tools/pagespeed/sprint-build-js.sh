#!/usr/bin/env bash
# Produce the same staged bundles verified by the read-only inventory.
set -euo pipefail
: "${PAGESPEED_HTTP_USER:?}" "${PAGESPEED_HTTP_PASSWORD:?}"
scratch="${1:?}"
base_manifest="${2:?}"
plan="$PWD/tools/pagespeed/sprint-js-plan.json"
cp -- "$base_manifest" "$scratch/package.tsv"
cp -- tools/pagespeed/sprint-js-inspect.mjs "$scratch/inspect.mjs"
cp -- tools/pagespeed/sprint-js-split.mjs "$scratch/split.mjs"
npm install --prefix "$scratch" --ignore-scripts --no-audit --no-fund acorn@8.15.0
(
    cd "$scratch"
    HTTP_USER="$PAGESPEED_HTTP_USER" HTTP_PASSWORD="$PAGESPEED_HTTP_PASSWORD" node inspect.mjs "$plan"
)
mapfile -t selections < <(jq -r '.[] | [.path,.sha256]|@tsv' "$plan")
test "${#selections[@]}" -gt 0
for selection in "${selections[@]}"; do
    read -r public original <<< "$selection"
    [[ "$original" =~ ^[a-f0-9]{64}$ ]]
    [[ "$public" =~ ^/static/_cache/merged/([a-f0-9]{32})\.min\.js$ ]]
    target="pub/static/_cache/merged/pagespeed-sprint-${BASH_REMATCH[1]}.min.js"
    test ! -e "$target"
    install -D -m 0644 -- "$scratch/candidate-$original.js" "$target"
    candidate=$(sha256sum -- "$target" | cut -d' ' -f1)
    printf 'new %s %s\n' "$candidate" "$target" >> "$scratch/package.tsv"
done
