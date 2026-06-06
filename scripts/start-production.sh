#!/usr/bin/env bash
#
# Single Coolify app: HTTP + queue worker (auto-restart loop).
# Scheduler: use Coolify → Scheduled Tasks → php artisan schedule:run (every minute).
#
set -euo pipefail

cd "${APP_ROOT:-/app}"

QUEUE="${QUEUE_CONNECTION:-redis}"

start_worker() {
  while true; do
    echo "[worker] queue:work ${QUEUE} starting at $(date -Iseconds)"
    php artisan queue:work "${QUEUE}" \
      --sleep=3 \
      --tries=3 \
      --timeout=90 \
      --max-jobs=1000 \
      --max-time=3600 \
      --no-interaction \
      || echo "[worker] exited with status $?, restarting in 3s"
    sleep 3
  done
}

start_worker &
WORKER_PID=$!

cleanup() {
  echo "[start] stopping worker (pid ${WORKER_PID})..."
  kill "${WORKER_PID}" 2>/dev/null || true
  wait "${WORKER_PID}" 2>/dev/null || true
  exit 0
}

trap cleanup TERM INT

PORT="${PORT:-8000}"
echo "[web] worker pid=${WORKER_PID}, serving on 0.0.0.0:${PORT}"

php artisan serve --host=0.0.0.0 --port="${PORT}"
