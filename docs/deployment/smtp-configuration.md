# NOTELF V2 — SMTP Configuration & Password Reset Mail Runbook

Audience: operator/developer configuring mail delivery for a staging or production environment.  
Scope: Laravel mail configuration, password-reset notifications, TLS options, credential handling, testing, troubleshooting, and production verification for NOTELF V2.

> **Status (Phase 11): DOCUMENTED ONLY for real delivery.** Local `.env` still uses `MAIL_MAILER=log` and was **not** modified. No real SMTP connection or email delivery was attempted or verified, and no real credentials were used. The application-side reset flow was verified with Laravel's `Notification::fake()` (no real email sent) in `tests/Feature/PasswordResetTest.php`. See `docs/phase-5/phase-11-production-readiness-remediation-report.md` for the full evidence and limitations.

---

## 1. Current application and local behavior

Verified in the repository during Phase 11:

- `config/mail.php` defaults to `MAIL_MAILER=log`; it defines the standard `smtp` mailer using `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, and `MAIL_EHLO_DOMAIN` (optional).
- Local `.env` uses `MAIL_MAILER=log`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=2525`. Local password-reset mail is therefore **only written to the Laravel log** (`storage/logs/laravel.log`), not delivered.
- Local logs were observed to contain password-reset links (`reset-password` occurrences). They are development artifacts and must never be copied to staging/production or committed. With `MAIL_MAILER=log`, anyone with log access can reset a local test account.
- Password reset notification: Laravel's default `ResetPassword` notification sends a link built from `APP_URL` and the route `/reset-password/{token}?email=...`.
- Password reset routes (`routes/web.php`):
  - `POST /forgot-password` is throttled to 5 requests per minute per client.
  - `POST /reset-password` is throttled to 5 requests per minute per client.
  - `GET/POST` reset routes are available only to guests (`guest` middleware).
- Token settings (`config/auth.php`, `passwords.users`):
  - **Expiration:** 60 minutes.
  - **Throttle:** 60 seconds between new token creations for the same user.
  - A successful reset deletes the stored token, so the link cannot be reused after success.
- `PasswordResetController::sendResetLink()` always returns the same generic status message (“Jika email terdaftar, tautan reset kata sandi telah dikirim.”) regardless of whether the account exists or the request was throttled. This is intentional anti-enumeration behavior.
- Mail is sent **synchronously** in the request. There are no queued jobs or workers configured in the current application.
- `PasswordResetController` does **not** catch transport exceptions from `Password::sendResetLink()`. If SMTP connection/authentication fails:
  - The exception is not swallowed; it is reported/logged by Laravel and the request can return a 500 response (shown as a generic error page when `APP_DEBUG=false`).
  - The reset token may already have been created before the send fails; a later valid request can generate a new token after the auth throttle window.
  - The user is not told the mail failed (the controller never reaches the generic success message on exception).
- The sent notification content is Laravel's default English reset email (`Reset your password`); it is not customized in this repository.
- The reset flow itself does **not** invalidate other active sessions or remember-me cookies. Changing a password does not log out other devices (the reset callback replaces the password and remember token). Treat this as a residual security limitation; see `docs/phase-5/phase-11-production-readiness-remediation-report.md` Section 10.

### Local log inspection caution

Do not print or paste log contents containing reset links into tickets, chat, documents, or reports. When cleaning local logs or rotating them, treat them as sensitive. Production must **never** use `MAIL_MAILER=log` for real users.

---

## 2. Environment variables

Use placeholders below; replace them only in the target environment's secret manager or untracked `.env`. Never commit real values.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<smtp-username>
MAIL_PASSWORD=<smtp-password>
MAIL_FROM_ADDRESS=<verified-sender@your-domain.example>
MAIL_FROM_NAME="${APP_NAME}"
# Optional: HELO/EHLO domain; defaults to the host part of APP_URL
# MAIL_EHLO_DOMAIN=<your-domain.example>
```

Variable notes:

| Variable | Purpose | Production guidance |
|---|---|---|
| `MAIL_MAILER` | Default transport | Must be `smtp` (or another real transport) in production. `log` only writes the message to logs; `array` is for tests only. |
| `MAIL_SCHEME` | SMTP scheme | Use `smtps` for implicit TLS on port 465, or `smtp` for port 587/STARTTLS. If unset/null, Laravel chooses `smtps` when port is 465, otherwise `smtp`. |
| `MAIL_HOST` | Provider SMTP hostname | Use the exact hostname from the provider, not a guessed IP. |
| `MAIL_PORT` | Provider SMTP port | Common: `465` (implicit TLS) or `587` (STARTTLS). Use the provider's documented port. |
| `MAIL_USERNAME` | SMTP username/API key ID | Store as a secret; some providers use an API key or full email address. |
| `MAIL_PASSWORD` | SMTP password/API key | Store as a secret; never commit, paste into docs, or place in command history. |
| `MAIL_FROM_ADDRESS` | Default `From:` address | Must be on a domain you control and have authorized with the provider; mismatch hurts deliverability. |
| `MAIL_FROM_NAME` | Default `From:` display name | Usually `${APP_NAME}`. |
| `MAIL_EHLO_DOMAIN` | EHLO/HELO domain | Optional; defaults to the host part of `APP_URL`. Set if provider requires a specific domain. |
| `MAIL_URL` | Optional DSN | Not used in the standard NOTELF setup. Avoid mixing it with the individual SMTP variables unless you know how Laravel merges them. |

### TLS configuration

The application uses Laravel/Symfony's SMTP transport (`config/mail.php` has no custom TLS implementation). Options:

1. **Recommended where supported: implicit TLS**
   ```dotenv
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtps
   MAIL_HOST=<smtp-host>
   MAIL_PORT=465
   MAIL_USERNAME=<smtp-username>
   MAIL_PASSWORD=<smtp-password>
   ```
   This establishes TLS before SMTP authentication and does not depend on STARTTLS negotiation.

2. **STARTTLS on port 587**
   ```dotenv
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtp
   MAIL_HOST=<smtp-host>
   MAIL_PORT=587
   ```
   Symfony's SMTP transport enables automatic TLS (`auto_tls`) and upgrades with `STARTTLS` when the server advertises it. `config/mail.php` does not set an explicit `require_tls` option; verify with your provider that STARTTLS is required/enforced, or prefer implicit TLS on port 465. Do not use port 25 for authenticated production submission.

3. **Do not disable certificate verification.** Certificate and hostname verification are enabled by default. If TLS fails, fix the server certificate/CA trust or provider hostname; do not add insecure stream options or ignore certificate errors.

4. **Firewall/egress:** the application server must be allowed outbound TCP to the provider's SMTP host/port. Some hosts block 465/587; confirm before deployment.

5. **Configuration cache:** after changing mail variables, rebuild Laravel's config cache (Section 6). With `config:cache`, mail settings (including `MAIL_PASSWORD`) are serialized into `bootstrap/cache/config.php`; protect `bootstrap/cache/` permissions and never commit or publish it.

---

## 3. Secure credential handling

- Keep `.env` untracked (`.gitignore` ignores `.env`, `.env.backup`, `.env.production`). Commit only placeholders in `.env.example` and docs.
- Prefer your hosting platform's secret manager/environment injection over storing production secrets in a plain web-accessible file. If a `.env` file is required, set restrictive permissions (readable only by the deployment/PHP user) and keep it outside the web root.
- Use a dedicated SMTP user/API key for NOTELF, limited to sending from the authorized domain; rotate credentials after suspected exposure and on staff changes.
- Never place real SMTP passwords in shell commands, CI logs, tickets, or documentation. Avoid `MAIL_PASSWORD` values in error screenshots.
- Do not reuse local credentials or a local `.env` in staging/production.
- If a credential is exposed: rotate it at the provider immediately, update the secret store/environment, refresh caches, and review SMTP/provider logs for unauthorized sends.
- Treat `storage/logs/`, database dumps, and backup files as sensitive: with `MAIL_MAILER=log` they can contain reset links or message bodies.

---

## 4. Password reset flow and failure behavior

1. User submits email to `POST /forgot-password`.
2. Request is validated (`required|email`) and route-throttled (5/min).
3. Laravel looks up the user and, if eligible, creates a token (60-minute expiry, 60-second creation throttle) and sends `ResetPassword` notification synchronously.
4. Controller returns the same generic status message whether the email is unknown, throttled, or handled by the broker. This prevents account enumeration.
5. On successful delivery, the user opens the link to `GET /reset-password/{token}?email=...` and submits password + confirmation to `POST /reset-password` (route-throttled 5/min).
6. Password must be confirmed and at least 8 characters. On success, Laravel updates the password hash, rotates the remember token, deletes the reset token, and redirects to `/login`.
7. Invalid, expired, or already-used tokens return `Token reset tidak valid atau sudah kedaluwarsa.` on the email field.

Important consequences for operations:

- **No queue:** a slow/unreachable SMTP server can make `POST /forgot-password` slow or return a 500. There is no background retry. Configure provider timeouts/monitoring and test failure behavior in staging. If queued mail is added later, a supervised queue worker becomes required (see deployment guide Section 10).
- **No application-level retry:** a failed send is not retried automatically. The user can request a new link after the route/user throttle allows.
- **Anti-enumeration is deliberate:** do not change the controller to expose whether an email exists.
- **Expiry is fixed in config:** 60 minutes in `config/auth.php`. Document any change and test expiry in staging.
- **Existing sessions remain valid after reset:** advise users to log out on shared devices; adding session invalidation is a future hardening item, not implemented in Phase 11.
- **Local log mode is not delivery:** with `MAIL_MAILER=log`, users will never receive the email; only the log gets the link.

---

## 5. Testing procedure

Phase 11 did **not** send real email and did not modify local mail config. Use the following staged approach.

### A. Automated (already locally verified)

`tests/Feature/PasswordResetTest.php` uses `Notification::fake()` to verify:

- A reset notification is sent to an existing user from `POST /forgot-password`.
- The token from the notification resets the password.
- The new password hash matches and the request redirects to login.

Run:

```bash
php artisan test --filter=PasswordResetTest
```

This proves application wiring, **not** SMTP connectivity or deliverability.

### B. Local/log-only wiring check (optional; no real email)

With `MAIL_MAILER=log`, request a reset for a local test account. Confirm the log records the message, then treat the log as sensitive. Do **not** claim mail delivery is verified from this test. Do not configure real provider credentials in the shared local `.env` without authorization.

### C. Staging SMTP test (requires staging environment and authorization)

Only after an authorized staging environment and SMTP credentials exist:

1. Set the staging `.env` values from Section 2 using staging secrets.
2. Rebuild config cache (Section 6) and verify the loaded environment:
   ```bash
   php artisan about --only=environment
   php artisan tinker --execute="echo config('mail.default');"
   ```
   (Do not print passwords.)
3. Request a password reset for an authorized test mailbox. Reference the staging URL in the email link.
4. Confirm the provider accepts the message (provider logs/dashboard) and the mailbox receives it in the inbox (not just spam).
5. Inspect headers: `From`, `Reply-To`/return path as configured, `Subject`, SPF/DKIM/DMARC results if applicable.
6. Complete the reset with the emailed link, log in with the new password, and confirm the old password fails.
7. Verify the link cannot be reused after success.
8. Repeat once with an invalid/expired token and once with an unknown email (generic response expected).
9. Simulate/observe a failure path only in an isolated maintenance window: wrong host/password should produce a logged error and a generic 500 page (with `APP_DEBUG=false`), not a success page claiming delivery. Restore correct staging config afterwards.
10. Verify route throttling by requesting more than 5 resets in a minute (expect 429 on excess requests).
11. Check logs for accidental tokens/passwords or verbose debug output. Remove test logs/messages containing reset links according to policy.

### D. Production verification (requires production authorization)

Only after explicit production deployment approval:

- Send a reset test only to a controlled, authorized production test account/mailbox.
- Verify delivery, branding/sender alignment, expiry, login with new password, and failure logging/monitoring.
- Confirm `APP_ENV=production`, `APP_DEBUG=false`, `MAIL_MAILER` is not `log`, `APP_URL` is HTTPS and matches the link host, and `APP_KEY` is unique.
- Confirm `storage/logs/` does not contain reset links under the production mailer.

---

## 6. Configuration cache operations

After changing mail/environment values on a server:

```bash
php artisan optimize:clear
php artisan optimize
```

`php artisan optimize` rebuilds configuration/route/view caches; the exact equivalent for config alone is `php artisan config:cache`. Always clear/rebuild after `.env` changes or the old cached mail settings remain active. On deployments where `.env` changes only between releases, include cache rebuild in the release script.

---

## 7. Troubleshooting

| Symptom | Likely cause | Safe action |
|---|---|---|
| `POST /forgot-password` returns 500; logs show `TransportException` / connection refused | Wrong host/port, firewall/egress block, provider down, or local server not running | Check host/port and outbound TCP from the app server; verify provider status. Do not print credentials. |
| Authentication failed | Wrong `MAIL_USERNAME`/`MAIL_PASSWORD`, API key rotated, account disabled, or IP restriction | Re-enter secret in secret store/environment, rotate if needed, check provider allowed IPs; rebuild caches. |
| TLS/SSL handshake or certificate error | Wrong scheme/port pairing, missing CA trust, hostname mismatch | Use `smtps` on 465 or `smtp` on 587 per provider; fix server CA bundle/hostname; do not disable verification. |
| Message accepted by SMTP but not in inbox | Spam filtering, missing SPF/DKIM/DMARC, unverified sender/domain, low reputation | Configure DNS records and verify sender domain; inspect provider logs and spam/junk. |
| Reset link points to `http://localhost` or wrong host | `APP_URL` not set to the HTTPS public URL, or config cache stale | Set `APP_URL`, rebuild config cache, and request a new link. |
| Link expired or invalid immediately | Token older than 60 minutes, already used, or email/token mismatch | Request a new link; verify `config/auth.php` expiry/throttle; verify `APP_KEY`/database stable across nodes. |
| 429 Too Many Requests | Route throttle (5/min) or login/reset throttle (60s token creation) | Wait for the window; this is expected abuse protection. Do not disable it without an alternative. |
| Email sent from wrong address/name | `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME` misconfigured or cached | Correct environment values, rebuild caches; check provider sender restrictions. |
| Local user never receives email | Local `MAIL_MAILER=log` | Expected. Use staging SMTP with authorization for real delivery tests; do not treat logged mail as sent. |
| Reset request hangs | Synchronous SMTP timeout/unreachable host | Check provider connectivity; consider firewall/route fix and future queued mail or explicit timeout configuration. |

---

## 8. Production verification checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<production-host>` (no trailing mismatch), unique `APP_KEY`.
- [ ] `MAIL_MAILER=smtp` (not `log`/`array`), provider host/port/scheme verified.
- [ ] Credentials supplied via secret manager or protected `.env`; not in Git, docs, logs, or shell history.
- [ ] `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME` authorized by provider; SPF/DKIM/DMARC configured for the sending domain.
- [ ] Outbound SMTP traffic allowed; TLS certificate verification left enabled.
- [ ] `php artisan optimize:clear && php artisan optimize` run after final `.env`; config cache protected.
- [ ] Password reset email delivered to an authorized test mailbox; link uses HTTPS production host.
- [ ] Reset completes login with new password; old password rejected; token cannot be reused.
- [ ] Invalid/expired/unknown email cases behave safely and throttle limits remain active.
- [ ] SMTP failure path monitored/logged without exposing secrets or reset links to unauthorized users.
- [ ] Local/staging logs, `.env`, and test emails containing reset links are not copied to production or committed.
- [ ] Runbook owner and escalation contact identified for mail delivery incidents.

> **Phase 11 classification:** SMTP configuration and verification are **DOCUMENTED ONLY**; real delivery, provider credentials, DNS/authentication, staging/production verification remain **BLOCKED** until an authorized mail provider and environment are available.
