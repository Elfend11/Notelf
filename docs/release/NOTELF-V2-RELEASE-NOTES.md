# NOTELF V2 — Release Notes

## Release Identifier

**NOTELF V2 Release Candidate 1 (RC1)**  
Release preparation date: 1 January 2027  
Repository: `Elfend11/Notelf` (`main` branch)  
Commit basis: `7731be4` — *Complete NOTELF V2 stabilization and deployment readiness*

> Status: **Release Candidate**. This is not a production deployment announcement. Production readiness requires the prerequisites in the deployment guide and the completion of real-environment validation listed below.

---

## Project Overview

NOTELF V2 is a personal academic productivity web application for students, built as a Laravel 13 monolith with an Inertia.js + Vue 3 frontend and Vite/Tailwind CSS asset pipeline. Each authenticated user has isolated academic data (courses, schedules, tasks, progress logs, notes, attachments) scoped by `user_id` and protected by ownership policies. The application uses `Asia/Makassar` as its timezone and Indonesian UI copy.

Release documentation set:

- `README.md` — setup, development, testing, build, and known limitations.
- `docs/deployment/deployment-guide.md` — production deployment runbook.
- `docs/phase-5/phase-8-full-application-browser-qa-report.md` — browser QA evidence.
- `docs/phase-5/phase-9-final-stabilization-report.md` — stabilization and deployment readiness audit.
- `docs/release/phase-10-final-handover-report.md` — final handover report.

---

## Implemented Features

All items below were verified against the current backend routes/controllers/services/policies and Vue pages/components, plus existing automated tests and Phase 8 browser QA evidence:

1. **Authentication & Profile Management** — register, login, logout, forgot/reset password, profile name/email update, password change, session auth, guest/auth route separation, per-email+IP login throttling, and route throttles for register/forgot/reset password.
2. **Dashboard** — time-based greeting, today's schedule, active/pending tasks with overdue indication, recent notes, monthly/overall summary metrics, and quick actions/modals.
3. **Course Management** — per-user course CRUD, detail page with related schedules/tasks/notes, unique course name per user, metadata (`code`, `lecturer`, `sks`, `semester`, `description`), rename snapshot sync, and delete behavior that keeps related records with `course_id` cleared.
4. **Schedule Management** — weekly schedule CRUD (Monday–Sunday), time-order validation, overlap/conflict detection per day, room/lecturer fields, and course association.
5. **Task Management** — task CRUD with deadline, course association/snapshot, status (`belum`, `sedang`, `menunggu`, `selesai`), filters by status/course, search, sorting, complete toggle, and attachments.
6. **Task Progress Tracking** — 0–100% progress with `100% ⇔ selesai` invariant, `completed_at`, progress bar/status badges, and transactional progress updates.
7. **Daily Progress Logs** — daily log form (`log_date`, `progress`, `activity`, `result`, `obstacle`, `next_plan`) saved in a transaction with task progress update, plus chronological timeline per task.
8. **Monthly Task Recap** — month navigation, monthly summary, per-course breakdown, 6-month trend, and task list for the selected month.
9. **Academic Calendar** — month/week/day views, schedule and task deadline/completion events, month navigation, summary counts, and event detail panel.
10. **Course-Based Notes** — note CRUD, title/content search, course filter, preservation of original `note_date` on update, and attachments.
11. **Attachments** — private local-disk storage, single attachment per task/note, MIME allowlist (`jpg`, `jpeg`, `png`, `webp`, `pdf`), application limit `max:5120` (5 MB), owner-only authenticated download with `X-Content-Type-Options: nosniff`, and delete. *(Subject to known upload limitations below.)*
12. **Academic Productivity Insights** — task totals, on-time/late completion, overdue/upcoming counts, 30-day active log days, 8-week activity series, per-course metrics, current-month summary, and generated insight statements.

---

## Security Improvements

- Ownership isolation across all module resources via `user_id` query scoping and policies (`AttachmentPolicy`, `CoursePolicy`, `NotePolicy`, `SchedulePolicy`, `TaskPolicy`); cross-user IDOR covered by automated tests and Phase 8 browser security QA (42 assertions / 34 scenarios passed).
- Session-based authentication with session regeneration on login/register and session invalidation + CSRF token regeneration on logout.
- CSRF protection through Laravel web middleware; no CSRF exemptions introduced.
- Rate limiting: login custom limiter (5 failed attempts / 60 seconds keyed by email+IP), guest route throttles for register (10/min/IP), forgot-password (5/min/IP), and reset-password (5/min/IP) added in Phase 9.
- Server-side validation and ownership-checked `Rule::exists` for course associations; explicit model fillable/hidden attributes; server-controlled `user_id`.
- Private attachments: stored under `storage/app/private/private/attachments` (outside `public/`), UUID filenames, MIME allowlist, authenticated owner-only download route with `nosniff`, no public disk URLs or `storage:link` dependency; `.php` upload rejection tested; Phase 9 added orphan-file cleanup on failed DB record creation.
- Secrets hygiene: `.env` ignored and absent from repository history; `.env.example` contains only placeholders; no production/application credentials tracked. Dependency audit: `composer audit --no-dev` no advisories; `npm audit --omit=dev` 0 vulnerabilities.

---

## Technical Improvements

- **Phase 8 responsive fixes:** workspace width at ≤1023px, compact calendar labels/wrapping, schedule row wrapping, file input width constraints, verified across 7 viewports (118 responsive checks + 7 table checks, empty-user QA, regression 48 assertions / 9 steps, visual checks; 0 browser errors).
- **Phase 7/8 UI refinements:** sidebar spacing, monthly recap and dashboard polish, task/progress UI refinements, Inertia `useForm` `progress` field conflict resolution via `progress_value` + transform mapping.
- **Phase 9 stabilization:** guest auth route throttling, attachment orphan cleanup, Pint formatting brought to pass (`bootstrap/app.php`, security test), deployment guide authored, full stabilization report authored.
- **Configuration/reproducibility:** Composer scripts (`setup`, `dev`, `test`), `composer.lock` and `package-lock.json` present; `.npmrc` enforces `ignore-scripts=true`; README refreshed in Phase 10 to match actual modules, stack, setup, and known limitations.
- **Known technical debt retained:** duplicate Dashboard/Recap queries and optional index gaps, eager single-bundle frontend, unused Welcome view/page/CSS selectors, double `private` attachment path, default error pages, synchronous password-reset mail (no queue workers/scheduler currently required).

---

## Testing Evidence

Final Phase 10 verification (run sequentially; tests were not run concurrently with the Vite build):

| Check | Command | Result |
|---|---|---|
| Automated tests | `php artisan test` | **PASS** — 40 tests, 40 passed, 1,095 assertions (~5.2 s) |
| Production build | `npm run build` | **PASS** — Vite 8.4.6, 602 modules, built in 996 ms |
| Build assets | `public/build/manifest.json` | 0.33 kB (gzip 0.16 kB) |
| Build assets | `public/build/assets/app-CvMPUHmt.css` | 66.12 kB (gzip 14.52 kB) |
| Build assets | `public/build/assets/app-DLvhv7oi.js` | 306.61 kB (gzip 88.93 kB) |
| Code style | `vendor/bin/pint --test` | **PASS** |
| PHP dependency audit | `composer audit --no-dev` | No security vulnerability advisories (exit 0) |
| npm production audit | `npm audit --omit=dev` | found 0 vulnerabilities (exit 0) |

Additional evidence retained:

- **Phase 8 browser QA:** security 42 assertions / 34 scenarios PASS; responsive 118 checks + 7 table checks PASS; empty-user 63 page checks + 18 nav checks PASS; targeted regression 48 assertions / 9 steps PASS; visual 6 checks PASS; 0 browser console/network errors.
- **Phase 9 audit:** static review of backend/frontend/database/security/environment/upload/performance/deployment; findings and fixes recorded in `docs/phase-5/phase-9-final-stabilization-report.md`.
- **Test environment:** default `phpunit.xml` uses SQLite `:memory:` with array cache/session/mail. Local development/QA browser evidence used MariaDB 11.4.14.

---

## Technology Stack

- PHP `^8.3` (verified with 8.5.5), Composer 2.x
- Laravel Framework `^13.17` (installed 13.50.0)
- Inertia.js: `inertiajs/inertia-laravel ^3.8`, `@inertiajs/vue3 ^3.12.0`
- Vue `^3.5` (installed 3.5.48)
- Vite `^8` (installed 8.4.6), `laravel-vite-plugin`, `@vitejs/plugin-vue`
- Tailwind CSS `^4` via `@tailwindcss/vite`
- MariaDB 11.4.14 local/QA (Laravel config supports MariaDB/MySQL/PostgreSQL/SQLite; tests use SQLite in-memory)
- PHPUnit 12 / Laravel Pint dev tooling; Node v24.16.0 / npm 11.13.0 verified for build

---

## Known Limitations

Preserved and explicitly carried into RC1:

1. Local PHP `upload_max_filesize` is **2M** (`post_max_size=8M`), while application validation/UI allows **5 MB** (`max:5120`). Files larger than 2 MB do not work in the current environment, and 5 MB upload has **not** been verified as working.
2. Production upload configuration must be adjusted (e.g., `upload_max_filesize=8M`, `post_max_size=12M`, matching web server body limit) and verified with real upload testing — or the app limit/UI lowered consistently to 2 MB.
3. Attachment storage path currently contains a duplicate private segment: effective path `storage/app/private/private/attachments` (functional and private, but naming debt; any normalization needs file migration).
4. Production readiness requires actual production credentials and configuration: `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, HTTPS `APP_URL`, secure session cookie, database credentials, SMTP credentials, writable `storage/`/`bootstrap/cache/`, caches, backups, monitoring.
5. Real SMTP/mail delivery must be tested; local `MAIL_MAILER=log` only writes password-reset emails to logs and does not deliver them.
6. No production deployment has been performed; all verification is local/QA.
7. No professional penetration test has been performed; security review is internal static review, automated tests, and browser QA.

Additional limitations/technical debt documented in handover and Phase 9 reports: no email verification/2FA, sessions not explicitly invalidated on password reset/change, local disk-only attachments, synchronous password-reset email, duplicate queries/index gaps, eager single-bundle frontend, single hardcoded timezone `Asia/Makassar`, no custom error pages, unused Welcome files/CSS selectors, and stale generic agent bootstrap files (`AGENTS.md`/`CLAUDE.md` referencing Laravel Boost which is not installed).

---

## Production Prerequisites

Before promoting RC1 to production, complete the deployment runbook (`docs/deployment/deployment-guide.md`), including:

1. Provision production server/runtime with supported PHP, required extensions, web server document root `public/`, HTTPS/TLS, and rewrite/blocking rules.
2. Configure production `.env` with real secrets/credentials, `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, real DB and SMTP settings, reduced `LOG_LEVEL`.
3. Create MariaDB/MySQL database (`utf8mb4`) and least-privilege user; install dependencies (`composer install --no-dev --optimize-autoloader`), build assets (`npm ci && npm run build`), run `php artisan migrate --force`, and cache config/routes/views.
4. Align PHP/web-server upload limits with the advertised limit or lower the app rule; test real uploads near the limit on the target SAPI.
5. Set writable storage permissions, confirm private attachments are not publicly exposed, and set up backups for database + `storage/app/private` + secret storage, with a restore test.
6. Verify real password-reset email delivery over SMTP and run post-deploy smoke tests (auth, CRUD modules, attachments, calendar/recap/insights, `/up`, security cookies/headers).
7. Set up log rotation/monitoring/alerting and uptime check on `/up`. No queue worker or scheduler is required for current features; add them if queued jobs/scheduled commands are introduced later.
8. Commit the Phase 10 README/release documentation changes in Git if desired; no commit/push is performed automatically by Phase 10. *(Phase 8/9 code and reports are already committed in `7731be4` and synchronized with `origin/main` at the time of audit.)*
