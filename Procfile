# Coolify / multi-process deploy
# ─────────────────────────────────────────────────────────────────────────────
# Web (HTTP) is served by Nixpacks nginx + PHP-FPM — do NOT add a `web:` line here.
#
# Create two additional Coolify services from this repo (same branch/image):
#
#   Service: ise-owo-queue
#     Start command:  php artisan queue:work database --sleep=3 --tries=3 --timeout=90 --max-jobs=1000 --max-time=3600 --no-interaction
#     Replicas:       1 (scale to 2+ under load)
#
#   Service: ise-owo-scheduler
#     Start command:  php artisan schedule:work --no-interaction
#     Replicas:       1 only (never scale scheduler)
#
# Required env (same as web): APP_KEY, DB_*, QUEUE_CONNECTION=database, SMS, identity, Cloudinary, EXPO_ACCESS_TOKEN.
# If QUEUE_CONNECTION=redis, replace `database` with `redis` in the worker command.
#
# Post-deploy on web service (Coolify deploy hook):
#   php artisan migrate --force
#   php artisan config:cache
#   php artisan route:cache
# ─────────────────────────────────────────────────────────────────────────────

; worker: php artisan queue:work database --sleep=3 --tries=3 --timeout=90 --max-jobs=1000 --max-time=3600 --no-interaction
; scheduler: php artisan schedule:work --no-interaction


web: php artisan serve --host=0.0.0.0 --port=$PORT
worker: php artisan queue:work redis --sleep=3 --tries=3 --timeout=90 --max-jobs=1000 --max-time=3600 --no-interaction
scheduler: php artisan schedule:work --no-interaction