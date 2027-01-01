# NOTELF V2 — Deployment Guide

Audience: operator/developer deploying NOTELF V2 to a production or staging environment.  
Stack: Laravel 13 (`^13.17`), PHP `^8.3`, Inertia.js (Laravel ^3.8 / Vue ^3.12), Vue 3 (`^3.5`), Vite 8, Tailwind CSS 4, MariaDB/MySQL (project tested locally with MariaDB 11.4.14).

This guide is based on the actual repository configuration. It does not assume a specific hosting provider, control panel, or web server; adapt paths/commands to your environment. Commands are run from the application root unless noted.

> Production deployment was **not** executed during Phase 9. Treat this as a runbook to apply and validate in your target environment. For the audit findings behind these requirements, see `docs/phase-5/phase-9-final-stabilization-report.md`.

---

## 1. Deployment Overview

Deployment consists of:

1. Server prerequisites (PHP extensions, database, web server document root `public/`).
2. Application files (Git checkout or release artifact) with `.env` configured in the environment (never committed).
3. Composer production dependencies and Vite production assets.
4. Database migrations.
5. Writable `storage/` and `bootstrap/cache/`.
6. Laravel production caches.
7. HTTPS, permissions, backup, monitoring, and smoke tests.

The application has **no API routes** and **no queued jobs/events/scheduled commands** in the current code. Therefore no queue worker or cron scheduler is required for current features; password reset mail is sent synchronously by the request using the configured mailer. If you add queued jobs/events or scheduled commands later, see Section 11.

---

## 2. Server Requirements

### PHP

- PHP `^8.3` (local verification used PHP 8.5.5).
- Required extensions (typical Laravel + MariaDB + uploads):
  - `pdo_mysql` (for MariaDB/MySQL), `mbstring`, `openssl`, `fileinfo` (upload MIME detection), `ctype`, `tokenizer`, `xml`, `curl`, `zip`.
  - Verify `intl` if your environment uses localized date/number formatting; keep `bcmath`/`sodium` if available/required by your PHP build.
- `memory_limit`: 128M was used locally; increase if you handle large data sets or larger uploads.
- Upload limits: see Section 4 — **current PHP CLI has `upload_max_filesize=2M` while app rules/UI say 5MB**.

### Database

- MariaDB or MySQL with `utf8mb4` charset/collation (local test: MariaDB 11.4.14, `utf8mb4`).
- Dedicated database and least-privilege user (SELECT/INSERT/UPDATE/DELETE plus DDL privileges during migrations; consider separating migration user from runtime user).
- Character set and collation consistent between DB and tables created by Laravel migrations.

### Node.js (build environment only)

- Node.js + npm available during build (local verification: Node v24.16.0, npm 11.13.0).
- Node is not required at runtime once `public/build` assets are generated (unless you serve/build on the server).

### Web server

- Document root must be the `public/` directory (never the application root).
- URL rewriting to `public/index.php` for non-file routes (standard Laravel front controller).
- Deny direct web access to `.env`, `storage/`, `vendor/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`, and dotfiles.
- Enable HTTPS/TLS for all production traffic.
- Set server request body limits consistent with PHP upload limits (e.g., Nginx `client_max_body_size`).

---

## 3. Environment Configuration (`.env`)

Create `.env` in the application root on the server from `.env.example` or your secret manager. Do **not** commit `.env` (it is ignored via `.gitignore`). Generate a unique `APP_KEY` per environment.

Mandatory production values:

```dotenv
APP_NAME=NOTELF
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:<unique-key-generated-for-production>
APP_URL=https://your-domain.example

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=notelf
DB_USERNAME=notelf_app
DB_PASSWORD=<strong-password>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=true
SESSION_PATH=/
SESSION_DOMAIN=null

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=<smtp-username>
MAIL_PASSWORD=<smtp-password>
MAIL_FROM_ADDRESS=noreply@your-domain.example
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"
```

Notes and cautions:

- **`APP_KEY`:** generate with `php artisan key:generate` on a properly configured environment (or set the value manually from a secret manager). Changing `APP_KEY` later invalidates encrypted cookies/sessions and any encrypted data; treat it as persistent secret. Never reuse the local development key.
- **`APP_URL`:** must be the HTTPS public URL; used for URL generation and assets (Vite build output references `/build/assets/...`; `config/filesystems.php` public disk URL uses `APP_URL`, though app attachments use the private local disk).
- **`APP_TIMEZONE`:** not read from `.env`; `config/app.php` hardcodes `Asia/Makassar`. The dashboard/calendar/stats use `Asia/Makassar` explicitly. Do not expect per-user timezones.
- **`SESSION_SECURE_COOKIE=true`** requires HTTPS; only leave unset/false for local HTTP development. Consider `SESSION_ENCRYPT=true` for additional session payload protection (framework supports it; not required by app logic).
- **Session/cache/queue drivers:** `.env.example` defaults to `database`; keep `database` (tables exist via migrations) or switch to a shared store (e.g., Redis) if deploying multiple app nodes; if switching, configure the corresponding service/connection. All app nodes must share session/cache storage when load-balanced.
- **`FILESYSTEM_DISK=local`:** required for attachments; they are stored privately under `storage/app/private` (effective path currently `storage/app/private/private/attachments`). Do **not** switch to `public`, and do **not** expect attachments to be publicly downloadable — access is authorized through `/attachments/{id}`.
- **Mail:** production must set a real mailer (`smtp` or provider). Local `.env` uses `MAIL_MAILER=log`; password reset links are then only written to logs and not delivered. Verify sender domain/spam configuration. Note: password reset mail is sent synchronously during the request (no queue), so a slow/unavailable SMTP server can slow/fail the forgot-password request; monitor accordingly.
- **`LOG_LEVEL`:** set `warning` or `error` in production to reduce log volume and avoid logging detailed debug context. Choose `daily` (rotated via Laravel) or an external channel (`stderr`/`syslog`) suited to your infrastructure. Ensure log directory is writable and monitored/rotation configured.
- **Broadcasting/AWS/Vite vars:** no broadcasting or S3 usage in current code; AWS vars can remain empty. `VITE_APP_NAME` is optional build-time variable only (if used by frontend; app currently hardcodes its titles).
- **Database:** set `DB_CONNECTION=mariadb` (or `mysql`), host/port/database/user/password to your provisioned values. `.env.example` defaults to SQLite for local scaffolds; do not assume SQLite in production. SQLite is used by automated tests in-memory.
- After any `.env` change on a server that has cached config, rebuild or clear config cache (see Section 8).

---

## 4. PHP / Web Server Upload Limits

Current application layer:

- Validated MIME types for task/note attachments: `jpg, jpeg, png, webp, pdf`.
- Validation `max:5120` (5 MB) and UI advertises 5 MB.

Current local PHP CLI observed:

- `upload_max_filesize = 2M`
- `post_max_size = 8M`
- `memory_limit = 128M`
- `max_file_uploads = 20`

**Important:** with `upload_max_filesize=2M`, uploads larger than 2 MB will not reach Laravel validation correctly even though the app allows up to 5 MB. Before production:

- Recommended alignment for 5 MB app limit:
  - `upload_max_filesize = 8M`
  - `post_max_size = 12M` (must be larger than `upload_max_filesize`)
  - Set the web server's request body limit to at least the same value.
  - Ensure the same php.ini values apply to the production SAPI (PHP-FPM/Apache module), not just CLI (`php -i` / `php --ini`).
- Alternative: change the Laravel validation rule and frontend text to `2 MB` (`max:2048`) if hosting cannot allow larger uploads.
- After applying changes, test real uploads near the limit (e.g., 4–5 MB PDF/image) on the target environment, including success and proper rejection of disallowed types. Phase 9 did **not** verify a real >2 MB upload.

---

## 5. Build & Installation Steps

Run these on the deployment target/build host (adjust user/permissions as needed):

```bash
# 1. Get the release code into the application directory (example: git or artifact extraction)
#    Ensure .env is present/configured and not committed.

# 2. Install PHP dependencies for production
composer install --no-dev --optimize-autoloader

# 3. Configure environment
#    - Copy .env.example to .env if not already provided by secret management
#    - Set production values (Section 3)
php artisan key:generate   # only if APP_KEY is not already set; otherwise skip

# 4. Build frontend assets (Node required during build)
npm ci
npm run build

# 5. Create database schema (after verifying DB connectivity and taking a backup if updating)
php artisan migrate --force

# 6. Verify storage permissions (Section 6)
# 7. Cache Laravel configuration/routes/views for production (Section 8)
php artisan optimize

# 8. (If needed) empty/clear old caches that shouldn't persist
# php artisan optimize:clear  # use before rebuilding caches if deploying a new release
```

Notes:

- `public/build` is generated by `npm run build` and is gitignored (`.gitignore` includes `/public/build`). Always build assets during deployment or ship the built directory from CI; do not rely on it being present in the repository.
- `npm ci` uses `package-lock.json` for reproducible installs.
- `composer install --no-dev` excludes development tools/tests; use the same PHP version/extensions as runtime.
- Do **not** run `composer run dev` / `php artisan dev` / `npm run dev` in production; those are local development helpers.
- Do **not** run `php artisan migrate:fresh`, `migrate:reset`, `db:wipe`, or seeders (`db:seed`, `DatabaseSeeder`) in production. `DatabaseSeeder` creates a known test user (`test@example.com`) and is for local/dev only.
- If deploying an update, take a DB+file backup before migrations, review new migrations, and rebuild caches/assets. Avoid serving mixed old/new assets during rollout (release directory/symlink switch or maintenance mode).

---

## 6. Storage & Permissions

The application writes to:

- `storage/app/private/` — private attachments (effective path currently `storage/app/private/private/attachments` because `config/filesystems.php` local disk root is `storage_path('app/private')` and `AttachmentStorageService` uses relative path `private/attachments`).
- `storage/framework/` (cache, sessions, views, testing if used).
- `storage/logs/` — `laravel.log` (or configured channel).
- `bootstrap/cache/` — Laravel package/config/route caches.

Required:

- Web server/PHP user must have read/write permissions on `storage/` and `bootstrap/cache/` (e.g., `chown -R <web-user>:<web-group> storage bootstrap/cache` and `chmod -R ug+rwX storage bootstrap/cache`, adapted to your server policy).
- `storage/app/private` must be writable by PHP and must **not** be exposed by the web server. It is outside `public/`; do not proxy it publicly.
- **`php artisan storage:link` is NOT required** for current functionality. Attachments use the private `local` disk and are served only via the authenticated `GET /attachments/{attachment}` route. The `public/storage` symlink is absent and unused.
- If using S3 or another disk later, set disk/credentials accordingly and migrate existing files; current code and tests assume `Storage::disk('local')`.
- Back up `storage/app/private/` together with the database (see Section 12).

---

## 7. Web Server Configuration (Generic Guidance)

Because hosting varies, apply the equivalent of these rules on your web server/reverse proxy:

- Serve application with document root set to `<app-root>/public`.
- Route all non-file requests to `public/index.php` (standard Laravel rewrite rule).
- Ensure static files under `public/build/` are served directly with appropriate caching headers (hashed filenames support long cache lifetimes; `manifest.json` can be shorter).
- Block direct HTTP access to the application root directories and sensitive files (`.env`, `composer.json`, `composer.lock`, `package.json`, `vite.config.js`, `storage/`, `vendor/`, `database/`, `routes/`, `tests/`, `.git/`).
- Disable directory listing.
- Pass the `HTTPS`/client IP/proxy headers appropriately. If TLS terminates at a reverse proxy/load balancer, configure Laravel trusted proxies for that proxy so `url()`/redirects/session secure-cookie behavior see HTTPS correctly (verify with a real request in the target environment; `trustProxies` is not hardcoded in `bootstrap/app.php`).
- Configure `client_max_body_size` (Nginx) or equivalent to match `post_max_size` (recommended ≥12M with the 8M/12M PHP recommendation).
- Set reasonable timeouts and log web server errors separately from Laravel logs.
- Enable HTTPS with valid certificates and redirect HTTP→HTTPS.
- Health endpoint: `GET /up` is configured in `bootstrap/app.php` and can be used for uptime monitoring (verify it returns 200 on your deployment; restrict or monitor according to your infra policy).

---

## 8. Production Caching & Optimizations

After `.env`, dependencies, assets, and migrations are finalized:

```bash
php artisan optimize
```

`php artisan optimize` caches configuration, events, routes, and views as applicable. You can equivalently run the explicit commands:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Operational rules:

- **Always rerun `php artisan optimize` (or `config:cache`) after modifying `.env`**; otherwise Laravel reads cached config and ignores `.env` changes. If in doubt: `php artisan optimize:clear` then rebuild.
- `config:cache` requires all config values to be serializable and `.env` to be present when building the cache; do not build config cache locally and copy it to production.
- Clear/re-gate caches in deployment scripts before building new caches to avoid stale route/view caches (`php artisan optimize:clear` is safe for caches; do not confuse with `cache:clear` data store or destructive DB commands).
- View compiled files live under `storage/framework/views`; ensure permissions remain correct.
- No `config:cache`/route cache was created in Phase 9 (local `.env` untouched); this is a deployment step.

---

## 9. Database Migration Procedure

1. Provision database/user and confirm connectivity from app server.
2. Back up existing database before any schema migration on an existing deployment.
3. Run migrations:

```bash
php artisan migrate --force
```

   - `--force` is required in production because Laravel otherwise prompts.
   - Migrations create core Laravel tables (users, password reset tokens, sessions, cache/locks, jobs/failed jobs) plus app tables (`courses`, `schedules`, `tasks`, `notes`, `attachments`, `task_progress_logs`, `course_id` relations, progress fields).
   - Foreign keys: user-owned rows cascade on user delete; `course_id` on schedules/tasks/notes is `nullOnDelete` preserving `course_name` snapshot; `task_progress_logs` cascade on task/user delete; attachments are polymorphic.

4. Verify migration status:

```bash
php artisan migrate:status
```

5. Do not run `db:seed`/`DatabaseSeeder` in production. Create real users through the app's registration flow or an intentional admin process.

6. Rolling back:
   - `php artisan migrate:rollback` exists but may drop columns/tables and lose data; use only with backup and explicit plan. Prefer forward fixes / restore from backup for production incidents.
   - Application code rollback must match schema; deploy code and migrations together with a tested rollback plan.

---

## 10. Queue, Scheduler, Broadcasting

Current state (verified in audit):

- No queued jobs, listeners, or scheduled commands are registered in application code (`routes/console.php` contains only default stub; password reset notification is sent synchronously by the framework when requested).
- `QUEUE_CONNECTION=database` exists in config/`.env.example`; queue tables (`jobs`, `job_batches`, `failed_jobs`) exist via migrations for future use.
- No broadcasting usage (`BROADCAST_CONNECTION` default `log`).

Therefore:

- **No queue worker is required today.**
- **No cron/scheduler entry is required today.**

If you add queued jobs/notifications later:

- Run and supervise `php artisan queue:work` (e.g., Supervisor/systemd/container worker) and restart workers on deploys.
- If using database queue, ensure worker runs with the same DB config and monitor `failed_jobs`.
- Add cron `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` if `routes/console.php`/`bootstrap/app.php` schedule tasks are added.
- Consider switching password reset notification to queued mail if SMTP latency becomes a request-path concern.

---

## 11. Security Checklist (Production)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, real error pages (no stack traces exposed).
- [ ] Unique production `APP_KEY` stored as secret; `.env` not in git/artifacts/web root.
- [ ] HTTPS enforced; `SESSION_SECURE_COOKIE=true`; HTTP→HTTPS redirect at proxy/web server.
- [ ] `APP_URL` is exact HTTPS canonical URL (plus trusted proxy config if applicable).
- [ ] DB and SMTP credentials are strong and stored as secrets; least-privilege DB user.
- [ ] `LOG_LEVEL` not `debug`; logs monitored, rotated, not publicly accessible.
- [ ] `storage/`, `bootstrap/cache/` permissions restricted to app/web user; directory listing disabled; `.env`/storage blocked by server.
- [ ] Upload limits aligned with app and tested; file types limited by server validation (`jpg,jpeg,png,webp,pdf`) and private storage enforced.
- [ ] Session/cache drivers shared across nodes if horizontally scaled; `SESSION_ENCRYPT=true` considered.
- [ ] Login/register/forgot/reset throttles remain active (verified in code/tests); consider edge/WAF rate limits if exposed publicly.
- [ ] Backups encrypted/restricted (DB dump + `storage/app/private` + `.env` in secret store); restore tested.
- [ ] Dependency updates/audits scheduled (`composer audit`, `npm audit`); subscribe to Laravel/framework advisories.
- [ ] Remove/disable development tooling in production (`--no-dev` Composer install; no debugging packages).

---

## 12. Backup & Recovery

Back up at minimum:

1. **Database** — logical dump of the production schema/data. Example (adapt binary/credentials):

   ```bash
   mariadb-dump --single-transaction --routines --triggers \
     -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" -p "$DB_DATABASE" \
     | gzip > "backups/notelf-db-$(date +%Y%m%d-%H%M%S).sql.gz"
   ```

   (Use `mysqldump` equivalently for MySQL; avoid putting passwords in shell history; use a secured option file/credential store.)

2. **Private attachments** — archive `storage/app/private/` (includes the current `storage/app/private/private/attachments` path). Database rows and files must be backed up consistently; if a file upload occurs between DB dump and file copy, reconcile or quiesce/write-freeze during backup or accept last-write risk per policy. Keep attachment backups private (they contain user files).
3. **Configuration/secrets** — `.env` (or secret manager entries) stored securely so a restore can reconstruct `APP_KEY`; losing `APP_KEY` invalidates sessions/encrypted cookies.

Recovery outline:

- Provision empty app directory/release and matching dependencies.
- Restore `.env` and `storage/app/private` contents with correct ownership/permissions.
- Restore database dump into target DB; verify migrations status matches code (`php artisan migrate:status`).
- Run `npm run build`/ship built assets if `public/build` is not in artifact; rebuild caches (`php artisan optimize:clear`, `php artisan optimize`).
- Smoke test login, data visibility per user, attachment download, `/up`.
- Schedule automated backups with retention, monitor failures, and periodically perform a restore drill.

---

## 13. Logging & Monitoring

- Laravel log channel/path configured via `LOG_CHANNEL`/`LOG_STACK`/`LOG_LEVEL`; default single/daily writes to `storage/logs/laravel.log`. Ensure log rotation and retention; avoid exposing logs publicly.
- Monitor:
  - HTTP uptime/health check on `/up` (should return 200).
  - Web server/PHP-FPM error logs and response error rates (500/419/429 spikes).
  - Laravel error log entries (`storage/logs/laravel.log` or centralized log sink); alert on `ERROR`/`CRITICAL`.
  - Disk space for `storage/` (logs, framework caches, attachments) and backups.
  - Database availability/size/backups.
  - Mail delivery failures (since reset emails send synchronously, SMTP failures surface in logs/request errors).
- `storage/logs/laravel.log` in local development currently contains historical entries and local mail logs; do not copy local logs to production.
- No APM/error-tracking integration is configured; add your platform's monitoring or Sentry-compatible handler if required.

---

## 14. Post-Deploy Smoke Test Checklist

Run on the deployed HTTPS URL after deployment and caching:

1. `GET /up` returns 200.
2. Guest visiting `/` redirects to `/login`; login/register pages load with assets (no Vite manifest errors).
3. Register a test account or log in with an existing account; logout works and session cookie is `Secure`/`HttpOnly`/`SameSite=Lax` (verify in browser dev tools).
4. Create/edit/delete a course; create schedule (verify conflict validation), task, note; check dashboard/calendar/recap/insights render real data and empty states for a fresh user.
5. Progress logging updates task progress/status (100% ↔ selesai) and persists.
6. Attachment upload:
   - Upload small allowed file (PDF/image) → stored, downloadable by owner, 403 for another user.
   - Upload near configured max size → verify actual behavior; confirm PHP/web server limits match app promise.
   - Upload disallowed type (e.g., `.php`) → rejected.
7. Password reset: request reset link for an existing account; confirm SMTP delivery; complete reset with token; log in with new password.
8. Security headers/cookies check over HTTPS; confirm `.env`/storage not web-accessible; confirm `APP_DEBUG=false` hides traces on a harmless 404.
9. Verify logs show no unexpected errors and backup job runs.

---

## 15. Update / Rollback Runbook (Summary)

For subsequent releases:

1. Back up database and `storage/app/private`.
2. Put app in maintenance mode if needed (`php artisan down` with allowed IPs/secret as appropriate).
3. Deploy new code into new release directory or overwrite carefully, preserving `.env` and `storage/app/private`.
4. `composer install --no-dev --optimize-autoloader`; `npm ci && npm run build`; `php artisan migrate --force`.
5. Fix permissions (`storage/`, `bootstrap/cache/`), clear and rebuild caches (`php artisan optimize:clear` then `php artisan optimize`).
6. Bring app up (`php artisan up`), run smoke test checklist.
7. Rollback: switch symlink/artifact to previous release (keeping compatible schema/backup) or restore DB + private files from backup if schema/data migration must be reversed; clear/rebuild config/route/view caches after switching code. Avoid `migrate:rollback` without an explicit data-loss assessment.

---

## 16. Local Development Note

For local development (not production): `.env` currently points to local MariaDB (`127.0.0.1:3307`, database `notelf_v2`) with `APP_ENV=local`, `APP_DEBUG=true`, `MAIL_MAILER=log`. Use `npm run dev` / `php artisan serve` or `composer run dev` as you prefer. Never reuse local credentials, local `APP_KEY`, or `APP_DEBUG=true` in production. Local PHP CLI upload limit (`2M`) is lower than the app's 5 MB rule; see Section 4.
