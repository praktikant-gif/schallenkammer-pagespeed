#!/bin/sh
# Invoked via sh -s. No files created, no application bootstrap or external requests.
set -u
root=/home/p-btsd26/html/staging-2-kopie/shop-staging
state=/home/p-btsd26/.pagespeed-a-w11wuc
status=0
probe() {
    label=$1
    shift
    if "$@" >/dev/null 2>&1; then
        printf 'OK %s\n' "$label"
    else
        printf 'FAIL %s\n' "$label"
        status=1
    fi
}
physical() {
    [ -d "$1" ] && [ "$(CDPATH='' cd -P "$1" && pwd -P)" = "$1" ]
}
plain() {
    [ -f "$1" ] && [ ! -L "$1" ]
}
probe 'Bash with effective UID' bash -c '[[ $EUID =~ ^[0-9]+$ ]]'
probe 'PHP 8.2 CLI and worker functions' php -r '
if (PHP_VERSION_ID < 80200 || PHP_VERSION_ID >= 80300) exit(1);
foreach (["proc_open","proc_get_status","proc_terminate","proc_close","fsync","flock"] as $fn)
    if (!function_exists($fn)) exit(1);'
probe 'curl with HTTPS' sh -c 'curl -q --version | grep -Eq "^Protocols:.*[[:space:]]https([[:space:]]|$)"'
probe 'physical shop root' physical "$root"
if physical "$root"; then
    for part in app app/etc bin pub var; do
        probe "physical $part" physical "$root/$part"
    done
    probe 'Magento CLI present' plain "$root/bin/magento"
    probe 'front controller present' plain "$root/pub/index.php"
    probe 'maintenance directory writable (permission only)' test -w "$root/var"
    probe 'no maintenance flag' test ! -e "$root/var/.maintenance.flag"
    if physical "$root/app/etc" && plain "$root/app/etc/env.php"; then
        if [ -r "$root/app/etc/env.php" ]; then
            printf '%s\n' 'WARN deployment account can read env.php'
        else
            printf '%s\n' 'INFO env.php not readable by deployment account'
        fi
    else
        printf '%s\n' 'FAIL env.php metadata'
        status=1
    fi
fi
probe 'physical private state' physical "$state"
if physical "$state"; then
    probe 'state writable (permission only)' test -w "$state"
    for part in identity.json current routes.json locales.json netrc; do
        probe "state metadata $part" plain "$state/$part"
    done
    probe 'no pending recovery' test ! -e "$state/pending"
    uid=$(bash -c 'printf "%s" "$EUID"')
    probe 'state ownership and privacy' php -d register_argc_argv=1 -r '
        exit((int) (!is_numeric($argv[2]) || fileowner($argv[1]) !== (int)$argv[2] ||
            (fileperms($argv[1]) & 0077) !== 0));' -- "$state" "$uid"
fi
exit "$status"
