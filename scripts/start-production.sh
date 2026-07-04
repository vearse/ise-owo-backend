#!/usr/bin/env bash
#
# Single Coolify app: HTTP + queue worker (auto-restart loop).
# Scheduler: use Coolify → Scheduled Tasks → php artisan schedule:run (every minute).
#
set -euo pipefail

cd "${APP_ROOT:-/app}"

QUEUE="${QUEUE_CONNECTION:-redis}"

# Optional startup drain so deploys do not leave a huge backlog before the steady worker.
# Tune via env on staging/production (set STARTUP_QUEUE_DRAIN=0 to skip).
STARTUP_QUEUE_DRAIN="${STARTUP_QUEUE_DRAIN:-1}"
STARTUP_QUEUE_BUDGET_JOBS="${STARTUP_QUEUE_BUDGET_JOBS:-150}"
STARTUP_QUEUE_BUDGET_SECONDS="${STARTUP_QUEUE_BUDGET_SECONDS:-90}"

drain_startup_backlog() {
  if [ "${STARTUP_QUEUE_DRAIN}" != "1" ]; then
    echo "[worker] startup drain skipped (STARTUP_QUEUE_DRAIN=${STARTUP_QUEUE_DRAIN})"
    return 0
  fi

  echo "[worker] startup budget drain: up to ${STARTUP_QUEUE_BUDGET_JOBS} jobs / ${STARTUP_QUEUE_BUDGET_SECONDS}s"
  timeout "${STARTUP_QUEUE_BUDGET_SECONDS}" php artisan queue:work "${QUEUE}" \
    --stop-when-empty \
    --max-jobs="${STARTUP_QUEUE_BUDGET_JOBS}" \
    --sleep=1 \
    --tries=3 \
    --timeout=90 \
    --no-interaction \
    || echo "[worker] startup drain finished (timeout or empty queue)"
}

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

drain_startup_backlog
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
