#!/usr/bin/env bash
# Run as the verified Mittwald app SSH user. The tar stream contains only
# manifest-listed files and is extracted outside the public document root.
set -euo pipefail
umask 077

root=/home/p-btsd26/html/staging-2-kopie/shop-staging
cd "$root"
[[ "$(pwd -P)" == "$root" && "$(realpath var)" == "$root/var" ]]
php83=/usr/local/bin/php
"$php83" -r 'exit(PHP_VERSION === "8.3.38" ? 0 : 1);'
magento() { "$php83" -d memory_limit=4G bin/magento "$@"; }
"$php83" -r '$e=require "app/etc/env.php"; exit(($e["db"]["connection"]["default"]["dbname"]??"")==="mysql_w6ri7r"?0:1);'
magento deploy:mode:show | grep -Eq '^Current application mode: production\.'

clean_cache() {
    if [[ "${package:-}" == 6-001 || "${package:-}" == 7-001 || "${package:-}" == 8-* || "${package:-}" == 9-004 || "${package:-}" == 10-* ]]; then
        magento cache:clean layout block_html full_page
    else
        magento cache:clean layout block_html full_page config
    fi
}

show_config() {
    for path in dev/css/use_css_critical_path dev/css/merge_css_files dev/css/minify_files \
        dev/js/enable_js_bundling dev/js/merge_files dev/js/minify_files; do
        printf '%s=' "$path"
        magento config:show "$path"
    done
}

if [[ "${1:-}" == inspect || "${1:-}" == diagnose ]]; then
    show_config
    if [[ "${1:-}" == diagnose ]]; then
        printf 'PHP CLI: %s (%s)\n' "$php83" "$("$php83" -r 'echo PHP_VERSION;')"
        magento cache:status
        printf 'FPC-Typ (1=Built-in, 2=Varnish): '
        magento config:show system/full_page_cache/caching_application
        "$php83" -r '
            $env = require "app/etc/env.php";
            foreach (["default", "page_cache"] as $name) {
                $backend = (string) ($env["cache"]["frontend"][$name]["backend"] ?? "");
                $type = stripos($backend, "redis") !== false ? "Redis" : ($backend === "" ? "Standard" : "anderer Backend-Typ");
                echo "$name: $type\n";
            }
        '
    fi
    exit
fi

if [[ "${1:-}" == consent-source ]]; then
    "$php83" -d memory_limit=4G <<'PHP'
<?php
require 'app/bootstrap.php';
$bootstrap = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER);
$resource = $bootstrap->getObjectManager()->get(\Magento\Framework\App\ResourceConnection::class);
$db = $resource->getConnection();
$table = $db->quoteIdentifier($resource->getTableName('core_config_data'));
$sql = "SELECT scope, scope_id, path, (value LIKE '%cookieyes%') AS cookieyes
        FROM $table WHERE value LIKE '%cookieyes%' OR path LIKE '%head%' ORDER BY scope, scope_id, path";
foreach ($db->fetchAll($sql) as $row) {
    if (preg_match('~^[a-z0-9_/-]+$~i', $row['path'])) {
        printf("%s/%d %s | CookieYes: %s\n", $row['scope'], $row['scope_id'], $row['path'], $row['cookieyes'] ? 'ja' : 'nein');
    }
}
PHP
    exit
fi

if [[ "${1:-}" == cache-diagnosis ]]; then
    script=$(mktemp)
    trap 'rm -f -- "$script"' EXIT
    cat > "$script"
    "$php83" -d memory_limit=2G "$script" status
    for route in / /magnetfolien/ /ampeln.html /en/alle-produkte/; do
        "$php83" -d memory_limit=2G "$script" render "$route" < /dev/null ||
            printf 'Profil fehlgeschlagen: %s\n' "$route"
    done
    exit
fi

exec 9>var/pagespeed-sprint.lock
flock -n 9

operation="${1:-}"
package="${2:-}"
[[ "$package" =~ ^[0-9]+-[0-9]+$ ]]
backup="var/pagespeed-sprint-$package"
state=var/pagespeed-sprint-active
if [[ "$package" == 3-501 || "$package" == 3-601 ]]; then
    backup="var/pagespeed-fix-cookieyes/$package"
fi

if [[ "$operation" == consent-apply ]]; then
    [[ "$package" == 3-* && ! -e "$state" ]]
    mkdir -p -- "$(dirname "$backup")"
    [[ "$(realpath "$(dirname "$backup")")" == "$root/$(dirname "$backup")" ]]
    mkdir -- "$backup"
    cat > "$backup/consent.php"
    "$php83" -l "$backup/consent.php"
    printf '%s\n' "$package" > "$state"
    if "$php83" -d memory_limit=4G "$backup/consent.php" apply "$backup/consent-config.json" && magento cache:clean config full_page; then
        printf 'Paket installiert, Backup unter %s\n' "$backup"
        exit
    fi
    if [[ -s "$backup/consent-config.json" ]]; then
        "$php83" -d memory_limit=4G "$backup/consent.php" rollback "$backup/consent-config.json"
        magento cache:clean config full_page
    fi
    rm -f -- "$state"
    exit 1
fi

restore() {
    local path
    while read -r previous candidate path; do
        if [[ "$previous" == new ]]; then
            rm -f -- "$path" || return
        else
            cp -p -- "$backup/original/$path" "$path" || return
        fi
    done < "$backup/manifest"
    if [[ -f "$backup/build.tar" ]]; then
        for path in $(cat "$backup/build-paths" 2>/dev/null || echo generated pub/static var/view_preprocessed); do
            [[ "$path" == generated || "$path" == pub/static || "$path" == var/view_preprocessed ]] || return
            rm -rf -- "$path" || return
        done
        tar -xf "$backup/build.tar" || return
    fi
    clean_cache || return
    printf 'Rollback bestätigt (%s)\n' "$package"
}

if [[ "$operation" == rollback ]]; then
    [[ -f "$state" && "$(cat "$state")" == "$package" ]]
    [[ -d "$backup" && "$(realpath "$backup")" == "$root/$backup" ]]
    if [[ -f "$backup/consent.php" ]]; then
        "$php83" -d memory_limit=4G "$backup/consent.php" rollback "$backup/consent-config.json"
        magento cache:clean config full_page
        rm -f -- "$state"
        printf 'Rollback bestätigt (%s)\n' "$package"
        exit
    fi
    while read -r previous candidate path; do
        [[ "$(sha256sum -- "$path" | cut -d' ' -f1)" == "$candidate" ]]
    done < "$backup/manifest"
    restore
    rm -f -- "$state"
    exit
fi

if [[ "$operation" == accept ]]; then
    [[ -f "$state" && "$(cat "$state")" == "$package" ]]
    rm -f -- "$state"
    exit
fi

[[ "$operation" == apply && ! -e "$state" ]]
mkdir -- "$backup"
mkdir -- "$backup/incoming" "$backup/original"
cat > "$backup/payload.tar"
tar -tf "$backup/payload.tar" | awk '
    $0 == "manifest" { next }
    $0 ~ /^pub\/static\/_cache\/merged\/(9714acf302896ba8ed0e2749e06abbfb|14c92a89f0f0b0b44e24d23f27c1228d)\.min\.js$/ { next }
    $0 ~ /^pub\/media\/pagespeed-fonts\/[a-z0-9-]+-v[0-9]+\.woff2$/ { next }
    $0 !~ /^app\/(design\/frontend\/econsor\/schallenkammer|code\/[[:alnum:]_]+\/[[:alnum:]_]+)\/[[:alnum:]_./-]+$/ || $0 ~ /(^|\/)\.\.?($|\/)/ { exit 1 }
'
# Accept only regular files to avoid following links anywhere in the payload.
tar -tvf "$backup/payload.tar" | awk 'substr($0,1,1) != "-" { exit 1 }'
tar -xf "$backup/payload.tar" -C "$backup/incoming" --no-same-owner --no-same-permissions
cp -- "$backup/incoming/manifest" "$backup/manifest"
test -s "$backup/manifest"
static_rebuild=0
di_rebuild=0

while read -r previous candidate path; do
    [[ "$path" =~ ^app/(design/frontend/econsor/schallenkammer|code/[a-zA-Z0-9_]+/[a-zA-Z0-9_]+)/[a-zA-Z0-9_./-]+\.(php|phtml|xml|less|css|js)$ ||
       "$path" =~ ^pub/static/_cache/merged/(9714acf302896ba8ed0e2749e06abbfb|14c92a89f0f0b0b44e24d23f27c1228d)\.min\.js$ ||
       "$path" =~ ^pub/media/pagespeed-fonts/[a-z0-9-]+-v[0-9]+\.woff2$ ]]
    [[ "$(realpath -m "$path")" == "$root/$path" && -d "$(dirname "$path")" ]]
    [[ "$candidate" =~ ^[a-f0-9]{64}$ ]]
    [[ "$(sha256sum -- "$backup/incoming/$path" | cut -d' ' -f1)" == "$candidate" ]]
    if [[ "$previous" == new ]]; then
        [[ ! -e "$path" ]]
    else
        [[ "$previous" =~ ^[a-f0-9]{64}$ ]]
        [[ "$(sha256sum -- "$path" | cut -d' ' -f1)" == "$previous" ]]
        mkdir -p -- "$backup/original/$(dirname "$path")"
        cp -p -- "$path" "$backup/original/$path"
    fi
    case "$path" in
        *.php)
            "$php83" -l "$backup/incoming/$path"
            if [[ "$previous" == new ]]; then di_rebuild=1; fi
            ;;
        *.phtml) "$php83" -l "$backup/incoming/$path";;
        app/*.less|app/*.css|app/*.js) static_rebuild=1;;
        */etc/*.xml) di_rebuild=1;;
    esac
done < "$backup/manifest"

show_config > "$backup/config-before.txt"
if (( static_rebuild || di_rebuild )); then
    build_paths=(generated)
    if (( static_rebuild )); then build_paths+=(pub/static); fi
    if (( static_rebuild )) && [[ -d var/view_preprocessed ]]; then build_paths+=(var/view_preprocessed); fi
    for path in "${build_paths[@]}"; do
        [[ -d "$path" && "$(realpath "$path")" == "$root/$path" ]]
    done
    printf "%s\n" "${build_paths[@]}" > "$backup/build-paths"
    tar -cf "$backup/build.tar" "${build_paths[@]}"
    tar -df "$backup/build.tar"
fi

rollback_on_failure() {
    local code=$?
    trap - EXIT
    if (( code != 0 )); then
        if restore; then
            rm -f -- "$state"
        else
            printf 'Rollback fehlgeschlagen (%s)\n' "$package" >&2
        fi
    fi
    exit "$code"
}
printf '%s\n' "$package" > "$state"
trap rollback_on_failure EXIT
while read -r previous candidate path; do
    install -m 0644 -- "$backup/incoming/$path" "$path"
done < "$backup/manifest"
if (( di_rebuild )); then magento setup:di:compile; fi
if (( static_rebuild )); then magento setup:static-content:deploy --jobs 2 de_DE en_US; fi
clean_cache
printf 'Paket installiert, Backup unter %s\n' "$backup"
