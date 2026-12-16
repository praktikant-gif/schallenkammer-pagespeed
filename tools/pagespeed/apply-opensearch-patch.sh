#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.."
package=vendor/magento/module-open-search
source_file=$package/Model/SearchClient.php
patch_file=$PWD/patches/opensearch-pagespeed-alias.patch
original=faf1cad2a4ef24c1eede06b51bcd3f405b846c005dabdf6ce904f1a98b36bcc8
patched=626ce1b4aa102ebae12a5e25621887146bf63de2090ca9d852b6b4a34be9f8fe

matches() {
    printf '%s  %s\n' "$1" "$source_file" | sha256sum --check --status
}

if matches "$patched"; then
    exit 0
fi
if ! matches "$original"; then
    printf '%s\n' 'OpenSearch SearchClient has changed. Review the project alias patch before continuing.' >&2
    exit 1
fi
patch --dry-run --batch --forward -d "$package" -p1 < "$patch_file"
patch --batch --forward -d "$package" -p1 < "$patch_file"
matches "$patched"
