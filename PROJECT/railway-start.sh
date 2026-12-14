#!/usr/bin/env bash
set -euo pipefail

case "${MODERATION_EXPIRY_MODE:-off}" in
    off) exec /start-container.sh ;;
    qa)
        if [[ ! "${MODERATION_EXPIRY_TASK_ID:-}" =~ ^[1-9][0-9]*$ || ! "${MODERATION_EXPIRY_APPEAL_ID:-}" =~ ^[1-9][0-9]*$ ]]; then
            echo "QA scheduler requires positive task and appeal IDs." >&2
            exit 1
        fi
        ;;
    all) ;;
    *) echo "Invalid MODERATION_EXPIRY_MODE." >&2; exit 1 ;;
esac

echo "Starting Laravel scheduler (mode: $MODERATION_EXPIRY_MODE)."
php artisan schedule:work --no-interaction &
scheduler_pid=$!
docker-php-entrypoint --config /Caddyfile --adapter caddyfile 2>&1 &
web_pid=$!

stop_children() {
    kill -TERM "$scheduler_pid" "$web_pid" 2>/dev/null || true
    wait "$scheduler_pid" "$web_pid" 2>/dev/null || true
}
trap 'stop_children; exit 143' TERM
trap 'stop_children; exit 130' INT
status=0
wait -n "$scheduler_pid" "$web_pid" || status=$?
stop_children
if [[ "$status" == 0 ]]; then
    status=1
fi
exit "$status"
