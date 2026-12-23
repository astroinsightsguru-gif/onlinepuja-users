# Laravel Upgrade Plan — OnlinePuja.live (10 → 11 → 12)

Status: planning only. No upgrade executed yet.
Written: 23 Dec 2026. Server PHP is 8.3.33 (verified via PHPUnit runtime), so the
PHP floor for both Laravel 11 (^8.2) and Laravel 12 (^8.2) is already satisfied.

## Current state (verified)
- `laravel/framework`: pinned `10.0` in composer.json (Laravel 10 line, 10.x latest patch via lockfile).
- PHP constraint: `^8.1`; production runs PHP 8.3.33.
- Laravel 10 security maintenance ended Feb 2025 — no more security patches. This is the driver for upgrading.
- Notable packages to audit before upgrading: `spatie/laravel-ignition ^2.0` (needs ^2.x latest for L11, replaced by spatie/flare-client in L12 era), LiveKit client, google/apiclient versions in lockfile.
- Large custom surface: ManagerApiController (~4,900 lines), custom manager auth middleware, Paperclip proxy endpoints, Brain/* engines, custom commands (60+ scheduled in Kernel).

## Target path (sequential, never direct 10 → 12)
1. **10 → 11** (`composer require laravel/framework:^11.0`)
   - PHP >= 8.2 ✓ (already 8.3)
   - Key breaking areas to check: bootstrap/app.php structure (new skeleton optional, old Kernel still works in 11), mail/queue/notification changes, `Str`/`Arr` deprecations, session/cache driver defaults, Vite asset handling (site mostly uses public/ assets — low risk), ignition version.
2. **11 → 12** (`composer require laravel/framework:^12.0`)
   - PHP ^8.2 ✓. Smaller delta than 10→11. Check queue/Job middleware, reflection/class changes, Eloquent cast changes.

## Execution checklist (per hop)
1. Full backup: files (rsync htdocs excluding vendor/storage caches) + `mysqldump` of `onlinepujaastro`. Store outside web root, timestamped. Tag git.
2. Baseline: `php artisan tests:run` green (14 tests, 3 classes — will grow). Record brain:doctor output.
3. Work on a staging copy first (subdomain or local clone with production-like .env pointed at a restored DB copy). Never practise on production.
4. `composer update` stepwise; fix conflicts package by package (`composer outdated` review — replace abandoned packages before framework bump amplifies problems).
5. Run full test suite + manual smoke: homepage, puja list/details, blog list/details (hreflang/canonical), daily horoscope, sitemap:generate, seo:scan, manager Google login, manager paperclip endpoints (overview/agents/issues/dispatch/agent-chat), schedule:list, brain:doctor.
6. Watch `storage/logs/laravel.log` during staging smoke for deprecation notices converted to errors.
7. Deploy in low-traffic window (late night IST): backup again immediately before, `composer install --no-dev -o` from updated lockfile, `php artisan optimize:clear` as site user, purge nginx cache, live smoke checks.
8. Rollback ready: git tag pre-upgrade, DB dump restore + lockfile restore + `composer install`. Rehearse rollback path on staging once.

## Risks specific to this codebase
- God controllers (ManagerApiController ~4,900 lines, GoogleSuiteController) — behaviour changes in routing/middleware can break manager APIs silently; smoke must include manager login + paperclip proxy calls.
- Custom auth middleware (VerifyManagerToken + RequireManagerAuthHeader) — verify attribute/session handling under new skeleton assumptions.
- Scheduled commands (35+ in Kernel) — verify `schedule:list` completeness after upgrade; a missed command registration fails silently.
- Blade `@section` names drift (canonical vs canonical_url already bit us once) — the regression suite should grow a render smoke test per major template before upgrading.

## Timeline estimate
- 10 → 11: 2–4 working days including staging fixes and smoke.
- 11 → 12: 1–2 working days.
- Do this during a low-traffic period, not during Pitru Paksha/Shivratri demand surges, and not while payment-gateway keys are still placeholders (fix revenue path first, then platform).

## Decision needed from owner
- Approve a staging subdomain/host for the exercise (production VPS has capacity; a vhost + restored DB copy is enough).
- Confirm a deploy freeze window for the production switch-over (target: under 30 minutes with rollback ready).
