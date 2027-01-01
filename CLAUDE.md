# NOTELF V2 — Agent & Contributor Guidelines

This file is the working guide for AI agents and developers in this repository. `AGENTS.md` mirrors the same guidance. Laravel Boost is **not** installed and its old bootstrap instructions were removed in Phase 11; do **not** add Boost or run `boost:install` unless the owner explicitly requests it.

## 1. Project Overview

NOTELF V2 ("Your Academic Space") is a private academic productivity web app for students. Users manage courses, weekly schedules, tasks with progress logs, course-based notes, private attachments, an academic calendar, monthly recap, and productivity insights. Every record is scoped to the owning `user_id`; users must never see or mutate another user's data.

- **Backend:** Laravel 13 (`laravel/framework ^13.17`, currently 13.50.0), PHP `^8.3` (local CLI observed 8.5.5).
- **Frontend:** Inertia.js (Laravel `^3.8`, Vue `^3.12.0`) + Vue 3 (`^3.5`) + Vite 8 + Tailwind CSS 4. No separate API.
- **Database:** MariaDB/MySQL in local/QA (MariaDB 11.4.14); tests use SQLite `:memory:`.
- **Tooling:** PHPUnit 12, Laravel Pint, Composer 2, Node/npm (local Node v24.16.0). No queue workers or scheduled commands are used by current features; password-reset mail is sent synchronously by the request.
- **Language/timezone:** UI and user-facing messages are Indonesian; application timezone is hardcoded `Asia/Makassar` in `config/app.php`; `APP_LOCALE` defaults to `en`.

## 2. Architecture

- `routes/web.php` — all web routes (guest auth routes + authenticated app/attachment routes). No API routes.
- `app/Http/Controllers/` — thin controllers: validate via Form Requests, authorize via policies/gates or explicit ownership queries, delegate calculations/mutations to services.
  - `Auth/AuthController`, `Auth/PasswordResetController`, `ProfileController`, `DashboardController`, `CourseController`, `ScheduleController`, `TaskController`, `TaskProgressLogController`, `NoteController`, `AttachmentController`, `CalendarController`, `RecapController`, `InsightController`.
- `app/Http/Requests/` — `CourseRequest`, `ScheduleRequest`, `TaskRequest`, `NoteRequest` (validation, trimming, custom Indonesian messages/attributes).
- `app/Http/Middleware/HandleInertiaRequests.php` — shares `flash.status`, `flash.error`, and `attachmentLimits` (`maxSizeKb`, `maxSizeMb`, `accept`) with all Inertia pages. Add new shared props here rather than duplicating config lookups in Vue.
- `app/Models/` — `User`, `Course`, `Schedule`, `Task`, `Note`, `Attachment`, `TaskProgressLog`. Relations: users 1→N all owned data; courses optionally referenced by schedules/tasks/notes with `course_id` nullable/`nullOnDelete`; attachments polymorphic (`attachable_type`, `attachable_id`) to task/note.
- `app/Policies/` — ownership checks (`CoursePolicy`, `SchedulePolicy`, `TaskPolicy`, `NotePolicy`, `AttachmentPolicy`); ownership is `$user->id === $model->user_id`.
- `app/Services/` — domain logic: `CourseService` (course name/ID resolution and snapshot sync), `ScheduleConflictService`, `TaskProgressService` (progress/status invariants, progress logs in transactions), `AcademicStatsService` (monthly/overall stats, insights), `AttachmentStorageService` (private storage, legacy compatibility).
- `app/Support/AttachmentRules.php` — single source of truth for attachment validation, messages, and UI limit/accept helpers. `config/attachments.php` reads `ATTACHMENT_MAX_SIZE_KB` (default 5120 KB = 5 MB) and `allowed_mimes` (jpg, jpeg, png, webp, pdf).
- `resources/js/` — Inertia entry (`app.js`), `Pages/`, `Components/` (modals/forms), `Layouts/AppLayout.vue`. Use `useForm` from `@inertiajs/vue3`; avoid custom fetch/axios unless a feature requires it.
- `resources/views/app.blade.php` — root Blade view; `@vite` loads built assets from `public/build` via `public/build/manifest.json`.
- `docs/` — `docs/deployment/` runbooks (deployment, SMTP, backup/restore, staging checklist), `docs/phase-5/` phase reports, `docs/release/` release notes/handover. Read the relevant runbook before deployment/ops work.

## 3. Domain Rules

- Task statuses (`Task::STATUSES`): `belum`, `sedang`, `menunggu`, `selesai`. Progress is 0–100 with invariant `100% ⇔ selesai`; `completed_at` maintained by `TaskProgressService`. Preserve these invariants when editing task/progress code and tests.
- Course rename syncs snapshot columns (`course_name`) on related schedules/tasks/notes; course deletion retains related records with `course_id = null`.
- Course/schedule/task/note requests must validate that a supplied `course_id` belongs to the authenticated user (`Rule::exists(...)->where('user_id', ...)`). Never trust client-supplied `user_id`.
- Forms/controllers use mass-assignment-safe `validated()` arrays plus explicit `user_id` assignment; do not add `$guarded = []` or pass raw request input to `create`/`update`.
- Dates use `Asia/Makassar`; keep deadline/progress logic consistent with `AcademicStatsService` and `TaskProgressService`.

## 4. Attachments & Private Storage

- **Canonical storage path for new uploads:** `storage/app/private/attachments/{uuid}.{ext}` — implemented as disk `local` (root `storage/app/private`) relative path `attachments`. Do **not** use `public` disk and do **not** run `php artisan storage:link` for attachments.
- **Legacy compatibility:** pre-Phase-11 files at `storage/app/private/private/attachments/` (relative `private/attachments`) remain readable and deletable through `AttachmentStorageService::pathFor()`/`delete()`. Do not move or delete existing user files without an approved migration and backup; do not assume legacy files are absent.
- **Serving/authorization:** only authenticated owners can download `/attachments/{id}` (policy `view`) or delete via `DELETE /attachments/{id}` (policy `delete`). Downloads use `Storage::disk('local')->download()` with `X-Content-Type-Options: nosniff`. Never expose private files through a public URL; never rely on Laravel's signed local-disk `storage/{path}` routes for application attachments.
- **Validation:** `TaskRequest` and `NoteRequest` both use `AttachmentRules::rules()`/`messages()`. The stored extension is derived from the validated content type (`guessExtension`) with an allowed-extension fallback, not blindly from the client extension. Allowed types: jpg, jpeg, png, webp, pdf. Empty files and PHP upload errors must produce readable Indonesian messages.
- **Size limit alignment:** application validation, Inertia-shared UI label/client check, PHP `upload_max_filesize`/`post_max_size`, and web-server body limit must agree. Local CLI PHP currently has `upload_max_filesize=2M`, `post_max_size=8M`; 5 MB uploads require owner-approved PHP/web-server config changes (e.g. `8M`/`12M`) or lowering `ATTACHMENT_MAX_SIZE_KB` (e.g. `2048`) consistently. Do not silently edit global PHP/Laragon config; document required restart/reload.
- The local `local` disk has `'serve' => true`, so Laravel registers signed routes `GET|PUT storage/{path}` that require a valid signature for private files (unsigned requests 404 in production). The app's attachment flow does not use these routes; keep it that way.
- When adding upload tests, use `Storage::fake('local')`; cover canonical path, legacy fallback, validation boundaries, owner/other-user access, and scoped deletion.

## 5. Testing & Verification

Run from the repository root with the project's PHP CLI (`php`).

```bash
php artisan test                      # SQLite :memory:, full suite
php artisan test --filter=AttachmentStorageTest
vendor/bin/pint --test                # PHP style check (use vendor/bin/pint to fix)
npm run build                         # production Vite build into public/build
composer audit --no-dev
npm audit --omit=dev
```

- `phpunit.xml` sets `APP_ENV=testing`, SQLite `:memory:`, array cache/session/mail, sync queue. Tests must not depend on the dev MariaDB database, real network, or real mail.
- `tests/Feature/AttachmentStorageTest.php` covers canonical/legacy attachment storage, validation boundaries/types/empty/PHP-upload errors, and extension hardening. `tests/Feature/PasswordResetTest.php` uses `Notification::fake()` to verify the reset notification/token flow without sending mail.
- Optional MariaDB test suite: `vendor/bin/phpunit -c phpunit.mariadb.xml` targets a separate `notelf_v2_test` database (use env/local credentials). **Never** point it at the development or production database; it was not verified in Phase 11 because local MariaDB on `127.0.0.1:3307` was unavailable.
- Do **not** run `npm run build` concurrently with `php artisan test` — Vite clears/rebuilds `public/build`, which can temporarily remove the manifest needed by tests.
- Do not install/upgrade dependencies or framework versions unless explicitly authorized.

## 6. Database Safety

- Local `.env` (untracked) uses `DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=notelf_v2`; local MariaDB may be stopped. Tests run on SQLite `:memory:` independently.
- **Never** run `migrate:fresh`, `migrate:reset`, `db:wipe`, or drop/truncate the development/production database without explicit owner authorization. Do not run `DatabaseSeeder` outside local dev — it creates a dummy user with known credentials.
- Migrations live in `database/migrations/` and create framework tables (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) plus app tables (`courses`, `schedules`, `tasks`, `notes`, `attachments`, `task_progress_logs`). Add new schema changes as new migrations; do not edit applied migrations carelessly.
- Before structural data changes, back up relevant files/DB records; inspect existing rows before migrating attachment paths. During Phase 11 the dev DB was unavailable, so existing attachment records could not be enumerated and legacy files were left untouched.
- Never expose DB credentials or dumps; keep dumps encrypted/access-restricted and outside the web root.

## 7. Frontend Conventions

- Use Inertia page components in `resources/js/Pages/` routed from `routes/web.php`; shared layout `resources/js/Layouts/AppLayout.vue`; reusable modals in `resources/js/Components/`.
- Follow existing Indonesian UI copy, Tailwind utility patterns, and Inertia `<Link>`/`useForm` patterns. For attachments, read `page.props.attachmentLimits` (`maxSizeKb`, `maxSizeMb`, `accept`) instead of hardcoding limits or MIME lists; enforce file size client-side for UX but rely on server validation for security.
- `public/build` is gitignored and must be rebuilt (`npm run build`) after frontend changes or on deployment. `.npmrc` sets `ignore-scripts=true`.
- Escape user content via Vue interpolation; do not introduce `v-html`/`innerHTML`/dynamic eval without review.

## 8. Security Expectations

- Keep CSRF protection enabled for web routes (Laravel web middleware), use policies/ownership checks for every resource, validate all input server-side, avoid raw SQL with user input (the existing `orderByRaw("CASE day ...")` uses only hardcoded strings), and never log credentials, reset tokens, or private file contents.
- Local `.env` uses `APP_ENV=local`, `APP_DEBUG=true`, `MAIL_MAILER=log`: reset links are written to `storage/logs/laravel.log`. Treat local logs as sensitive; never copy them to staging/production or commit them. Production/staging require `APP_ENV=production`/`staging`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, unique `APP_KEY`, and real SMTP (never `log`).
- Password-reset flow: 60-minute token expiry, 60-second creation throttle, 5/min route throttle, anti-enumeration generic response, token deleted after successful reset. Known limitation: resetting/changing password does not invalidate other active sessions/remember tokens.
- Do not modify `.env`, global PHP/Laragon configs, or send real email/perform deployments without explicit owner authorization. Preserve user changes and avoid destructive Git operations; do not commit or push without permission.
- Security work here is internal code/config review + automated tests, not a professional penetration test; document residual risks honestly.

## 9. Deployment & Operational References

- `docs/deployment/deployment-guide.md` — deployment runbook, upload limits, storage/cache/migration/HTTPS/backup/smoke-test/rollback guidance.
- `docs/deployment/smtp-configuration.md` — mail/SMTP configuration, password-reset delivery verification, troubleshooting.
- `docs/deployment/backup-and-restore.md` — DB/attachment backup, isolated restore verification, integrity, permissions, recovery targets/checklist.
- `docs/deployment/staging-deployment-checklist.md` — staging checklist with evidence status per item.
- `docs/phase-5/phase-11-production-readiness-remediation-report.md` — Phase 11 audit, fixes, evidence, classified readiness status, and remaining production blockers.
- Production readiness is **not** established merely because local automated checks pass. Staging deployment, real SMTP delivery, MariaDB migration/restore, backup automation, HTTPS/cookie behavior, and production smoke tests require an authorized staging/production environment and explicit approval.
