# NOTELF V2 — Backup & Restore Runbook

Audience: operator/developer responsible for backups, restore drills, and recovery of a staging or production NOTELF V2 deployment.  
Scope: MariaDB database, private attachments, application secrets/configuration, integrity verification, isolated restore verification, recovery targets, and operational checklist.

> **Status (Phase 11): DOCUMENTED ONLY.** No production or staging backup was scheduled or executed, no destructive restore was run, and no restore was executed against the local development database (which was unavailable on `127.0.0.1:3307` during Phase 11 anyway). Commands below are runbook examples to validate in an authorized staging/isolated QA environment. They have not been executed against real NOTELF data. No backup engineering or RPO/RTO guarantee is established by this document alone.

---

## 1. Scope and backup inventory

Back up all of the following together as one recoverable set:

| Item | Source | Why |
|---|---|---|
| Database | MariaDB/MySQL database configured by `DB_DATABASE` (local database name `notelf_v2`; production name per `.env`) | Authoritative records: users, courses, schedules, tasks, notes, task progress logs, attachment metadata, sessions/cache/jobs tables. |
| Private attachments | Entire `storage/app/private/` directory | Canonical new uploads are in `storage/app/private/attachments/`; legacy uploads may still be in `storage/app/private/private/attachments/`. Both must be preserved. |
| Secrets/configuration | Secret manager entries or a protected copy of `.env` (never in Git or public storage) | Needed to reconstruct `APP_KEY`, DB credentials, SMTP credentials, `APP_URL`, and session/cookie settings. Losing `APP_KEY` invalidates sessions and encrypted data. |
| Application release | Git commit SHA/tag or release artifact, including built `public/build/` if not rebuilt during recovery | Needed to run the matching code and schema. |
| Operational metadata | Backup manifest (timestamp UTC, app commit, DB name, file counts/sizes, SHA-256 checksums, encryption/key reference) | Makes integrity checks and restore traceable. |

Not required as authoritative data: `storage/logs/`, `storage/framework/cache/`, `storage/framework/sessions/`, `storage/framework/views/`, `bootstrap/cache/`, and `node_modules/` can be regenerated. **Do not** delete them on a live system as part of backup; just exclude them from the backup payload if you back up a narrower path. Logs may contain sensitive reset links under local `MAIL_MAILER=log`; treat any log archive as sensitive.

### Attachment storage paths (Phase 11)

- **New/canonical uploads:** `storage/app/private/attachments/{uuid}.{ext}`.
- **Legacy compatibility:** `storage/app/private/private/attachments/{uuid}.{ext}` remains readable/deletable through `AttachmentStorageService`; existing files were not moved in Phase 11.
- The database stores only `stored_name` (filename), `original_name`, `mime_type`, `size_bytes`, and the polymorphic owner reference. It does not store an absolute path. Restoring files into the same relative paths under `storage/app/private/` is therefore required.
- **Never** back up attachments to a web-accessible directory (anything under `public/`), and never rely on `php artisan storage:link` for private files.

---

## 2. Backup storage and naming

- Write backups **outside the application root and outside the web root**, preferably to encrypted off-site/object storage with versioning or object lock.
- Use a dedicated backup location/account with least privilege and separate credentials from the application DB user. The application runtime user should not be able to delete/overwrite all backup generations if that can be avoided by infrastructure design.
- Restrict permissions (for example Linux `umask 077`/mode `600` files, `700` directory; Windows restrict NTFS ACLs to the backup/service account).
- **Do not overwrite existing backup files.** Every run creates a new timestamped file; retention cleanup should be a separate, reviewed policy operation.
- Naming convention (UTC timestamp, environment, item, optional commit):
  - `notelf-<env>-db-YYYYMMDDTHHMMSSZ.sql.gz`
  - `notelf-<env>-attachments-YYYYMMDDTHHMMSSZ.tar.gz`
  - `notelf-<env>-manifest-YYYYMMDDTHHMMSSZ.txt`
  - Optional checksum files `*.sha256`.
- Never include credentials or encryption keys in filenames, manifests, or alongside unencrypted backups. Use your platform's encryption at rest plus transport encryption; keep key management separate.

### Database client tools

Use `mariadb-dump` (or a supported `mysqldump` client) and `mariadb` available in the target environment. Match the client to the server version where practical, and verify each tool with its version command before use. Do not rely on workstation-specific executable paths or assume a local tool was used to perform a backup.

---

## 3. Consistent backup procedure

### 3.1 Prepare credentials safely

Create a MariaDB option file outside the repository, readable only by the backup operator (for example `/etc/notelf/backup-client.cnf` or a protected Windows path). Example placeholders:

```ini
[client]
host=<db-host>
port=<db-port>
user=<backup-user>
password=<backup-password>
```

Set restrictive permissions (`chmod 600` / Windows ACL). Pass the option file with `--defaults-extra-file=<path>` as the **first** option to avoid exposing the password in process arguments/history. The backup user needs read access (`SELECT`, `LOCK TABLES` if needed, `SHOW VIEW`, `TRIGGER`, `EVENT` if used; `--single-transaction` reduces locking for InnoDB) but not write privileges. Confirm with your DBA for your MariaDB/MySQL setup.

### 3.2 Quiesce writes for a consistent snapshot

Database rows and physical files can diverge if users upload/delete attachments during the backup window. For a consistent backup:

1. Announce/maintain a short backup window.
2. Stop application writes or put the app into maintenance mode (`php artisan down` with an allowed operator IP/secret) so web users cannot upload or delete files while copying. (Maintenance mode does not stop direct DB clients; coordinate with operators.)
3. Run the database dump and attachment archive consecutively while writes are paused.
4. Record checksums and counts, then bring the app back (`php artisan up`) after the backup completes and is verified.

If a zero-downtime consistent snapshot is impossible, dump the database first and archive attachments immediately afterward. This minimizes missing files for rows that exist in the dump; it may leave **orphan files** (files uploaded after the dump) which are recoverable/unused and can be reconciled later. **Never** rely on this ordering as a guarantee during a high-write window.

### 3.3 Database backup examples (examples; not executed in Phase 11)

**Bash/Linux (recommended pattern):**

```bash
set -euo pipefail
TS="$(date -u +%Y%m%dT%H%M%SZ)"
BACKUP_ROOT="<backup-root>"
mkdir -p "$BACKUP_ROOT"
chmod 700 "$BACKUP_ROOT"

mariadb-dump \
  --defaults-extra-file="<path-to-client-option-file>" \
  --single-transaction \
  --quick \
  --routines \
  --triggers \
  --hex-blob \
  --default-character-set=utf8mb4 \
  "<database-name>" \
  | gzip -9 > "$BACKUP_ROOT/notelf-<env>-db-$TS.sql.gz"
```

Notes:

- `--single-transaction` provides a consistent InnoDB snapshot without locking tables; it does not make non-transactional tables (if any exist) snapshot-consistent. NOTELF's application tables use InnoDB by default.
- `--routines --triggers` is included for completeness; adapt if your DB user lacks privileges or no routines/triggers exist.
- `set -o pipefail` (included in `set -euo pipefail`) is essential so a failed `mariadb-dump` does not silently produce an empty/short gzip file.
- Do not use `--all-databases` unless you specifically need system schemas; dump the NOTELF database (and any additional databases your deployment uses) explicitly.

**PowerShell/Windows example (validate paths on the target host):**

```powershell
$ErrorActionPreference = 'Stop'
$ts = (Get-Date).ToUniversalTime().ToString('yyyyMMddTHHmmssZ')
$backupRoot = '<backup-root>'
New-Item -ItemType Directory -Force -Path $backupRoot | Out-Null

$dumpPath = Join-Path $backupRoot "notelf-<env>-db-$ts.sql"
$dumpTool = (Get-Command mariadb-dump.exe -ErrorAction Stop).Source
& $dumpTool `
  --defaults-extra-file='<path-to-client-option-file>' `
  --single-transaction --quick --routines --triggers --hex-blob `
  --default-character-set=utf8mb4 --result-file=$dumpPath '<database-name>'
if ($LASTEXITCODE -ne 0) { throw "mariadb-dump failed with exit code $LASTEXITCODE" }

# Compress with an approved tool; Compress-Archive is built in on Windows PowerShell.
Compress-Archive -Path $dumpPath -DestinationPath "$dumpPath.zip" -CompressionLevel Optimal
# Keep the compressed file and remove the temporary uncompressed copy only after verification.
Get-FileHash "$dumpPath.zip" -Algorithm SHA256 | Out-File "$dumpPath.zip.sha256"
```

> The PowerShell compression/checksum commands are examples only; verify your PowerShell version and the exact tool output format before automating deletion of the uncompressed file. The important rule is: retain a verified, encrypted backup artifact and checksum.

### 3.4 Attachment backup examples (examples; not executed in Phase 11)

**Bash/Linux:**

```bash
set -euo pipefail
TS="$(date -u +%Y%m%dT%H%M%SZ)"
BACKUP_ROOT="<backup-root>"
APP_ROOT="<app-root>"

tar -czf "$BACKUP_ROOT/notelf-<env>-attachments-$TS.tar.gz" \
  -C "$APP_ROOT/storage/app" private
```

This archives `storage/app/private/` including both `attachments/` and any legacy `private/attachments/`. It intentionally includes the private storage tree only; it does not include the public `storage/app/public` symlink target. If your deployment uses a different private disk root, verify `config/filesystems.php` and back up that root instead.

**PowerShell/Windows example:**

```powershell
$ts = (Get-Date).ToUniversalTime().ToString('yyyyMMddTHHmmssZ')
$backupRoot = '<backup-root>'
$appRoot = '<app-root>'
& tar.exe -czf (Join-Path $backupRoot "notelf-<env>-attachments-$ts.tar.gz") -C (Join-Path $appRoot 'storage\app') 'private'
if ($LASTEXITCODE -ne 0) { throw "Attachment archive failed with exit code $LASTEXITCODE" }
```

Windows includes `tar.exe` with modern Windows 10/11 builds; confirm on the target host or use an approved archiver. Do not create the archive inside `storage/` or `public/`.

### 3.5 Manifest and checksums

For every backup set, record a manifest (store it with the backup, and mirror the timestamp in the filename):

- UTC timestamp, environment, application commit SHA, database name/server version.
- Database dump filename, size, SHA-256 checksum.
- Attachment archive filename, size, SHA-256 checksum.
- Counts: `attachments` rows in DB; file counts and total bytes under canonical and legacy attachment directories; user/task/note/course counts if helpful.
- Client/operator identity and restore-drill status.

Checksum examples:

```bash
sha256sum "$BACKUP_ROOT"/*.sql.gz "$BACKUP_ROOT"/*.tar.gz
gzip -t "$BACKUP_ROOT"/notelf-<env>-db-*.sql.gz
tar -tzf "$BACKUP_ROOT"/notelf-<env>-attachments-*.tar.gz >/dev/null
```

On Windows:

```powershell
Get-FileHash '<backup-file>' -Algorithm SHA256
tar.exe -tf '<attachments-archive>.tar.gz' | Select-Object -First 20
```

### 3.6 Database counts / integrity queries (read-only; examples)

Run against the source before/after backup (read-only, never destructive):

```sql
SELECT COUNT(*) AS users FROM users;
SELECT COUNT(*) AS courses FROM courses;
SELECT COUNT(*) AS schedules FROM schedules;
SELECT COUNT(*) AS tasks FROM tasks;
SELECT COUNT(*) AS notes FROM notes;
SELECT COUNT(*) AS attachments FROM attachments;
SELECT COUNT(*) AS task_progress_logs FROM task_progress_logs;
SELECT COUNT(*) AS missing_metadata FROM attachments WHERE stored_name IS NULL OR stored_name = '';
```

Compare the backup's attachment count with the file listing under both attachment directories. Some mismatches are explainable (legacy orphan files, failed cleanup, files created after dump), but every mismatch should be recorded and investigated rather than silently deleted.

---

## 4. Restore procedure (isolated validation first)

> **Never restore over a live database or live attachment directory without explicit production authorization, a verified backup, and a written rollback decision.** Never run any restore against the local development database as a test; use an isolated QA database and isolated storage directory instead. No restore was executed during Phase 11.

### 4.1 Isolated QA restore (recommended verification method)

1. Provision an isolated database (new name, e.g. `notelf_v2_restore_qa_<timestamp>`) and isolated storage directory outside the app's real `storage/app/private/` (for example `<isolated-storage-root>\storage-app-private-<timestamp>`). Never reuse a development or production database.
2. Decrypt/copy the chosen backup set into the isolated environment; verify checksums and `gzip -t`/archive listing.
3. Restore the database into the **isolated** database only:
   ```bash
   mariadb --defaults-extra-file="<path-to-client-option-file>" \
     "<isolated-database-name>" < "<path-to-dump>.sql"
   ```
   For a `.sql.gz`: `gzip -dc "<dump>.sql.gz" | mariadb --defaults-extra-file="..." "<isolated-database-name>"`.
   On Windows PowerShell, avoid shell `<` redirection; use `cmd /c` or the client's input option/redirect carefully, or decompress and import via an approved MariaDB client method. Verify the exit code and number of rows after import.
4. Point an isolated copy of the application/release (or an isolated QA environment file) at the isolated DB and isolated storage directory. Do **not** edit the shared local `.env` to point at the restore target.
5. Verify schema/migrations and counts:
   ```bash
   php artisan migrate:status
   ```
   Then compare key table row counts against the backup manifest. Do not run `migrate:fresh`, `migrate:reset`, `db:wipe`, or `db:seed` during verification.
6. Restore attachments from the archive into the isolated storage directory, preserving relative paths (`attachments/` and, if present, `private/attachments/`). Do not overwrite the live `storage/app/private/`.
7. Verify file ownership/permissions for the isolated runtime user, then run the smoke tests in Section 4.4 against the isolated environment.
8. Record the result (pass/fail, counts, screenshots/log excerpts without secrets or reset tokens). If verification fails, leave the live environment untouched and discard/retain the isolated copy according to policy.

### 4.2 Production restore (only with incident authorization)

1. Freeze writes / put the app in maintenance mode; announce incident status.
2. Confirm the target backup set (timestamp, checksum, manifest, reason).
3. Preserve the current failing state before overwriting anything when feasible (for example snapshot/rename the old DB and storage directory, or restore into new isolated targets and switch configuration/cutover). Never overwrite the only copy of live data or existing backups.
4. Create/provision the target DB and dedicated DB user if needed.
5. Restore the database dump into the target DB (confirm empty target or intended replacement with incident owner; do not drop production tables casually).
6. Restore attachments into a fresh storage directory with correct ownership; do not merge unknown files blindly over live files. Keep legacy `private/attachments/` if present in the backup.
7. Ensure `.env`/secrets (including `APP_KEY`) match the backup environment. A different `APP_KEY` invalidates sessions/encrypted state.
8. Clear and rebuild caches only after configuration is final:
   ```bash
   php artisan optimize:clear
   php artisan optimize
   ```
   Rebuild/ship frontend assets (`npm ci && npm run build`) if `public/build` is missing or not part of the release artifact.
9. Run health/smoke checks (Section 4.4), monitor logs, then exit maintenance mode.

### 4.3 File permissions after restore

- `storage/` and `bootstrap/cache/` writable by the PHP/web process (follow server policy; e.g. shared group with setgid directories).
- `storage/app/private/` readable/writable by PHP only; **not** web-accessible; do not create a public `storage:link` for it.
- Backups and `.env` restricted to the deployment/backup user; never world-readable.
- Verify the restored relative layout: canonical `storage/app/private/attachments/` and legacy `storage/app/private/private/attachments/` if present. Do not move legacy files during an incident restore; the application resolves both.

### 4.4 Post-restore smoke tests

Run in the isolated QA or authorized production-restored environment:

- [ ] `GET /up` returns 200 over the intended HTTPS URL.
- [ ] Login/logout works for a test user; guest `/` redirects to `/login`; registration works if enabled.
- [ ] User A sees only their own courses/schedules/tasks/notes/recap/calendar/insights; User B cannot access User A's records or `/attachments/{id}` (expect 403).
- [ ] Existing attachment metadata renders; owner can download a restored file with `X-Content-Type-Options: nosniff`; a missing file returns 404 without exposing internals.
- [ ] Upload a small allowed file in the isolated environment: stored under canonical `attachments/`, owner-only download works, no public URL exposes it.
- [ ] Create/update/delete a course/schedule/task/note and progress log works; database writes persist.
- [ ] Password reset request reaches the intended mail path (in isolated staging use authorized test mailbox; do not send real mail from local), token works once, expiry/throttle behavior remains intact.
- [ ] `APP_DEBUG=false` hides exception details; logs show no unexpected errors and contain no plaintext secrets/reset links.
- [ ] Backup and restore evidence is recorded (operator, timestamp, backup path/checksum, results, follow-up actions).

---

## 5. Recovery objectives (configurable operational targets)

The following are **suggested operational targets to agree with the product owner**, not established guarantees and not verified by Phase 11. Set actual values in your operations plan after measuring backup duration, restore duration, and acceptable data loss.

| Objective | Suggested starting target (example only) | How to make it real |
|---|---|---|
| **RPO** (maximum acceptable data loss) | e.g. ≤ 24 hours (daily backup); tighter (e.g. 1 hour) requires more frequent DB dumps/binlogs and storage snapshots | Automate backups at the chosen cadence, monitor success/failure, store off-site, test restores regularly. |
| **RTO** (target recovery time) | e.g. ≤ 4 hours for a small deployment | Measure an isolated restore drill end-to-end; automate provisioning and document credentials/contacts. |
| **Backup retention** | e.g. daily × 14 days, weekly × 8 weeks, monthly × 12 months (adjust to policy/compliance) | Configure lifecycle rules; verify restores from each retention tier; never overwrite existing generations. |
| **Restore drill frequency** | e.g. quarterly, plus after major schema change | Calendar an isolated QA restore using the runbook and record evidence. |

Because NOTELF uses local private disk storage and a single MariaDB database, the database and attachment backup cadence must be coordinated: a DB row without its file (or a file without its row) is an inconsistent recovery point. Uploads/deletes between backups can be lost within the RPO window.

---

## 6. Recovery checklist

- [ ] Incident/restore authorized; target environment and backup timestamp confirmed.
- [ ] Current live environment frozen/maintenance mode; current data preserved before overwrite where feasible.
- [ ] Backup files retrieved from secure storage; checksums and archive integrity verified.
- [ ] Isolated QA restore completed before live cutover whenever feasible.
- [ ] Target DB/user created or confirmed; dump imported with exit code 0; `php artisan migrate:status` matches code.
- [ ] Attachments restored to correct private storage path with both canonical and legacy compatibility; permissions verified; not under `public/`.
- [ ] `.env`/secret manager provides matching `APP_KEY`, `APP_URL`, DB/SMTP credentials; `APP_DEBUG=false` in production.
- [ ] `php artisan optimize:clear && php artisan optimize` run after config is final; built assets present (`public/build/manifest.json`).
- [ ] Smoke tests passed (health, auth, per-user visibility, CRUD, attachments owner/403, password reset path, logs clean).
- [ ] Restore evidence recorded (operator, timestamps, backup/checksum, results, deviations).
- [ ] Backup schedule/retention/RPO/RTO and monitoring/alerting confirmed with owner; failure alerts and escalation contacts documented.
- [ ] Local dev DB and existing user attachment files were not touched by verification.

> **Phase 11 classification:** Backup/restore procedures are **DOCUMENTED ONLY**. Automated backup scheduling/encryption/off-site storage, restore drills, and agreed RPO/RTO are **BLOCKED** on an authorized staging/production environment and operations ownership. No restore was executed against development data.
