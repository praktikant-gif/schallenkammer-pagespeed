#!/bin/bash
# Local to Mittwald. Metadata and public constants only. Does not deploy.
set -euo pipefail
D=/home/p-btsd26/.pagespeed-a-w11wuc
S=/home/p-btsd26/html/staging-2-kopie/shop-staging
[[ "$(cd -P "$D" && pwd -P)" == "$D" && "$(cd -P "$S" && pwd -P)" == "$S" ]]
cd "$D"
for f in identity.json current routes.json github_readonly github_known_hosts netrc locales.json isolation.json; do
    [[ -s $f && -f $f && ! -L $f ]] || { echo "Missing or invalid $f"; exit 1; }
done
[[ ! -e install.sha && ! -e pending && ! -e "$S/var/.maintenance.flag" ]]
[[ "$(stat -c %d "$S")" == "$(stat -c %d "$D")" ]]
php -r '
if (PHP_VERSION_ID < 80200 || PHP_VERSION_ID >= 80300 ||
    !function_exists("sodium_crypto_sign_verify_detached") ||
    !function_exists("stream_select") || !function_exists("link")) exit(1);
if (json_decode(file_get_contents("routes.json"),true) != [
    "cms-index-index"=>"/","cms-whiteboards"=>"/whiteboards","catalog-product-view"=>"/magnetfolie-190-roh.html"
]) exit(1);'
for f in admin/{pull,worker}.php; do php -l "$f"; done
bash -n admin/pull.sh
bash -n admin/forced-command.sh
echo 'Local prerequisites checked. Isolation and signatures still require separate verification.'
