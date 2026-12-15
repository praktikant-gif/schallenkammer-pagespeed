#!/bin/bash
set -euo pipefail
[[ "${SSH_ORIGINAL_COMMAND:-}" == pagespeed-event-v1 ]] || exit 1
exec /home/p-btsd26/.pagespeed-a-w11wuc/admin/pull.sh --event
