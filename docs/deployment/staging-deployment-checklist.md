# NOTELF V2 — Staging Deployment Checklist

Audience: operator/developer preparing and validating a staging deployment of NOTELF V2 before any production decision.  
Scope: staging host/PHP/database setup, environment/secrets, HTTPS/cookies, SMTP, private storage, dependency/build, migrations, caches, health checks, functional/security smoke tests, backup verification, rollback, and sign-off.

> **Phase 11 status: no staging environment exists yet and no deployment was performed.** This checklist is prepared from repository inspection and Phase 11 local verification only. Do not mark staging as passed by copying local results into the staging column: each item must be executed on the authorized staging host.

---

## 1. Status key

| Tag | Meaning |
|---|---|
| **LOCALLY VERIFIED** | Executed in the local repository/workspace during Phase 11, with evidence in `docs/phase-5/phase-11-production-readiness-remediation-report.md`. |
| **DOCUMENTED ONLY** | Procedure/command is documented but has not been executed against staging/production in Phase 11. |
| **REQUIRES STAGING** | Must be executed in an authorized staging environment; cannot be proven locally. |
| **REQUIRES PRODUCTION AUTHORIZATION** | Must not be performed until explicit production approval/change window; not part of staging setup alone. |

Local Phase 11 verification summary (details in the Phase 11 report):

- **LOCALLY VERIFIED:** application tests (including attachment storage/validation and password-reset notification flow), production Vite build, Pint style check, Composer/npm production dependency audits, actual PHP CLI built-in-server upload harness with default `2M` vs per-command `8M/12M` overrides using real multipart uploads and Laravel validation. No production/staging database or SMTP was used.
- **DOCUMENTED ONLY / REQUIRES STAGING:** real web-server/PHP-FPM/Apache staging serving, MariaDB migration/restore, real SMTP delivery, HTTPS/cookie verification, backup job/restore drill, authorized browser smoke tests.

---

## 2. Preconditions and ownership

- [ ] Named staging owner/operator and a change window are recorded. — **REQUIRES STAGING**
- [ ] Staging host/domain and DNS are authorized; staging is isolated from production data and production credentials. — **REQUIRES STAGING**
- [ ] Staging uses synthetic/test accounts and test data, not a copy of production personal data unless approved and protected. — **REQUIRES STAGING**
- [ ] Required secrets (DB, SMTP, `APP_KEY`, backup/encryption keys) are available through an approved secret store; none are pasted into tickets/chat/docs. — **REQUIRES STAGING**
- [ ] Local evidence is understood and not confused with staging: PHP CLI is 8.5.5 with 2M/8M limits; Phase 13 verified an isolated loopback Apache QA vhost on PHP 8.5.5 with 8M/12M limits; local MariaDB connectivity was verified. Production/staging remain unverified. - **LOCALLY VERIFIED**

---

## 3. Hosting and PHP requirements

- [ ] Document root points to `<app-root>/public`, never the repository root. Directory listing disabled; `.env`, `storage/`, `vendor/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`, `.git/` blocked from direct HTTP access. — **REQUIRES STAGING**
- [ ] Web server rewrites non-file requests to `public/index.php` and serves `public/build/` assets directly with appropriate caching. — **REQUIRES STAGING**
- [ ] PHP runtime is **`^8.3`** (local verification used 8.5.5; `composer.json` requires `^8.3`). Confirm the web-server SAPI version with a `phpinfo()` probe/`php -v` or SAPI-specific check, not only CLI. — **REQUIRES STAGING**
- [ ] Required PHP extensions are enabled in the web SAPI: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `tokenizer`, `xml`, `curl`, `zip` (verify any additional extensions your host requires). — **REQUIRES STAGING**
- [ ] Locate both PHP configurations: CLI (`php --ini`) and the web-server SAPI (`phpinfo()`/PHP-FPM pool/Apache module `PHPIniDir`). Confirm the exact php.ini paths and restart/reload requirements before editing; do not change global PHP/Laragon config without owner approval. — **REQUIRES STAGING**
- [ ] Align upload limits for the intended application limit:
  - Default application limit 5 MB (`ATTACHMENT_MAX_SIZE_KB=5120`, `max:5120` KB, UI label 5 MB): set `upload_max_filesize = 8M`, `post_max_size = 12M`.
  - Web server request body limit at least 12M (e.g. Nginx `client_max_body_size 12m;` or Apache/FPM equivalent).
  - Apply to the actual web SAPI and restart/reload PHP-FPM/Apache/web server; verify the SAPI reports the new values. — **REQUIRES STAGING**
- [ ] If staging cannot support 5 MB, set `ATTACHMENT_MAX_SIZE_KB=2048` in staging `.env` (and rebuild config cache) so validation and UI both show/enforce 2 MB; still align PHP/web-server limits above 2 MB. — **REQUIRES STAGING**
- [ ] `memory_limit` sufficient for Laravel/Vite build and uploads (local observed 128M; increase if needed); `max_file_uploads` at least 1. — **REQUIRES STAGING**
- [ ] Node.js/npm available in build environment only (local verified Node v24.16.0, npm 11.13.0); runtime does not require Node if assets are built. — **REQUIRES STAGING**

Local audit evidence (not staging validation): PHP CLI 8.5.5 uses `upload_max_filesize=2M`, `post_max_size=8M`, `memory_limit=128M`. Phase 13 separately verified a loopback-only Apache QA vhost on PHP 8.5.5 FastCGI with 8M/12M limits and isolated database/storage. Global PHP/Laragon configuration was not modified; production/staging SAPI and upload limits remain to be verified independently. - **LOCALLY VERIFIED**

---

## 4. Database provisioning

- [ ] Provision a **new, isolated staging database** with `utf8mb4` charset/collation; do not point staging at the local development DB, a production DB, or a test DB shared with another environment. — **REQUIRES STAGING**
- [ ] Create a dedicated least-privilege staging DB user; grant DML/DDL as needed for migrations; avoid using `root` in app runtime. Record migration vs runtime credential split if required by policy. — **REQUIRES STAGING**
- [ ] Verify TCP connectivity and credentials from the staging app host; confirm `DB_CONNECTION=mariadb` (or `mysql`), `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` are set only in staging secrets/environment. — **REQUIRES STAGING**
- [ ] Confirm MariaDB/MySQL server version and matching client tools (`mariadb-dump`/`mysqldump`, `mariadb`) are available on the staging host. Local MariaDB 11.4.14 connectivity was verified, but no backup/restore was executed. — **LOCALLY VERIFIED (connectivity only)**
- [ ] Do **not** run `migrate:fresh`, `migrate:reset`, `db:wipe`, or `DatabaseSeeder` in staging; the seeder creates a known dummy user and is dev-only. — **REQUIRES STAGING**
- [ ] Take/confirm a baseline staging backup before the first migration run (empty DB backup procedure still documented in `docs/deployment/backup-and-restore.md`). — **REQUIRES STAGING**

---

## 5. Environment configuration (`.env` on staging)

Create staging `.env` from `.env.example` or secret injection. Never commit it. Required staging values (placeholders only):

```dotenv
APP_NAME=NOTELF
APP_ENV=staging
APP_DEBUG=false
APP_KEY=base64:<unique-staging-key>
APP_URL=https://<staging-host>

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=<staging-db-host>
DB_PORT=3306
DB_DATABASE=<staging-db-name>
DB_USERNAME=<staging-db-user>
DB_PASSWORD=<staging-db-password>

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
MAIL_SCHEME=smtps
MAIL_HOST=<smtp-host>
MAIL_PORT=465
MAIL_USERNAME=<smtp-username>
MAIL_PASSWORD=<smtp-password>
MAIL_FROM_ADDRESS=<verified-sender@your-domain.example>
MAIL_FROM_NAME="${APP_NAME}"

# Keep application limit consistent with staging PHP/web-server limits.
# Default is 5120 (5 MB). If staging cannot support 5 MB, set 2048 (2 MB) consistently.
ATTACHMENT_MAX_SIZE_KB=5120
```

- [ ] `.env` is untracked, readable only by the deployment/PHP user, and not inside the web root; no real credentials are in Git/docs. — **REQUIRES STAGING**
- [ ] `APP_ENV=staging` and `APP_DEBUG=false` confirmed; production must use `APP_ENV=production` (separate decision/authorization). — **REQUIRES STAGING**
- [ ] `APP_URL` is the exact HTTPS staging URL; password-reset links and generated URLs use this host. — **REQUIRES STAGING**
- [ ] `APP_TIMEZONE` is not read from `.env`; application timezone is hardcoded `Asia/Makassar` in `config/app.php`. Confirm this is acceptable for staging tests. — **LOCALLY VERIFIED (code inspection)**
- [ ] `LOG_LEVEL` is not `debug`; logs are rotated/monitored; `storage/logs` is not web-accessible. — **REQUIRES STAGING**
- [ ] Session/cache/queue configuration matches the chosen staging topology. Current app has no queued jobs/scheduler, but database-backed session/cache tables must exist via migrations. If multiple app nodes are used, all nodes share session/cache stores. — **REQUIRES STAGING**
- [ ] `FILESYSTEM_DISK=local` remains set; do not switch to `public`; attachments are served through the authenticated `/attachments/{id}` route. — **LOCALLY VERIFIED (config/test) / REQUIRES STAGING (runtime)**
- [ ] After any `.env` change, rebuild config cache (Section 12). — **REQUIRES STAGING**

---

## 6. Application key handling

- [ ] Generate a **new unique staging `APP_KEY`** (`php artisan key:generate`) on the staging environment; never reuse local or production keys. — **REQUIRES STAGING**
- [ ] Store the staging `APP_KEY` in the secret manager and a protected recovery location; without the same key, existing sessions/encrypted payloads are invalid after restore/rotation. — **REQUIRES STAGING**
- [ ] Do not run `key:generate` again after staging data/users exist unless intentionally invalidating sessions/encrypted state; rotate with a planned change. — **REQUIRES STAGING**
- [ ] Confirm `APP_KEY` is not printed in logs, deployment output, or screenshots. — **REQUIRES STAGING**

---

## 7. HTTPS, cookies, and proxy handling

- [ ] A valid TLS certificate is installed for the staging hostname; HTTP redirects to HTTPS; no mixed-content assets (the app builds `/build/assets/...`; external Google Fonts links in the Blade layout must be checked/allowed). — **REQUIRES STAGING**
- [ ] `SESSION_SECURE_COOKIE=true`; session cookie observed in browser dev tools as `Secure`, `HttpOnly`, `SameSite=Lax`. — **REQUIRES STAGING**
- [ ] Cookie is sent to the staging domain/path as expected; `SESSION_DOMAIN` left `null` unless subdomain sharing is intentional. HTTP-only is enabled by default (`SESSION_HTTP_ONLY` default true); `SESSION_ENCRYPT=true` is optional hardening and not required by current app logic. — **REQUIRES STAGING**
- [ ] If TLS terminates at a reverse proxy/load balancer, configure trusted proxies in the app/deployment (not hardcoded in `bootstrap/app.php` by default) so redirects/session secure-cookie detection see HTTPS correctly; test with real requests. — **REQUIRES STAGING**
- [ ] Verify HTTPS redirect, HSTS/security headers and no directory listing per hosting policy; check `/up` and a harmless 404 with `APP_DEBUG=false` to confirm no stack trace/debug output. — **REQUIRES STAGING**

---

## 8. Sensitive credentials handling

- [ ] DB and SMTP credentials are stored in secret manager/injected environment; not in `docs/`, `README`, `.env.example`, Git history, or command history. — **REQUIRES STAGING**
- [ ] Use dedicated staging credentials (not production or local); rotate after any exposure. — **REQUIRES STAGING**
- [ ] `bootstrap/cache/config.php` (when config cached) is protected like a secret because it contains config values including credentials; not committed or web-accessible. — **REQUIRES STAGING**
- [ ] Local logs containing reset links (`MAIL_MAILER=log`) are not copied to staging; logs in staging contain no plaintext passwords/reset links. — **REQUIRES STAGING**

---

## 9. SMTP configuration and staging validation

Follow `docs/deployment/smtp-configuration.md` for full variable, TLS, failure, and troubleshooting guidance.

- [ ] Staging `MAIL_MAILER=smtp` (not `log`/`array`); provider host/port/scheme/credentials/sender configured via staging secrets. Use implicit TLS (`smtps`/465) or provider-enforced STARTTLS (`smtp`/587); leave certificate verification enabled. — **REQUIRES STAGING**
- [ ] DNS/domain alignment checked with provider: SPF/DKIM/DMARC and authorized sender domain configured; test mailbox authorized for staging. — **REQUIRES STAGING**
- [ ] Request a password reset for a controlled staging test account; confirm delivery at the provider and inbox, link host equals staging HTTPS URL, token completes reset, new password logs in, old password fails, and link cannot be reused. — **REQUIRES STAGING**
- [ ] Test unknown-email and expired/invalid token behavior; confirm generic response and route throttles (5/min) remain active. — **REQUIRES STAGING**
- [ ] Verify a failure path (e.g., wrong host in an isolated maintenance window or provider outage simulation) logs an error and does not falsely claim success; remember mail is sent synchronously so failure can produce a 500 with `APP_DEBUG=false`. Restore correct staging config afterwards. — **REQUIRES STAGING**
- [ ] Do not send real email from local development or without explicit authorization. Phase 11 sent none. — **LOCALLY VERIFIED (no email sent; Notification::fake test passed)**

---

## 10. Private storage permissions

- [ ] `storage/` and `bootstrap/cache/` writable by the staging PHP/web user; `storage/framework` and `storage/logs` exist and are writable. Adjust ownership/modes per server policy (e.g. `chown -R <web-user>:<web-group> storage bootstrap/cache`, `chmod -R ug+rwX storage bootstrap/cache`). — **REQUIRES STAGING**
- [ ] `storage/app/private/` exists and is outside `public/`; do not run `php artisan storage:link` for private attachments and do not expose it via web server alias/proxy. — **REQUIRES STAGING**
- [ ] Canonical uploads write to `storage/app/private/attachments/`; verify a newly uploaded staging file appears there (not under `public/`). Legacy `storage/app/private/private/attachments/` may contain pre-Phase-11 files, if any are imported; both paths remain readable/deletable via `AttachmentStorageService`. — **LOCALLY VERIFIED (automated tests with fake local disk) / REQUIRES STAGING (real filesystem)**
- [ ] Permissions restrict private files to the app user; backup/restore preserves them (see `docs/deployment/backup-and-restore.md`). — **REQUIRES STAGING**

---

## 11. Composer installation

Run from the staging application root (validate commands on staging; Phase 11 did not run a staging install):

```bash
composer install --no-dev --optimize-autoloader
```

- [ ] Verify Composer/PHP version and `composer.json`/`composer.lock` match the release; do not upgrade Laravel/PHP/Vue/dependencies as part of staging prep. — **DOCUMENTED ONLY / REQUIRES STAGING**
- [ ] Confirm `vendor/` is generated with production dependencies (`--no-dev`) for the staging runtime; do not copy a local `vendor/` blindly across OS/PHP versions. — **DOCUMENTED ONLY**
- [ ] Run `composer audit --no-dev` on the staging/deploy environment or CI as part of release checks. — **LOCALLY VERIFIED** (final result recorded in Phase 11 report; re-run on staging/CI as needed)
- [ ] Ensure `.env` is already present/configured (or injected) before `php artisan` commands that need it. — **REQUIRES STAGING**

---

## 12. Frontend build

```bash
npm ci
npm run build
```

- [ ] Build on the staging build host or CI with the release Node/npm toolchain; verify `public/build/manifest.json` and hashed assets exist and are served by the web server. — **LOCALLY VERIFIED (local build) / REQUIRES STAGING (serving)**
- [ ] Do not run `php artisan test` concurrently with `npm run build` (Vite build clears `public/build` temporarily). — **LOCALLY VERIFIED (guideline)**
- [ ] Confirm `public/build` is deployed or built on staging; it is gitignored and not in Git. — **REQUIRES STAGING**
- [ ] Verify pages load without Vite manifest errors over HTTPS; check browser console/network for 404 asset requests. — **REQUIRES STAGING**

### Database migrations

- [ ] Take/confirm a staging DB backup before migrating an existing staging schema. — **REQUIRES STAGING**
- [ ] Run:
  ```bash
  php artisan migrate --force
  php artisan migrate:status
  ```
  Confirm all migrations ran and no pending migrations remain. Migrations create framework tables (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) plus app tables (`courses`, `schedules`, `tasks`, `notes`, `attachments`, `task_progress_logs`, `course_id` relationships, progress columns). — **REQUIRES STAGING**
- [ ] Do not run `migrate:fresh`, `migrate:reset`, `db:wipe`, or `db:seed` on staging. — **REQUIRES STAGING**
- [ ] Note: automated tests use SQLite `:memory:` via `phpunit.xml`; a MariaDB test run requires a separate `notelf_v2_test` DB per `phpunit.mariadb.xml` and was not executed in Phase 11 (local MariaDB unavailable). Staging migration verification on MariaDB is still required. — **LOCALLY VERIFIED (tests ran on SQLite) / REQUIRES STAGING (MariaDB migration)**

---

## 13. Laravel caches

After final `.env`, dependencies, and migrations are in place:

```bash
php artisan optimize:clear
php artisan optimize
```

- [ ] `optimize` succeeds and builds config/route/view caches for staging; `optimize:clear` before rebuilding on updates; config cache rebuilt after any `.env` change. — **DOCUMENTED ONLY / REQUIRES STAGING** (Phase 11 verified the command exists via `--help`, did not run caching on staging)
- [ ] `bootstrap/cache/` and `storage/framework/views/` are writable by the PHP user; caches do not contain secrets exposed via web. — **REQUIRES STAGING**
- [ ] Never copy local `bootstrap/cache/*.php` caches to staging; build caches on the target environment. — **REQUIRES STAGING**
- [ ] No queue worker or cron scheduler is required by current app code (no queued jobs/events/scheduled commands; password reset mail is synchronous). Re-evaluate if queued features are added. — **LOCALLY VERIFIED (code inspection)**

---

## 14. Health checks

- [ ] `GET https://<staging-host>/up` returns HTTP 200 with a clean response (`/up` is configured in `bootstrap/app.php`). — **REQUIRES STAGING** (route configuration locally verified in code; Phase 11 did not run a staging HTTP probe)
- [ ] Web server/PHP-FPM error logs, Laravel log (`storage/logs/laravel.log` or configured daily channel), DB connectivity, disk space, and mail failures are monitored/accessible to operators without exposing them publicly. — **REQUIRES STAGING**
- [ ] Confirm `APP_DEBUG=false` on a harmless 404/500 test page: no stack trace, environment variables, or credentials shown. — **REQUIRES STAGING**

---

## 15. Authentication tests (staging)

- [ ] Guest visiting `/`, `/schedules`, `/tasks`, `/notes` redirects to `/login`. — **LOCALLY VERIFIED (automated tests) / REQUIRES STAGING (browser/HTTPS)**
- [ ] Register a new staging test account (password confirmation/min 8 chars); login succeeds; session cookie is `Secure`/`HttpOnly`/`SameSite=Lax`; logout redirects to login and invalidates session. — **REQUIRES STAGING** (automated register/login/logout tests verified locally)
- [ ] Login failure throttling: repeated failed attempts for the same email+IP are limited (5 failures/60 seconds per app logic); error message is clear. — **LOCALLY VERIFIED (automated rate-limit tests) / REQUIRES STAGING (real IP/proxy behavior)**
- [ ] Register/forgot-password/reset-password route throttles return 429 after configured limits (10/min, 5/min, 5/min respectively). — **LOCALLY VERIFIED (automated throttle tests for auth endpoints) / REQUIRES STAGING**
- [ ] Profile update (name/email uniqueness) and password change (current password required, confirmation, min 8 chars) work; old password fails after change. Document that changing/resetting password does not invalidate other active sessions/devices (known limitation). — **REQUIRES STAGING**
- [ ] CSRF protection is active for state-changing web requests in production/staging (forms submit through Inertia/Laravel web middleware with CSRF token; do not disable `VerifyCsrfToken`). — **LOCALLY VERIFIED (framework web middleware present in routes) / REQUIRES STAGING (browser check)**
- [ ] Access control: unauthenticated `GET /attachments/{id}` redirects to login; user B gets 403/404 on user A's course/schedule/task/note/attachment IDs; direct object URL manipulation does not bypass policy. — **LOCALLY VERIFIED (automated IDOR/ownership tests including attachment 403) / REQUIRES STAGING**

---

## 16. CRUD and functional smoke tests (staging)

Using a fresh staging account and a second account for isolation checks:

- [ ] Dashboard loads with empty states for a new user; greeting, counts, calendar/recap/insights render without errors. — **LOCALLY VERIFIED (feature tests) / REQUIRES STAGING**
- [ ] Courses: create, view detail, edit/rename (snapshots sync), delete (related schedules/tasks/notes keep data with `course_id` null), unique course name per user enforced. — **REQUIRES STAGING**
- [ ] Schedules: create/edit/delete; day/time validation (`end_time` after `start_time`); overlapping schedule conflict rejected; course selection limited to own courses. — **LOCALLY VERIFIED (automated tests) / REQUIRES STAGING**
- [ ] Tasks: create/edit/delete; progress/status invariant (100% ⇔ selesai; completed_at); toggle status; filters/search/sort; course ownership; deadline validation. — **LOCALLY VERIFIED (automated tests) / REQUIRES STAGING**
- [ ] Task progress logs: add log with date not in future; progress updates task status; log appears in timeline; authorization prevents other users from logging on another user's task. — **REQUIRES STAGING**
- [ ] Notes: create/edit/delete; search/filter; note date preserved on edit; course ownership; content length limits. — **REQUIRES STAGING**
- [ ] Calendar, Monthly Recap, Insights load for months with and without data and respect `Asia/Makassar`; user data isolation verified. — **LOCALLY VERIFIED (automated tests) / REQUIRES STAGING**
- [ ] Profile update/password change and logout tested; data persists after reload. — **REQUIRES STAGING**

---

## 17. Attachment tests (staging)

- [ ] Upload a small valid allowed file (PNG/JPG/WEBP/PDF) from a task and a note; succeeds; stored under `storage/app/private/attachments/` with UUID name; database attachment row links to owner/task/note; original filename preserved for download. — **LOCALLY VERIFIED (automated storage tests) / REQUIRES STAGING (real SAPI/filesystem)**
- [ ] Owner downloads attachment: HTTP 200 with `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`; file content matches; no public URL works without authentication. — **LOCALLY VERIFIED (automated owner download/nosniff) / REQUIRES STAGING**
- [ ] Second user cannot access another user's attachment (403/404); cannot delete it. Unauthorized delete does not remove file/DB row. — **LOCALLY VERIFIED (automated) / REQUIRES STAGING**
- [ ] Upload near/at the configured limit (5 MB = 5,242,880 bytes, or the lower configured staging limit): succeeds with staging PHP/web-server limits aligned. Confirm actual size, storage, and validation message consistency. - **LOCALLY VERIFIED on the isolated Phase 13 Apache QA vhost with a real 5,242,880-byte file; REQUIRES STAGING**
- [ ] Upload one byte above the configured limit: rejected with the configured Indonesian message (`Ukuran lampiran maksimal ...`), no attachment row/file created. — **LOCALLY VERIFIED (actual harness + automated validation) / REQUIRES STAGING**
- [ ] Upload unsupported type (e.g., `.php`, `.txt`, `.html`): rejected with type message; no file/row created. — **LOCALLY VERIFIED (harness + automated tests) / REQUIRES STAGING**
- [ ] Upload empty file: rejected with empty-file/type validation message; no file/row created. — **LOCALLY VERIFIED (harness + automated tests) / REQUIRES STAGING**
- [ ] PHP-level upload rejection (e.g., file exceeding `upload_max_filesize` while under `post_max_size`) produces an understandable error (custom `attachment.uploaded` message); exceeding `post_max_size` may cause PHP/web server to reject/empty the request before Laravel sees it — verify actual staging behavior and document the chosen limits. — **LOCALLY VERIFIED (PHP harness default 2M returns upload error 1; automated test simulates `UPLOAD_ERR_INI_SIZE`; >post_max_size returns no file) / REQUIRES STAGING**
- [ ] Legacy attachment compatibility: if staging has legacy files under `storage/app/private/private/attachments/`, owner can still download them; delete removes only that attachment's file and leaves unrelated files intact. — **LOCALLY VERIFIED (automated legacy fallback/scoped deletion) / REQUIRES STAGING if legacy files exist**
- [ ] File deletion via task/note deletion removes associated attachment DB rows/files without deleting unrelated files. — **LOCALLY VERIFIED (automated) / REQUIRES STAGING**

**Local upload evidence:** PHP CLI 8.5.5 remains at `upload_max_filesize=2M` and `post_max_size=8M`, so its default SAPI cannot accept a 5 MB upload. Phase 13 independently verified the upload boundary through an isolated loopback Apache QA vhost on PHP 8.5.5 FastCGI with 8M/12M limits. Neither result establishes staging or production support.

---

## 18. Password reset email test

- [ ] Follow `docs/deployment/smtp-configuration.md`; configure staging SMTP credentials/tls/sender; rebuild config cache. — **REQUIRES STAGING**
- [ ] Request reset for an authorized staging account test mailbox; confirm actual delivery, link host is staging HTTPS URL, reset works once, login with new password works, old password fails, token expiry/throttle behavior verified. — **REQUIRES STAGING**
- [ ] Unknown email returns the generic success message; invalid/expired token rejected; rate limits return 429; SMTP failure path logged/generic error with `APP_DEBUG=false` and no secret leakage. — **LOCALLY VERIFIED (notification/reset flow with `Notification::fake()`; validation/throttle tests) / REQUIRES STAGING (real SMTP and failure path)**
- [ ] Confirm staging logs do not contain reset links from log mailer (staging should use real SMTP). — **REQUIRES STAGING**

---

## 19. Backup verification

Follow `docs/deployment/backup-and-restore.md`.

- [ ] Verify a staging database backup can be created (with consistent/quiesced procedure) and checksum-verified; confirm backup location is outside web root and access-restricted/encrypted. — **DOCUMENTED ONLY / REQUIRES STAGING**
- [ ] Verify a private attachment archive includes canonical `attachments/` and legacy `private/attachments/` if present; compare DB attachment rows/counts with physical files; record manifest. — **DOCUMENTED ONLY / REQUIRES STAGING**
- [ ] Perform an isolated restore drill into a separate QA database + isolated storage directory; verify `migrate:status`, counts, post-restore smoke tests (login, ownership, attachment download, upload, `/up`). Do not restore over staging/production or development DB. — **DOCUMENTED ONLY / REQUIRES STAGING**
- [ ] Confirm backup retention, offsite/encryption, monitoring/alerts, and agreed RPO/RTO targets with the owner; schedule periodic restore drills. — **DOCUMENTED ONLY / REQUIRES STAGING/PRODUCTION AUTHORIZATION**

---

## 20. Rollback procedure

- [ ] Before deployment, record previous release artifact/commit and database migration state; ensure DB + `storage/app/private` backups are verified. — **REQUIRES STAGING**
- [ ] If staging deployment fails, switch web server/docroot/release symlink back to the previous release, restore matching assets (`public/build`), clear and rebuild caches (`php artisan optimize:clear && php artisan optimize`), and verify compatibility between previous code and current schema. — **DOCUMENTED ONLY / REQUIRES STAGING**
- [ ] Do not run `php artisan migrate:rollback` or restore a DB over live data without an explicit data-loss assessment and authorization; prefer forward fix or restoring into a fresh target and switching with incident owner approval. — **DOCUMENTED ONLY / REQUIRES STAGING/PRODUCTION AUTHORIZATION**
- [ ] If rollback involves restored data/files, follow `docs/deployment/backup-and-restore.md` and rerun the smoke tests. — **DOCUMENTED ONLY / REQUIRES STAGING**
- [ ] After rollback, verify `/up`, login, core CRUD, attachment owner access, and logs. — **REQUIRES STAGING**

---

## 21. Go/No-Go sign-off

Staging is acceptable only when all **REQUIRES STAGING** items above have recorded evidence and no **LOCALLY VERIFIED** claim is being used as a substitute for staging verification. Production deployment additionally requires explicit **production authorization** and completion of production-specific steps (production secrets, DNS/HTTPS, SMTP, backup schedule/restore drill, monitoring, security review sign-off, production smoke tests).

| Area | Owner | Evidence/date | Status |
|---|---|---|---|
| Hosting/PHP/web server & upload limits | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Database provisioning & migrations | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Environment/secrets/`APP_KEY` | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| HTTPS/cookies/proxy | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| SMTP/password reset delivery | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Private storage permissions & uploads | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Composer install & frontend build | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Migrations/caches/health checks | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Auth/CRUD/attachment smoke tests | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Backup/restore drill | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |
| Rollback rehearsal/plan | <name> | <link/notes> | [ ] Pass [ ] Fail [ ] Blocked |

> **Phase 11 result:** staging checklist prepared; staging deployment **BLOCKED** pending an authorized staging host/environment and operator. No staging deployment, real SMTP send, MariaDB migration, or restore drill was performed. Production remains **not approved**.
