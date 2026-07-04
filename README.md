# Ise Owo — Backend

Laravel API + Inertia React admin panel for the Nigerian home-services marketplace.

## Documentation

- `../docs/BRANCHING.md` — **git branches** (`main` production, `staging` patches/QA, `mvp` active dev)
- `../docs/MVP-WRAP-UP.md` — **MVP close-out** (regression, security, gaps)
- `../docs/PRODUCTION-GO-LIVE.md` — **live deploy** (security, chat, push)
- `../docs/MVP-REGRESSION-BOOKING.md` — cross-stack booking/dispatch QA
- `../01_ARCHITECTURE.md` — domain layout, API conventions, DevOps
- `../02_DATABASE_DESIGN.md` — schema
- `../PHASE_1_FOUNDATION.md` — first implementation checklist

## Stack

- Laravel 13 · PHP 8.2+
- Sanctum (installed) — mobile API tokens
- MySQL · Redis · Horizon (add in Phase 1)
- Inertia + React — install when building admin (`PHASES_4_TO_8` / admin phase)

## Domain structure (target)

Create bounded contexts under `app/Domain/`:

| Domain | Responsibility |
|--------|------------------|
| `Auth` | OTP, tokens |
| `Users` | Profiles, role switch |
| `Artisans` | Skills, verification |
| `Catalog` | Categories, services |
| `Jobs` | Bookings |
| `Dispatch` | Offer pool, first-accept / best-match |
| `Ratings` | Reviews, aggregates |
| `Payments` | Offline + Paystack/Flutterwave webhooks |
| `WhatsApp` | Webhooks, logs, admin override |
| `Notifications` | FCM, SMS queue |

**Laravel Boost** (optional IDE tooling) and **nwidart/laravel-modules** (optional physical modules) are compatible with this layout; business logic stays in Services/Actions, not controllers.

## Commands

```bash
cp .env.example .env && php artisan key:generate
php artisan serve
php artisan test
```

## Next steps (Phase 1)

1. Publish Sanctum migrations: `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`
2. Add packages from `PHASE_1_FOUNDATION.md` (Spatie permission, activitylog, phone validation, etc.)
3. Replace default migrations with schema from `02_DATABASE_DESIGN.md`
4. Version API: `routes/api.php` prefix `v1`
5. When ready for admin: `composer require inertiajs/inertia-laravel` + `php artisan breeze:install react` (or manual Vite React setup)
