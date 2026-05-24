# web: HTTP (set $PORT on your host). worker: queued jobs (Redis).
# scheduler: runs `bootstrap/app.php` → withSchedule (plans:send-due, reengagement:dispatch, media:prune-abandoned-direct-uploads, jobs:cancel-stale-dispatching).
# On Heroku-style hosts, enable/scale the `scheduler` process type for cron-like tasks.

web: php artisan serve --host=0.0.0.0 --port=$PORT
worker: php artisan queue:work redis --sleep=3 --tries=3 --timeout=90
scheduler: php artisan schedule:work
