# Coolify — single application (web + worker + scheduler)

One Coolify resource runs **HTTP and the queue worker** via `scripts/start-production.sh`.  
The **Laravel scheduler** uses Coolify **Scheduled Tasks** (sidebar in your app config).

## 0. Build pack (use Dockerfile)

If deploy fails during Nixpacks with `nix-env -if .nixpacks/...` (unpacking nixpkgs from GitHub, exit code 255), switch off Nixpacks:

1. App → **Configuration** → **Build Pack** → **Dockerfile**
2. **Base Directory** → repo root (this Laravel app)
3. **Dockerfile location** → `Dockerfile` (default)
4. Save and **Redeploy**

The repo ships a `Dockerfile` (PHP 8.4 CLI, Redis, Postgres/MySQL drivers). Frontend assets must already exist in `public/build` (run `npm ci && npm run build` locally or in CI and commit before deploy).

Nixpacks (`nixpacks.toml`) remains as a fallback but is slower and can fail on low-memory build servers.

## 1. Custom start command (web + worker)

1. Open your app → **Configuration** → **Advanced**.
2. Set **Custom Start Command** (wording may vary):

   ```bash
   bash scripts/start-production.sh
   ```

3. Save and **Redeploy**.

This starts:

- `php artisan serve` on `$PORT` (your site)
- `php artisan horizon` in the background (supervises Redis queue workers), with auto-restart if it crashes

> If **Custom Start Command** is empty, Coolify uses the Procfile `web:` line only — the worker will **not** run.

## 2. Scheduled Tasks (Laravel scheduler)

1. Same app → **Configuration** → **Scheduled Tasks**.
2. **Add** a task:

   | Field | Value |
   |-------|--------|
   | **Name** | Laravel scheduler |
   | **Command** | `php artisan schedule:run` |
   | **Frequency** | Every minute (`* * * * *`) |
   | **Run in container** | Yes (if offered) |

3. Save.

Laravel only needs `schedule:run` once per minute; it runs whatever is due in `bootstrap/app.php`:

- `plans:send-due` — every 5 minutes  
- `jobs:cancel-stale-dispatching` — hourly  
- `reengagement:dispatch` — daily  
- `media:prune-abandoned-direct-uploads` — daily  

## 3. Deploy hook (after each deploy)

**Configuration** → **Advanced** → **Post-deployment command** (or equivalent):

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

## 4. Required environment variables

Same as today, on this one app:

```env
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Africa/Lagos
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
REDIS_HOST=...
REDIS_PASSWORD=...
REDIS_PORT=6379

# Optional: bounded queue drain on container start (chat broadcast jobs, notifications, etc.)
STARTUP_QUEUE_DRAIN=1
STARTUP_QUEUE_BUDGET_JOBS=150
STARTUP_QUEUE_BUDGET_SECONDS=90
```

After changing env: redeploy or run `php artisan config:cache` in **Terminal**.

## 5. Verify everything

**Terminal** on the running container:

```bash
# Worker draining queue (pending should fall from backlog)
php artisan queue:monitor redis:default

# Scheduler registered
php artisan schedule:list

# One-off worker test
php artisan queue:work redis --once -v
```

**Logs** tab: look for `[worker] horizon starting`.

**Horizon dashboard** (log in to admin first on staging/production): `https://your-domain/horizon`

**Scheduled Tasks**: after a few minutes, check task run history / logs for `schedule:run`.

**Functional test**: approve an artisan or publish a job → push/in-app notification should arrive within seconds if worker is running.

## 6. Clear an old backlog (one time)

If `queue:monitor` shows hundreds of pending jobs:

```bash
php artisan queue:work redis --stop-when-empty -v
```

Or leave the worker running; it will drain over time.

Check failures after:

```bash
php artisan queue:failed
```

## 7. When to split into multiple Coolify apps

Stay on this single-app setup for MVP1. Consider separate worker/scheduler services later if:

- Queue backlog stays high under load  
- You need to scale workers independently  
- You want zero-downtime worker deploys separate from web  

## 8. Branch → environment mapping

| Branch | Typical Coolify target |
|--------|-------------------------|
| `main` | Production |
| `staging` | Staging / pre-production |
| `mvp` | Dev (optional preview) |

See [Branching strategy](../../docs/BRANCHING.md) for the full workflow (backend + mobile).
