#!/bin/bash
set -euo pipefail
admin=/home/p-btsd26/.pagespeed-a-w11wuc/admin
[[ -d "$admin" && "$(cd -P "$admin" && pwd -P)" == "$admin" ]] || exit 1
cd "$admin"
for program in pull.php worker.php; do
    [[ -f "$program" && ! -L "$program" && -O "$program" ]] || exit 1
done
exec php -d register_argc_argv=1 -d memory_limit=512M -d display_errors=0 \
    -f "$admin/pull.php" -- "$EUID" "$@"
