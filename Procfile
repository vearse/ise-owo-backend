# ── Single Coolify app (recommended) ─────────────────────────────────────────
# Coolify → Configuration → Advanced → Custom Start Command:
#   bash scripts/start-production.sh
#
# Coolify → Configuration → Scheduled Tasks → every minute:
#   php artisan schedule:run
#
# See docs/coolify-single-app.md
# ────────────────────────────────────────────────────────────────────────────

web: bash scripts/start-production.sh

# Legacy / multi-service fallback (only if Custom Start Command is NOT set):
# web: php artisan serve --host=0.0.0.0 --port=$PORT
# worker: php artisan queue:work redis --sleep=3 --tries=3 --timeout=90 --max-jobs=1000 --max-time=3600 --no-interaction
# scheduler: php artisan schedule:work --no-interaction
