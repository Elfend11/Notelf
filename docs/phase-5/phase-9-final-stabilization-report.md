# Phase 9 — Final Stabilization & Deployment Readiness Audit (NOTELF V2)

Audit date: 1 January 2027  
Status: **COMPLETED** — code/QA stabilization complete; production deployment remains conditional on the mandatory environment and infrastructure actions listed in this report and in `docs/deployment/deployment-guide.md`.

> This report is an internal code/configuration audit based on static review, existing Phase 8 browser QA evidence, automated tests, and a production build. It is **not** a professional penetration test, and no production hosting/deployment was performed.

---

## 1. Executive Summary

Phase 9 audited the NOTELF V2 application (Laravel 13 + Inertia.js + Vue 3 + Vite + Tailwind CSS) across repository state, backend/frontend code quality, database design, security controls, environment configuration, upload configuration, performance, deployment readiness, and final verification.

Key results:

- **Automated tests:** `php artisan test` → **40 tests passed, 1,095 assertions**, 0 failures.
- **Production build:** `npm run build` → **PASS** (Vite 8.4.6, 602 modules, 2.06 s).
  - `public/build/assets/app-DLvhv7oi.js`: 306.61 kB (gzip 88.93 kB)
  - `public/build/assets/app-CC-UQk2Z.css`: 65.96 kB (gzip 14.49 kB)
- **Code style:** `vendor/bin/pint --test` → **PASS** after formatting two previously non-compliant files.
- **Dependency advisory checks:** `composer audit --no-dev` reported no security vulnerability advisories; `npm audit --omit=dev` reported 0 vulnerabilities (production dependency scope only).
- **Existing Phase 8 browser QA evidence:** all security, responsive, empty-state, regression, and visual checks passed (see Section 9); Phase 9 did not rerun destructive/browser QA.
- **Minimal fixes applied in Phase 9 (4 files):**
  1. Added per-IP route throttling to guest `POST /register` (10/min), `POST /forgot-password` (5/min), and `POST /reset-password` (5/min) with distinct limiter prefixes (`routes/web.php`).
  2. Hardened `AttachmentStorageService::store()` to fail fast if the file write fails and to delete the stored file if the database record creation fails (`app/Services/AttachmentStorageService.php`).
  3. Added a regression test for guest auth-endpoint rate limiting (`tests/Feature/NotelfSecurityAndCrudTest.php`).
  4. Applied Pint formatting to `bootstrap/app.php` and `tests/Feature/NotelfSecurityAndCrudTest.php`.
- **No redesign, no new features, no `.env`/PHP ini modification, no database destruction, no deployment, no git commit** was performed in Phase 9.

**Readiness conclusion:** The application is functionally stabilized and passes its automated verification suite and production asset build. It is **not automatically production-ready** just by deploying the repository: production requires mandatory environment overrides (`APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, secure session cookie, real database/SMTP credentials), PHP upload limit alignment (current PHP CLI limit is `2M` while rules/UI advertise `5MB`), writable `storage/` permissions, and backup/monitoring setup. These are deployment responsibilities, documented in `docs/deployment/deployment-guide.md`.

---

## 2. Repository Condition

Audit context:

- Branch: `main`
- Commits:
  - `433c489 Complete UI refinements and continue full application QA`
  - `ad986b6 Initial commit`
- Working tree before Phase 9: 7 modified tracked files from Phase 8 (4 application source files + 2 CSS files + Phase 8 report). All were preserved untouched during Phase 9.
- Working tree after Phase 9: **11 modified tracked files, 0 untracked files**:
  - Phase 8 changes preserved:
    - `docs/phase-5/phase-8-full-application-browser-qa-report.md`
    - `resources/css/app.css`
    - `resources/css/components.css`
    - `resources/js/Components/NoteFormModal.vue`
    - `resources/js/Components/TaskFormModal.vue`
    - `resources/js/Pages/Calendar/Index.vue`
    - `resources/js/Pages/Schedules/Index.vue`
  - Phase 9 changes added:
    - `routes/web.php`
    - `app/Services/AttachmentStorageService.php`
    - `tests/Feature/NotelfSecurityAndCrudTest.php`
    - `bootstrap/app.php`
- No new files were committed or left untracked by Phase 9 except generated/ignored artifacts (`public/build/`) and the two documentation files authored by Phase 9:
  - `docs/phase-5/phase-9-final-stabilization-report.md`
  - `docs/deployment/deployment-guide.md`
- `.env` is ignored via `.gitignore` (`git check-ignore -v .env` → `.gitignore:3:.env`). `git ls-files .env .env.example` lists only `.env.example`, and `git log --all -- .env` is empty. No secrets were found in tracked source/docs during the Phase 9 scan.
- Existing docs in `docs/phase-5/`: Phase 5 implementation, Phase 6, Phase 7.1, Phase 7.2, Phase 7.2.1, Phase 7.2.2, Phase 7.2.3, Phase 7.3, and Phase 8 reports are present and preserved.
- Local development artifacts (not to be committed): `storage/logs/laravel.log`, `storage/app/private/private/attachments/*` (dev/QA uploads), `public/build/*`, `.env`, `vendor/`, `node_modules/`.

Stack verified:

| Component | Version / Detail |
|---|---|
| PHP | 8.5.5 local CLI (`composer.json` requires `^8.3`) |
| Laravel Framework | 13.50.0 (`composer.json` `^13.17`) |
| Inertia | `inertiajs/inertia-laravel` ^3.8, `@inertiajs/vue3` ^3.12 |
| Vue | ^3.5.48 |
| Vite / Tailwind | Vite ^8 (8.4.6 installed), Tailwind CSS ^4 |
| Node / npm | Node v24.16.0 / npm 11.13.0 |
| Local DB | MariaDB 11.4.14 on `127.0.0.1:3307`, database `notelf_v2` (local `.env`) |
| Local PHP server URL | `http://localhost:8000` |

No git commit was made; all Phase 9 edits remain uncommitted in the working tree alongside Phase 8 changes.

---

## 3. Code Quality Audit

### 3.1 Backend (Controllers, Requests, Services, Policies, Models, Routes)

- Routes (`routes/web.php`): 37 application routes, grouped under `guest` and `auth` middleware; no API routes; health endpoint `/up` configured in `bootstrap/app.php`. Inertia shared flash props (`status`, `error`) provided by `App\Http\Middleware\HandleInertiaRequests`.
- Controllers are focused and ownership-scoped:
  - `AuthController`: validation, login rate limiting (5 failed attempts / 60 s keyed by lowercased email + IP), session regeneration on login/register, session invalidation + CSRF token regeneration on logout.
  - `PasswordResetController`: validation, non-enumerating reset-link message, password reset via Laravel broker; password update hashes password, resets remember token.
  - `ProfileController`: profile update scoped to current user; password change requires `current_password`, confirms new password, minimum 8 characters.
  - Module controllers (`DashboardController`, `CourseController`, `ScheduleController`, `TaskController`, `TaskProgressLogController`, `NoteController`, `CalendarController`, `RecapController`, `InsightController`, `AttachmentController`) consistently scope queries to `$request->user()->id` and authorize model mutations via policies. Attachment download/delete authorizes the owning user and streams from the private disk with `X-Content-Type-Options: nosniff`.
- Form Requests:
  - `CourseRequest`, `ScheduleRequest`, `TaskRequest`, `NoteRequest`, `TaskProgressLogRequest` trim/normalize relevant input, authorize via route-model/user checks, validate lengths, enum values, dates/times, and course ownership using `Rule::exists('courses', 'id')->where('user_id', $request->user()->id)`.
  - Attachment rule for tasks/notes: `nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120`.
- Services:
  - `TaskProgressService` enforces invariants (`progress = 100` ⇔ `status = selesai`, `completed_at` handling) and records progress logs inside a transaction with `lockForUpdate()` on the task.
  - `ScheduleConflictService` validates overlapping day/time ranges.
  - `CourseService` resolves/creates courses per user and syncs `course_name` snapshots when a course is renamed.
  - `AcademicStatsService` centralizes monthly summary, trend, recap, insight calculations from the user's tasks/logs.
  - `AttachmentStorageService` stores attachments on the `local` disk under `private/attachments` with UUID filenames and handles failure cleanup (Phase 9 fix).
- Policies:
  - `AttachmentPolicy` (view/delete), `CoursePolicy` (view/update/delete), `SchedulePolicy` (update/delete), `TaskPolicy` (update/delete), `NotePolicy` (update/delete) all enforce `$user->id === $model->user_id`.
- Models:
  - `User` uses PHP attributes `#[Fillable(['name', 'email', 'password'])]` and `#[Hidden(['password', 'remember_token'])]`; password cast is `hashed`; `Hash::make()` usage in controllers is safe because Laravel avoids double-hashing already-hashed values (verified in framework behavior and passing auth/register tests).
  - `Task`, `Note`, `Schedule`, `Course`, `Attachment`, `TaskProgressLog` define explicit `$fillable`/casts and relationships; `user_id` is always forced/validated server-side rather than trusted from client input.
- Exception handling:
  - `bootstrap/app.php` renders JSON errors for `api/*` or requests expecting JSON. No custom error pages exist (`resources/views/errors/` absent), so production 404/419/429/500 pages use Laravel defaults. `APP_DEBUG` must be `false` in production.
  - Application has no queued jobs/events and no scheduled tasks registered (`routes/console.php` default only).

### 3.2 Frontend (Vue Pages, Components, Inertia, Forms, States, CSS)

- Pages/components covered all modules: Auth (Login/Register/ForgotPassword/ResetPassword), Dashboard, Courses (Index/Show), Schedules, Tasks, Notes, Calendar, Recap, Insights, Profile, plus modals (`TaskFormModal`, `NoteFormModal`, `ScheduleFormModal`, `CourseFormModal`, `ProgressLogModal`) and shared components (`CoursePicker`, `ProgressBar`, `ProgressLogList`, `StatusBadge`, `EmptyState`).
- Inertia forms use `useForm` with server validation error display, `processing`/disabled submit handling, client-side confirmation for destructive actions (native `window.confirm`), and `preserveScroll` where appropriate.
- Loading/submission states, empty states, error/alert banners, and responsive layouts were verified in Phase 8 across 7 viewports. Phase 9 static review found no `console.*`, `debugger`, `TODO`/`FIXME`, `eslint-disable`, or `@ts-ignore` markers in Vue/JS/CSS.
- Phase 8 responsive fixes are present in the working tree (workspace width at ≤1023 px, compact calendar labels/wrapping, schedule row wrapping, file input `w-full` / max-width CSS).
- No unused imports were found in Vue files during static review.
- Styling is custom CSS (`tokens.css`, `app.css`, `components.css`) with Tailwind v4 imported. External Google Fonts (`Plus Jakarta Sans`, `Space Grotesk`, `JetBrains Mono`) are loaded from `resources/views/app.blade.php`.
- Dead/unused frontend artifacts identified (not removed in Phase 9):
  - `resources/views/welcome.blade.php` (default Laravel welcome page, not referenced; root view is `app`).
  - `resources/js/Pages/Welcome.vue` (not referenced by any route).
  - CSS selectors with no template references: `.skeleton`, `.table-shell`, `.progress-fill.is-danger`.
- Inertia page resolution uses `import.meta.glob('./Pages/**/*.vue', { eager: true })` in `resources/js/app.js`, bundling all pages into a single application JS chunk (no route-level code splitting).

### 3.3 Database (Migrations, Constraints, Indexes, Ownership, Delete Behavior)

- Core tables and relationships are covered by migrations:
  - `users` (unique email), `password_reset_tokens`, `sessions` (indexed `user_id`, `last_activity`), cache/cache_locks, jobs/job_batches/failed_jobs.
  - `courses`: `user_id` FK cascade delete; unique `(user_id, name)`.
  - `schedules`: `user_id` FK cascade; index `(user_id, day)`.
  - `tasks`: `user_id` FK cascade; index `(user_id, status, deadline)`; progress/status/completed_at columns; `course_id` nullable FK.
  - `notes`: `user_id` FK cascade; index `(user_id, course_name)`; `course_id` nullable FK; `note_date` preserved on update by design.
  - `attachments`: polymorphic `attachable_type`/`attachable_id`, `user_id` FK cascade.
  - `task_progress_logs`: `task_id` and `user_id` FKs cascade; indexes `(task_id, log_date)` and `(user_id, log_date)`.
  - `course_id` columns on schedules/tasks/notes use `nullOnDelete()`, preserving rows and their `course_name` snapshot when a course is deleted; `CourseController::destroy` explicitly nulls `course_id` on related records.
- Ownership is enforced at application level plus per-user FK scoping; all module tables carry `user_id` and queries filter by authenticated user.
- Optional index gaps (documented as technical debt, not fixed):
  - No dedicated `(user_id, deadline)` index on `tasks` (current covering index starts with `user_id, status, deadline`, so deadline-only queries can scan more rows).
  - No dedicated `(user_id, note_date)` index on `notes` for dashboard recent-notes / date ordering.
  - Attachment polymorphic index not defined beyond individual columns (`attachable_type`, `attachable_id`); acceptable at current scale.

### 3.4 Code Style & Static Quality

- `vendor/bin/pint --test` initially failed on:
  - `bootstrap/app.php` (`fully_qualified_strict_types`, `ordered_imports`)
  - `tests/Feature/NotelfSecurityAndCrudTest.php` (`fully_qualified_strict_types`, `ordered_imports`)
- Both were formatted with Pint; `vendor/bin/pint --test` now reports **passed**.
- No PHP static analyzer (e.g., PHPStan/Larastan) or JS linter/type-checker is configured in the project; this is not a failure, but static analysis coverage is limited to Pint + tests + manual review.

---

## 4. Security Audit

Scope: authentication, authorization/ownership, middleware, CSRF, validation/mass assignment, rate limiting, sessions/cookies, file upload/download, sensitive data exposure, secrets in repository.

### 4.1 Implemented Controls Verified

- **Authentication:** Laravel session auth (`Auth::attempt`, `Auth::login`, `Auth::logout`); passwords hashed; login regenerates session; logout invalidates session and regenerates CSRF token.
- **Authorization / ownership:**
  - All module routes are inside `auth` middleware except guest auth pages and `/up`.
  - List/detail queries filter by `user_id`; route-model mutations are covered by policies; form requests validate cross-user `course_id` ownership; attachment view/delete checks `AttachmentPolicy` (owner only).
  - Cross-user IDOR covered by existing feature test (`test_cross_user_idor_is_blocked`) and Phase 8 security scenarios (42 assertions / 34 scenarios passed).
- **CSRF:** Laravel web middleware (`PreventRequestForgery`) protects state-changing Inertia form submissions; no CSRF exemptions were added. Phase 8 recorded the framework same-origin behavior as a known constraint rather than a vulnerability.
- **Mass assignment:** Explicit `$fillable`/attributes on models; controllers build validated payloads and force `user_id` from the authenticated user; no user-supplied `user_id` accepted in module validation.
- **Server-side validation:**
  - Auth: email format/length/unique, password confirmation + minimum 8 chars, profile password requires `current_password`.
  - Modules: required fields, max lengths, date/time formats, enum status values, schedule conflict/time-order validation, task progress 0–100 invariants, attachment MIME allowlist (`jpg,jpeg,png,webp,pdf`) and `max:5120`.
- **SQL injection / output escaping:** Eloquent query builder/parameter bindings throughout; no raw SQL interpolation found; Vue templates use escaped interpolation; no `v-html` found.
- **Rate limiting (post Phase 9 fixes):**
  - `POST /login`: custom limiter, 5 failed attempts / 60 s keyed by lowercased email + IP (successful login clears key).
  - `POST /register`: route throttle **10/min per IP** with prefix `register` (new).
  - `POST /forgot-password`: route throttle **5/min per IP** with prefix `forgot-password` (new); Laravel password broker also throttles per-email reset notifications.
  - `POST /reset-password`: route throttle **5/min per IP** with prefix `reset-password` (new).
  - Throttle middleware verified via `php artisan route:list -v`; regression test `test_guest_auth_endpoints_are_rate_limited` asserts HTTP 429 (`40 tests / 1,095 assertions` passing).
- **Sessions/cookies:** `config/session.php` defaults: `http_only=true`, `same_site=lax`, `secure=env('SESSION_SECURE_COOKIE')` (unset/`null` locally), `encrypt=env('SESSION_ENCRYPT', false)`, driver `database` in `.env`/`.env.example`. Local `SESSION_ENCRYPT=false`; production must set `SESSION_SECURE_COOKIE=true` with HTTPS (and optionally `SESSION_ENCRYPT=true`).
- **Private attachments:**
  - Files are written to the `local` disk (root `storage_path('app/private')`, relative path `private/attachments` → actual `storage/app/private/private/attachments`), outside the public web root.
  - Download route `/attachments/{attachment}` requires auth, authorizes owner via policy, verifies file existence, streams via `Storage::disk('local')->download(...)`, and sets `X-Content-Type-Options: nosniff`.
  - Uploads use UUID stored filenames and server-side MIME extension allowlist; `.php` upload rejection is covered by test; no public disk URLs/`storage:link` are used by application code.
  - `AttachmentStorageService` now aborts if write fails and removes the file if DB record creation fails (prevents orphan files on DB failure).
- **Secrets exposure:** `.env` ignored and not tracked/in history; `.env.example` contains only empty/placeholder values (`APP_KEY=`, `MAIL_PASSWORD=null`, etc.). No hardcoded production credentials found in tracked files; test fixture password `password123` is limited to automated tests. Local dev mail defaults (`hello@example.com`) are non-secret placeholders.
- **Error/debug exposure:** Local environment has `APP_DEBUG=true` (development only); `config/app.php` defaults to `env=production`, `debug=false` if env vars are absent, but production deployments must explicitly set `APP_ENV=production` and `APP_DEBUG=false`.
- **Dependency audits:** `composer audit --no-dev` → no advisories; `npm audit --omit=dev` → 0 vulnerabilities (production scope).

### 4.2 Residual Security Limitations / Hardening Opportunities

- No multi-factor authentication, email verification enforcement (`MustVerifyEmail` commented), account lockout/administrative disable, or login history/alerting.
- Password reset flow updates password and remember token, but does not explicitly invalidate all other active sessions (Laravel session driver behavior applies); consider invalidating sessions/regenerating session after password change/reset as future hardening.
- Password change in `ProfileController` does not regenerate the session or invalidate other sessions.
- Login throttling is per email+IP for failed attempts; there is no separate global per-IP cap across arbitrary email guesses. New route throttles cover register/forgot/reset, not login route itself.
- No explicit Content-Security-Policy, HSTS, or custom security headers in application middleware; HSTS/TLS should be handled at the web server/reverse proxy; Google Fonts require external origins.
- Internal audit only; no independent penetration test, fuzzing, or dependency supply-chain attestation was performed.
- Default Laravel error pages are used; in production ensure `APP_DEBUG=false` and monitor logs to avoid information disclosure.

---

## 5. Environment Audit

### 5.1 `.env.example` vs Local `.env` (values redacted for secrets)

| Variable | `.env.example` default | Local `.env` (actual) | Production requirement |
|---|---|---|---|
| `APP_NAME` | `Laravel` | `NOTELF` | Set `NOTELF` (used in UI/mail) |
| `APP_ENV` | `local` | `local` | **`production`** |
| `APP_DEBUG` | `true` | `true` | **`false`** |
| `APP_KEY` | empty | set (local generated) | Unique `base64:` key per environment (`php artisan key:generate`) |
| `APP_URL` | `http://localhost:8000` | `http://localhost:8000` | **`https://<production-domain>`** |
| `APP_LOCALE` | `en` | `en` | `en` (current validation messages; UI copy is Indonesian) |
| `APP_TIMEZONE` | not in `.env`; `config/app.php` hardcodes `Asia/Makassar` | `Asia/Makassar` | Hardcoded in `config/app.php`; do not assume per-user timezone |
| `DB_CONNECTION` | `sqlite` | `mariadb` | `mariadb` or `mysql` (or supported driver) |
| `DB_HOST`/`DB_PORT` | commented (`127.0.0.1`/`3306`) | `127.0.0.1` / `3307` | Production DB host/port |
| `DB_DATABASE` | commented (`laravel`) | `notelf_v2` | Production DB name |
| `DB_USERNAME`/`DB_PASSWORD` | commented (`root`/empty) | set locally | Least-privilege DB user + strong password |
| `SESSION_DRIVER` | `database` | `database` | `database` (or shared store such as Redis if multi-node) |
| `SESSION_LIFETIME` | `120` | default | Set policy value |
| `SESSION_ENCRYPT` | `false` | `false` | Consider `true` |
| `SESSION_SECURE_COOKIE` | not present in `.env.example` | `null` (unset) | **`true`** behind HTTPS |
| `SESSION_DOMAIN` | `null` | `null` | Set only if subdomain sharing is required |
| `CACHE_STORE` | `database` | `database` | `database` or shared cache |
| `QUEUE_CONNECTION` | `database` | `database` | `database`/`sync`; no queued jobs currently used |
| `BROADCAST_CONNECTION` | `log` | default | `log`/`null` (no broadcasting used) |
| `FILESYSTEM_DISK` | `local` | `local` | **`local` (private attachments); do not switch to `public`** |
| `MAIL_MAILER` | `log` | `log` | **`smtp`** (or transactional mail provider) |
| `MAIL_FROM_ADDRESS` | `"hello@example.com"` | `"hello@example.com"` | Verified sender address |
| `MAIL_HOST`/`MAIL_PORT`/credentials | placeholders (`127.0.0.1`/`2525`, null) | defaults | Real provider credentials (secret) |
| `LOG_CHANNEL`/`LOG_STACK` | `stack` / `single` | `single` | `stack`; consider `daily` or centralized logging |
| `LOG_LEVEL` | `debug` | `debug` | **`warning`/`error`** (reduce noise/PII) |
| `BCRYPT_ROUNDS` | `12` | default | Keep strong value (12+) |
| `AWS_*` | empty placeholders | not set | Only if using S3 (not currently used) |

### 5.2 Config File Findings

- `config/app.php`: defaults `env=production`, `debug=false`, `url` default `http://localhost`, timezone **hardcoded `Asia/Makassar`**, locale `en`, cipher `AES-256-CBC`. No `APP_TIMEZONE` env override exists.
- `config/session.php`: driver default `database`; `secure` from `SESSION_SECURE_COOKIE` (no default → may be null/false behind HTTP); `http_only=true`; `same_site=lax`; `encrypt` default false; `serialization=json` (Laravel default).
- `config/database.php`: default `sqlite` (placeholder dev fallback); MariaDB/MySQL/PgSQL/SQLSRV configs present; local `.env` explicitly selects `mariadb`.
- `config/filesystems.php`: default disk `local`; local root `storage_path('app/private')` with `serve => true`; `public` disk exists for `storage/app/public` but is not used by app attachments; S3 config placeholder.
- `config/cache.php`: default `database`; stores array/database/file/storage/memcached/redis/dynamodb/octane/failover.
- `config/queue.php`: default `database`; failed jobs driver `database-uuids`; no queued jobs/events in app code.
- `config/mail.php`: default `MAIL_MAILER=log`; SMTP config placeholders; `MAIL_FROM_ADDRESS` default `hello@example.com`. Password reset emails are currently logged to `storage/logs/laravel.log` locally (not delivered).
- `config/logging.php`: default stack/single; `storage/logs/laravel.log`; `debug` level local; daily/syslog/stderr channels available.
- `.env` is ignored by git and absent from commit history; `.env.example` is tracked and contains no real secrets.

---

## 6. Upload Configuration Review

### 6.1 Current Configuration and Inconsistency

Measured PHP CLI limits in this environment:

| Directive | Current value |
|---|---|
| `upload_max_filesize` | `2M` |
| `post_max_size` | `8M` |
| `memory_limit` | `128M` |
| `max_file_uploads` | `20` |

Application layer:

- `TaskRequest` and `NoteRequest`: `attachment` rule `nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120` (5,120 KB = **5 MB**).
- UI (`TaskFormModal.vue`, `NoteFormModal.vue`) advertises/accepted MIME types/extensions and 5 MB limit.
- Attachments are single-file per task/note create/update request.

**Inconsistency:** PHP's `upload_max_filesize=2M` is lower than the application's 5 MB rule/UI. A file between >2 MB and ≤5 MB will be rejected/truncated by PHP before Laravel validation can accept it (often appearing as a generic upload validation error / missing file), so the 5 MB promise does **not** work on the current PHP configuration. This is a configuration/deployment limitation, not fixed by changing application code in Phase 9, and **no successful >2 MB real upload was verified**.

### 6.2 Production Recommendations

- Align PHP and web server limits before claiming 5 MB support:
  - `upload_max_filesize = 8M` (or at least above 5 MB)
  - `post_max_size = 12M` (must exceed `upload_max_filesize` to account for multipart/form overhead)
  - Review `memory_limit`, `max_file_uploads`, and web server request body limits (e.g., Nginx `client_max_body_size` / equivalent) together.
  - Verify both PHP CLI and PHP-FPM/Apache/mod_php SAPIs, since they can use different ini files.
- Alternative if hosting cannot allow >2 MB: lower the validation rule (`max:2048`) and UI text consistently to 2 MB, then test.
- After changing PHP limits, run a real upload test in the target environment with a file near the advertised limit (e.g., ~4.5–5 MB PDF/image) and confirm success, stored private file, authorized download, and rejection of disallowed types.
- Storage location note: current effective path is `storage/app/private/private/attachments/{uuid}.{ext}` because the `local` disk root is already `storage/app/private` and the service relative path is `private/attachments`. This is private (outside `public/`) and works, but the duplicated `private` segment is confusing technical debt. Any future path normalization must migrate existing files.
- Orphan-file cleanup fix in Phase 9 covers DB-record failure during upload. Remaining reliability debt: task/note deletion deletes attachment files before the parent record without an explicit wrapping transaction; if a failure occurs mid-operation, manual reconciliation may be required.

---

## 7. Performance Review

### 7.1 Backend Query & Data Loading Observations

- Good: list endpoints eager-load needed relations (e.g., tasks with attachments/course/latestLog/logs, notes with attachments/course), avoiding obvious per-row N+1 queries in main lists. Policies/ownership filtering uses indexed `user_id` columns.
- Duplicate / redundant work identified:
  - `DashboardController` passes identical `$pendingTasks` collection as both `pendingTasks` and `activeTasks` props (frontend tolerates both). It also runs multiple separate task queries (`activeQuery` clones for pending list, overdue count, pending count; separate in-progress count; `monthlySummary` full task load; `overallSummary` full task load). Tests assert both props, so cleanup should be coordinated with tests.
  - `RecapController` loads the month's tasks (with course) for display, while `AcademicStatsService::monthlyRecap()` separately reloads the same month's tasks for summaries; `monthlyRecap()` also calls `monthlyTrend()` which runs **6 separate `monthlySummary()` queries** (one per month). Total multiple aggregate passes over tasks.
  - `CalendarController` loads all of a user's schedules and expands events in PHP across the grid; acceptable for typical student data volumes but scales with total schedules.
  - `TaskController::index` eager-loads both `logs` and `latestLog` (minor duplicate relation loading).
  - Repeated `CASE day ...` ordering SQL logic in Schedule/Course controllers and duplicated `resolveMonth()` helper in Calendar/Recap controllers (maintainability, not correctness bugs).
  - `AcademicStatsService` computes summaries/insights/trends via PHP collection filtering over full task/log collections rather than SQL aggregation; fine at small/medium user data, potentially memory/CPU heavy for very large histories.
- No pagination on module list endpoints (`tasks`, `notes`, `courses`, `schedules`); all user rows returned. Acceptable for personal academic data volume; scalability debt if datasets grow.
- Missing potential indexes: see Section 3.3.

### 7.2 Frontend Bundle & Asset Size

Measured production build (`npm run build`):

| Asset | Size | Gzip |
|---|---|---|
| `public/build/assets/app-DLvhv7oi.js` | 306.61 kB | 88.93 kB |
| `public/build/assets/app-CC-UQk2Z.css` | 65.96 kB | 14.49 kB |
| `public/build/manifest.json` | 0.33 kB | 0.16 kB |

Observations:

- 602 modules transformed; single JS/CSS entry (no route-level code splitting because pages are imported eagerly through `import.meta.glob(..., { eager: true })`). Current bundle size is modest for a full SPA-like Inertia app; code splitting is an optional optimization if pages grow.
- External Google Fonts loaded from `fonts.googleapis.com` in `app.blade.php` (render-blocking stylesheet, external dependency). Self-hosting fonts or preloading is a potential optimization; no font files are bundled in repo.
- No vendor images/fonts in `public/` beyond built assets. Vite manifest points to hashed assets.

---

## 8. Deployment Readiness

Full step-by-step instructions are in `docs/deployment/deployment-guide.md`. Summary assessment:

**Ready (verified locally):**
- Laravel + Inertia/Vue + Vite build pipeline works (`npm run build` passes; manifest and hashed assets generated).
- Migrations cover full schema; tests pass on SQLite in-memory; Phase 8 browser QA exercised the app with a MariaDB 11.4.14 QA database.
- Health endpoint `/up` configured.
- Private attachment storage design does not require `php artisan storage:link`; attachments are not publicly addressable.
- No queued jobs/events or scheduler tasks are required by current features (password reset notification is sent synchronously at request time; with `MAIL_MAILER=log` locally it only logs).

**Required before production (not performed here):**
- Provision production `.env` with `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, HTTPS `APP_URL`, secure session cookie, real DB credentials, real SMTP/mail provider credentials, `LOG_LEVEL` reduced, appropriate cache/session/queue drivers.
- Create database (utf8mb4) and least-privilege user; run migrations with `--force`; do not run dev seeders in production.
- Set writable permissions for `storage/` (including `storage/app/private`, `storage/framework`, `storage/logs`) and `bootstrap/cache/` for the web server user; ensure `storage/app/private` is backed up and not web-exposed.
- Align PHP upload limits (`2M` → recommended ≥8M `upload_max_filesize`, `post_max_size` ≥12M) or adjust app limit/UI, then verify real uploads.
- Serve document root from `public/`, configure URL rewriting to `index.php`, deny `.env`/storage/vendor access, enable HTTPS, configure trusted proxies if behind reverse proxy/load balancer, and set appropriate web server body-size/timeout limits.
- Run production caches (`config:cache`, `route:cache`, `view:cache`; `optimize` where appropriate) after `.env` is finalized; rebuild assets during deployment.
- Implement backups (database + `storage/app/private` + `.env` in secret storage), log rotation/monitoring, uptime check on `/up`, and a post-deploy smoke test.
- No production deployment was executed or tested in Phase 9; hosting-specific details (PHP-FPM, web server, process manager, TLS termination) are intentionally unspecified.

**No ongoing daemons required for current feature set:** `php artisan queue:work` and `php artisan schedule:run` are not needed today because no jobs/events/scheduled commands exist. If future features dispatch queued jobs (e.g., async email), add supervised queue workers; if scheduled commands are added, add cron.

---

## 9. Final Testing Results

### 9.1 Commands Run in Phase 9 (Final)

| Check | Command | Result |
|---|---|---|
| Automated test suite | `php artisan test` | **PASS** — 40 tests, 40 passed, 1,095 assertions (7.57 s final sequential run) |
| Production asset build | `npm run build` | **PASS** — Vite 8.4.6, 602 modules transformed, built in 2.06 s; JS 306.61 kB (gzip 88.93 kB), CSS 65.96 kB (gzip 14.49 kB) |
| PHP code style | `vendor/bin/pint --test` | **PASS** |
| Composer advisory check | `composer audit --no-dev` | No security vulnerability advisories found |
| npm production audit | `npm audit --omit=dev` | 0 vulnerabilities (prod scope) |
| Route inspection | `php artisan route:list --except-vendor` (+ `-v`) | 37 app routes; guest throttles verified on register/forgot/reset |
| Environment inspection | `php artisan about --only=environment` / `--only=drivers` | local, debug enabled, timezone Asia/Makassar, drivers database/mariadb/log/single |
| Git state | `git status --short` | 11 modified tracked files; 0 untracked (after docs creation, 2 docs are new untracked unless committed—see note below) |

> Note: the two documentation files authored by Phase 9 (`docs/phase-5/phase-9-final-stabilization-report.md` and `docs/deployment/deployment-guide.md`) are new untracked files in git until the user commits them; no commit was made.

### 9.2 Test Suite Details

- 40 feature tests / 1,095 assertions passing, covering:
  - Guest redirects, registration/login/logout, profile password change, guest auth throttling (new test).
  - Schedule conflict/time-order validation and full CRUD.
  - Cross-user IDOR/ownership blocking.
  - Task CRUD/toggle/filter, progress logging invariants and progress log endpoints.
  - Note CRUD/search/date preservation.
  - Attachment `.php` rejection, valid PDF upload, owner-only download, deletion.
  - Course CRUD/show/delete snapshot behavior, calendar/recap/insights data, dashboard integration/isolation, Phase 5 academic productivity/suite scenarios.
- Test environment (phpunit.xml): SQLite `:memory:`, array cache/session/mail, sync queue. Tests do not replace browser/MariaDB integration QA (relied on Phase 8 evidence).

### 9.3 Transient Audit Event (Transparency)

During Phase 9, `php artisan test` and `npm run build` were once executed concurrently. Vite clears `public/build/` while rebuilding, so the concurrent test run temporarily failed one test (`test_user_can_register_and_access_dashboard`) with `ViteManifestNotFoundException` because `public/build/manifest.json` was momentarily absent. That failure also added one error entry to `storage/logs/laravel.log` (log grew from 91,479 bytes / 7 entries baseline to 118,304 bytes / 8 entries). After the build completed, running `php artisan test` sequentially passed cleanly (40/40, 1,095 assertions). This was a local parallel-execution race, **not an application runtime regression**; no app code failure was involved. No existing log lines were deleted or modified.

### 9.4 Module Regression Coverage Summary

Phase 9 did not start QA browser services or rerun full browser QA; it relied on preserved Phase 8 results plus fresh automated tests/build and static code review.

| Module | Phase 8 QA Evidence | Phase 9 Verification |
|---|---|---|
| Auth (login/register/logout/password reset) | Included in 34 security scenarios; all passed | Tests incl. new throttling test pass; routes/middleware inspected |
| Dashboard | Responsive/empty-user/regression checks passed | Integration/isolation tests pass; duplicate props/queries documented |
| Courses | CRUD/responsive/empty-state passed | CRUD/snapshot tests pass; ownership checks verified |
| Schedules | Conflict validation/CRUD/responsive passed | Conflict/CRUD tests pass; responsive Phase 8 fix preserved |
| Tasks | CRUD/progress/responsive passed | CRUD/toggle/filter tests pass; validation rules inspected |
| Progress Tracking | Progress log validation/invariants passed | `TaskProgressService` invariants + tests pass |
| Notes | CRUD/search/date preservation passed | Note tests + date preservation test pass |
| Attachments | Upload MIME/size UI, private download/delete, Phase 8 security passed | PHP 2M limitation documented; `.php` rejection/PDF owner download tests pass; orphan cleanup added |
| Calendar | Month navigation/responsive 21 checks passed | Static review + build pass; Phase 8 mobile labels fix preserved |
| Monthly Recap | UI/recap checks passed | Recap/insights tests pass; duplicate query debt documented |
| Insights | UI/insights checks passed | Insight tests pass; calculations reviewed |

Phase 8 recorded: security 42 assertions / 34 scenarios PASS; responsive 118 checks + 7 table checks PASS; empty-user 63 page + 18 nav checks PASS; targeted regression 48 assertions / 9 steps PASS; visual 6 checks PASS; 0 browser console errors.

---

## 10. Remaining Technical Debt

Prioritized as internal-maintenance debt (not blocking current feature use):

1. **Duplicate data loading / queries** in Dashboard (`pendingTasks`/`activeTasks` duplicate prop and multiple tasks queries), Recap (controller + `monthlyRecap` reload tasks; `monthlyTrend` runs 6 monthly queries), Calendar (loads all schedules for month expansion), `TaskController::index` (`logs` + `latestLog`).
2. **Database index gaps**: optional composite indexes `tasks(user_id, deadline)` and `notes(user_id, note_date)`; consider polymorphic index if attachment volume grows.
3. **Attachment reliability edge cases**: deletion of task/note loops attachment file deletions then deletes parent without an explicit transaction; `AttachmentStorageService::delete` deletes file before DB row (failure ordering considerations); double `private` path nesting (`storage/app/private/private/attachments`) should be normalized with data migration if cleaned up.
4. **Frontend architecture**: eager `import.meta.glob` bundles all pages into one JS chunk (no route-level code splitting); dead files (`resources/views/welcome.blade.php`, `resources/js/Pages/Welcome.vue`) and unused CSS selectors (`.skeleton`, `.table-shell`, `.progress-fill.is-danger`) remain.
5. **Password/auth hardening**: password reset/profile password change do not explicitly invalidate other sessions; login route lacks global per-IP cap beyond per-email+IP failure limiter; no 2FA/email verification; remember token reset on reset only.
6. **Documentation drift**: `README.md` contains outdated test counts (`11 tests, 53 assertions`), incomplete module list, and old attachment path wording; Phase 9 did not rewrite README.
7. **Static analysis/web tooling**: no JS lint/type check or PHP static analyzer configured; Pint only checks formatting.
8. **No custom error pages**: default Laravel error views; production relies on `APP_DEBUG=false` and proper error logging/monitoring.
9. **External font dependency**: Google Fonts loaded from CDN; offline/CSP-restricted deployments may need self-hosted fonts.

---

## 11. Known Limitations

These are confirmed current limitations (not silently fixed in Phase 9):

1. **Upload size mismatch:** PHP `upload_max_filesize=2M` / `post_max_size=8M` vs app validation/UI 5 MB; files >2 MB are not accepted in the current environment, and 5 MB upload has not been verified working.
2. **Double private storage path:** effective attachment path is `storage/app/private/private/attachments` (private and functional, but redundant naming).
3. **Local disk attachments only:** private files live on local filesystem; multi-node deployments need shared storage (e.g., S3) or sticky/shared filesystem strategy; S3 config exists but is unused and untested.
4. **No real email delivery tested:** local `MAIL_MAILER=log` only writes reset emails to log; SMTP/provider delivery, deliverability, and password-reset UX with real mail remain unverified.
5. **No production environment tested:** all verification is local + SQLite tests + Phase 8 MariaDB QA browser evidence; production web server/PHP-FPM/TLS/proxy configuration and permission behavior are not validated here.
6. **No professional penetration test or load test:** security results are internal code review + automated/browser checks; large-data performance and concurrency beyond tested scenarios are not benchmarked.
7. **CSRF same-origin behavior:** as noted in Phase 8, Inertia/Laravel CSRF protection is same-origin framework behavior; cross-origin embedding/integration assumptions should be validated if architecture changes.
8. **Small touch targets / accessibility:** Phase 8 noted some secondary touch targets under 24 px; not redesigned in Phase 9 (no regression introduced).
9. **Single timezone:** application timezone is hardcoded `Asia/Makassar` in config/business logic; users in other timezones are not supported per-user.
10. **No queue/scheduler infrastructure:** current features are synchronous; queue tables/config exist but no workers are needed/run. Mail in production is sent synchronously during request.

---

## 12. Recommendations

### Immediate before production deployment (mandatory)

1. Finalize production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, `APP_URL=https://...`, DB credentials, `SESSION_SECURE_COOKIE=true` (and consider `SESSION_ENCRYPT=true`), real `MAIL_MAILER=smtp` + sender/credentials, `LOG_LEVEL=warning`/`error`, `FILESYSTEM_DISK=local` unchanged.
2. Configure HTTPS at web server/proxy; ensure document root is `public/`; block access to `.env`, `storage/`, `vendor/`, dotfiles; configure trusted proxies if behind load balancer/reverse proxy.
3. Align PHP/web-server upload limits to support app's 5 MB rule (recommended `upload_max_filesize=8M`, `post_max_size=12M` and matching Nginx/Apache limit) **or** reduce app rule/UI to 2 MB consistently; perform real upload tests after.
4. Set writable permissions for `storage/app/private` (attachments), `storage/framework`, `storage/logs`, and `bootstrap/cache`; keep `storage/app/private` out of web root and include it in backups.
5. Run migrations (`php artisan migrate --force`) after backup; never run dev `DatabaseSeeder` in production.
6. Set up database + attachment backups with tested restore, log rotation/monitoring/alerting, and `/up` uptime check.
7. Build assets (`npm ci && npm run build`) and Laravel caches (`config:cache`, `route:cache`, `view:cache`) as part of deployment; run post-deploy smoke tests including password reset with real SMTP and attachment upload/download permissions.

### Short-term improvements

1. Consolidate Dashboard/Recap query loading and remove duplicate `activeTasks`/`pendingTasks` after updating tests/consumers; batch monthly trend into a single aggregate query.
2. Add composite indexes `tasks(user_id, deadline)` and `notes(user_id, note_date)`; consider pagination for large lists.
3. Clean dead Welcome view/page/CSS; consider route-level code splitting (`import.meta.glob` lazy) and self-hosted fonts.
4. Normalize attachment relative path to remove double `private` (with migration/backward compatibility) and wrap attachment + parent record deletion in explicit transactions.
5. Update `README.md` to match actual stack, modules, test counts, and link to deployment guide; keep documentation in sync.

### Longer-term / optional

1. Harden account security: invalidate other sessions after password reset/change, consider global login IP throttle, email verification, optional 2FA, and password reset expiry UX.
2. Add automated browser/regression tests to CI (Phase 8 scripts can inform), plus JS lint/type-check and PHP static analysis.
3. Add custom error pages, CSP/security headers (coordinated with external fonts/assets), and centralized observability.
4. If deploying multi-node or high attachment volume, adopt S3/object storage for private attachments and queue workers for outgoing mail/notifications; add scheduler if periodic features are introduced.
5. Conduct independent security review/penetration test and load/performance testing before exposing to a large user base.
