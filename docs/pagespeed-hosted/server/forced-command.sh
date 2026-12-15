#!/bin/bash
set -euo pipefail
case "${SSH_ORIGINAL_COMMAND:-}" in
  pagespeed-event-v1) mode=--event ;;
  pagespeed-check-v1) mode=--check-event ;;
  *) exit 1 ;;
esac
exec /home/p-btsd26/.pagespeed-a-w11wuc/admin/pull.sh "$mode"
