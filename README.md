# NOTELF V2 — Your Academic Space

Aplikasi produktivitas akademik mahasiswa berbasis **Laravel 13 + Inertia.js + Vue 3 + Tailwind CSS + Vite**, dengan database yang dikonfigurasi untuk **MariaDB/MySQL** (lingkungan pengembangan/QA menggunakan MariaDB 11.4.14). Setiap pengguna memiliki ruang data akademiknya sendiri (courses, schedules, tasks, notes, progress logs, attachments) yang terisolasi berdasarkan `user_id`.

Dokumen ini menjelaskan cara menyiapkan, menjalankan, menguji, dan mem-build project. Untuk deployment lihat [`docs/deployment/deployment-guide.md`](docs/deployment/deployment-guide.md), [`docs/deployment/staging-deployment-checklist.md`](docs/deployment/staging-deployment-checklist.md), [`docs/deployment/smtp-configuration.md`](docs/deployment/smtp-configuration.md), dan [`docs/deployment/backup-and-restore.md`](docs/deployment/backup-and-restore.md). Untuk hasil audit, remediasi, dan batasan rilis lihat [`docs/release/phase-14-final-release-audit-report.md`](docs/release/phase-14-final-release-audit-report.md), [`docs/phase-5/phase-9-final-stabilization-report.md`](docs/phase-5/phase-9-final-stabilization-report.md), [`docs/release/NOTELF-V2-RELEASE-NOTES.md`](docs/release/NOTELF-V2-RELEASE-NOTES.md), dan [`docs/release/phase-10-final-handover-report.md`](docs/release/phase-10-final-handover-report.md).

---

## 1. Gambaran Project

NOTELF V2 adalah aplikasi web produktivitas akademik pribadi untuk mahasiswa:

- Mengelola mata kuliah, jadwal kuliah mingguan, tugas dengan progres dan log harian, catatan per mata kuliah, lampiran privat, kalender akademik, rekap bulanan, dan insights produktivitas.
- Menggunakan Laravel sebagai backend monolit dengan Inertia.js + Vue 3 sebagai frontend SPA-like (tanpa API terpisah).
- Autentikasi berbasis session Laravel; seluruh data modul dibatasi ke pengguna yang login melalui policy/ownership check.
- Zona waktu aplikasi: `Asia/Makassar` (hardcoded di `config/app.php` dan perhitungan tanggal); locale default `en` (pesan validasi Laravel Inggris dengan nama atribut Indonesia); UI berbahasa Indonesia.

---

## 2. Fitur Utama (Sesuai Implementasi Saat Ini)

- **Autentikasi & Profil:** register, login, logout, forgot/reset password (email reset mengikuti konfigurasi mailer; lokal hanya ditulis ke log), ubah nama/email, dan ubah kata sandi (wajib kata sandi saat ini, konfirmasi, minimal 8 karakter). Rate limit login (5 percobaan gagal/60 detik per email+IP) serta throttle route untuk register (10/menit), forgot-password (5/menit), dan reset-password (5/menit).
- **Dashboard (`/`):** sapaan berbasis waktu, jadwal hari ini, tugas aktif/belum selesai terdekat, catatan terbaru, ringkasan bulan berjalan dan keseluruhan (total, selesai, terlambat, completion rate, avg progress), jumlah overdue/pending/in-progress, serta akses cepat ke modal pembuatan data/log progres.
- **Manajemen Mata Kuliah (`/courses`, `/courses/{id}`):** CRUD mata kuliah (nama unik per user, kode, dosen, SKS, semester, deskripsi), halaman detail dengan jadwal/tugas/catatan terkait, rename menyinkronkan snapshot `course_name`, delete mempertahankan data terkait dengan mengosongkan `course_id`.
- **Manajemen Jadwal (`/schedules`):** CRUD jadwal per hari (Senin–Minggu), validasi urutan jam, deteksi bentrok jadwal pada hari yang sama, ruang/dosen, dan relasi ke mata kuliah.
- **Manajemen Tugas (`/tasks`):** CRUD tugas (judul, mata kuliah, deskripsi, deadline, status `belum`/`sedang`/`menunggu`/`selesai`), toggle selesai, filter status/mata kuliah, pencarian judul/deskripsi/mata kuliah, sorting, dan lampiran.
- **Task Progress Tracking:** progres 0–100% dengan invarian `100% ⇔ selesai` dan `completed_at`; progress bar, status badge, aksi log progres, serta timeline riwayat log per tugas.
- **Daily Progress Logs:** form log harian (tanggal, progres, aktivitas, hasil, kendala, rencana berikutnya) yang disimpan dalam transaksi bersama update progres/status tugas.
- **Monthly Task Recap (`/recap`):** navigasi bulan, ringkasan bulanan (status, terlambat, completion rate, avg progress), breakdown per mata kuliah, tren 6 bulan, dan daftar tugas bulan tersebut.
- **Academic Calendar (`/calendar`):** tampilan bulanan, mingguan, dan harian; menampilkan jadwal kuliah serta deadline/penyelesaian tugas; navigasi bulan dan panel detail event.
- **Course-Based Notes (`/notes`):** CRUD catatan per mata kuliah, pencarian judul/isi, filter mata kuliah, tanggal catatan dipertahankan saat edit, dan lampiran.
- **Attachments:** unggah satu lampiran per tugas/catatan dengan tipe diizinkan `jpg`, `jpeg`, `png`, `webp`, `pdf` dan batas ukuran terpusat di `config/attachments.php` (`ATTACHMENT_MAX_SIZE_KB`, default `5120` KB = 5 MB). Validasi server, label/validasi klien, dan MIME picker membaca `App\Support\AttachmentRules` (via shared prop Inertia `attachmentLimits`). File baru disimpan privat di disk `local` path relatif `attachments` → `storage/app/private/attachments/{uuid}.{ext}`; lampiran lama di `storage/app/private/private/attachments` tetap dapat diunduh/dihapus melalui `AttachmentStorageService`. Download hanya oleh pemilik via route terautentikasi `/attachments/{id}` dengan header `X-Content-Type-Options: nosniff`; tidak memakai `storage:link` atau URL publik.
- **Academic Productivity Insights (`/insights`):** total tugas, penyelesaian tepat waktu/terlambat, overdue/upcoming, hari aktif log 30 hari, aktivitas mingguan 8 minggu, statistik per mata kuliah, ringkasan bulan berjalan, dan pernyataan insights.
- **Riwayat/arsip:** tidak ada fitur hapus massal, ekspor, kolaborasi, atau notifikasi real-time.

---

## 3. Technology Stack

Versi yang terverifikasi di lingkungan pengembangan (lihat `composer.json`, `composer.lock`, `package.json`, `package-lock.json`):

- **PHP:** `^8.3` (terpasang 8.5.5)
- **Laravel Framework:** `^13.17` (terpasang 13.50.0)
- **Inertia.js:** `inertiajs/inertia-laravel` `^3.8`; `@inertiajs/vue3` `^3.12.0` (terpasang 3.12.0)
- **Vue:** `^3.5` (terpasang 3.5.48)
- **Vite:** `^8` (terpasang 8.4.6) dengan `laravel-vite-plugin`
- **Tailwind CSS:** `^4` (terpasang 4.3.5) via `@tailwindcss/vite`
- **Database lokal/QA:** MariaDB 11.4.14; konfigurasi juga mendukung MySQL/PostgreSQL/SQLite (test suite memakai SQLite in-memory)
- **Testing & tooling:** PHPUnit 12, Laravel Pint, `laravel/pail`, `laravel/pao` (dev); Node v24.16.0 / npm 11.13.0 untuk build. Laravel Boost tidak terpasang dan tidak diperlukan.

---

## 4. Persyaratan Sistem

- **PHP `^8.3`** dengan ekstensi: `pdo_mysql` (untuk MariaDB/MySQL), `mbstring`, `openssl`, `fileinfo`, `ctype`, `tokenizer`, `xml`, `curl`, `zip`.
- **Composer 2.x**.
- **MariaDB 11.4+** (atau MySQL kompatibel) dengan charset `utf8mb4` untuk konfigurasi yang dipakai pengembangan/QA. Alternatif SQLite memungkinkan untuk quick start jika file database tersedia (lihat bagian 6).
- **Node.js & npm** (hanya diperlukan untuk build aset/dev Vite; tidak diperlukan saat runtime produksi jika aset sudah di-build).
- **Web server** dengan document root ke `public/` (untuk produksi; lihat deployment guide).
- **Batas upload lokal:** PHP CLI aktif (8.5.5) saat ini `upload_max_filesize=2M`, `post_max_size=8M`, `memory_limit=128M`; lihat bagian 12. Batas PHP SAPI web server harus dicek terpisah.

---

## 5. Instalasi & Setup

Jalankan dari root project:

```bash
# 1. Dependency backend
composer install

# 2. Siapkan environment
cp .env.example .env           # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate

# 3. Konfigurasikan database di .env (lihat bagian 6), lalu buat database-nya
php artisan migrate

# 4. Dependency frontend & build aset
npm ci
npm run build
```

Catatan:

- Project menyediakan script composer `composer run setup` yang menjalankan install, copy `.env` jika belum ada, `key:generate`, `migrate --force`, `npm install --ignore-scripts`, dan `npm run build`. Script ini tetap membutuhkan database target yang sudah siap sesuai `.env`.
- `composer install` menjalankan `package:discover`; dependency dev (test/Pint) terpasang secara default. Untuk produksi gunakan `composer install --no-dev --optimize-autoloader`.
- `.npmrc` menetapkan `ignore-scripts=true`; `npm ci` mengikuti `package-lock.json`.
- `public/build` bersifat generated dan di-ignore Git; build ulang setelah perubahan frontend atau saat deploy.
- Tidak perlu `php artisan storage:link` untuk lampiran karena lampiran memakai disk privat `local` di `storage/app/private` (lihat bagian 6 dan 12).

---

## 6. Konfigurasi Environment

- Salin `.env.example` menjadi `.env`. **`.env` tidak boleh di-commit** (sudah di-ignore `.gitignore`); jangan menaruh kredensial asli di file yang dilacak Git.
- Default `.env.example`: `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`, `MAIL_MAILER=log`. Komentar contoh `SESSION_SECURE_COOKIE=true` (HTTPS) dan `ATTACHMENT_MAX_SIZE_KB=5120` disertakan.

Konfigurasi database:

- **MariaDB/MySQL (dipakai local/QA):** set di `.env`:

  ```env
  DB_CONNECTION=mariadb
  DB_HOST=127.0.0.1
  DB_PORT=3306        # lingkungan lokal/QA saat ini memakai 3307; sesuaikan dengan instance Anda
  DB_DATABASE=notelf_v2
  DB_USERNAME=<user>
  DB_PASSWORD=<password>
  ```

  Buat database kosong dengan charset `utf8mb4` sebelum `php artisan migrate`.

- **SQLite (default `.env.example`):** `DB_CONNECTION=sqlite` menggunakan file `database/database.sqlite` (di-ignore Git). Pastikan file tersebut ada sebelum migrasi (mis. `New-Item database/database.sqlite` di PowerShell atau `touch database/database.sqlite` di shell Unix). Test suite menggunakan SQLite `:memory:` secara terpisah.

Konfigurasi lain yang relevan:

- **Waktu & locale:** timezone `Asia/Makassar` di-hardcode di `config/app.php`; `APP_LOCALE=en` default. Tidak ada konfigurasi timezone per pengguna.
- **Storage:** `FILESYSTEM_DISK=local`; root disk `local` adalah `storage/app/private`. Lampiran baru memakai path relatif `attachments` → `storage/app/private/attachments`. Path lama `private/attachments` → `storage/app/private/private/attachments` tetap didukung untuk baca/hapus oleh `AttachmentStorageService`; file lama tidak dipindahkan otomatis. Pastikan direktori `storage/` dapat ditulis oleh proses PHP.
- **Batas lampiran:** `ATTACHMENT_MAX_SIZE_KB` (default `5120`) dibaca `config/attachments.php`; ubah juga batas PHP/web server agar konsisten. Untuk lingkungan dengan batas PHP 2 MB, opsi aman sementara adalah `ATTACHMENT_MAX_SIZE_KB=2048` (dan pastikan UI/validasi ikut turun).
- **Session/queue/cache:** default `database` (tabel dibuat oleh migrasi). Tidak ada queued job/scheduler yang dipakai saat ini; email reset password dikirim sinkron oleh request. Di staging/produksi wajib HTTPS `APP_URL` dan `SESSION_SECURE_COOKIE=true`.
- **Mail lokal:** `MAIL_MAILER=log` hanya menulis email reset ke `storage/logs/laravel.log`; tidak ada pengiriman nyata. Log lokal berisi tautan reset dan harus dianggap sensitif—jangan disalin ke staging/produksi atau di-commit. Konfigurasi SMTP staging/produksi ada di [`docs/deployment/smtp-configuration.md`](docs/deployment/smtp-configuration.md).
- **Upload:** validasi aplikasi memakai `config/attachments.php` (default 5 MB), tetapi batas PHP CLI lokal 2 MB; lihat bagian 12 dan deployment guide.

---

## 7. Migrasi Database

- Terdapat 11 file migrasi di `database/migrations/` yang membuat tabel framework (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) dan tabel aplikasi (`courses`, `schedules`, `tasks`, `notes`, `attachments`, `task_progress_logs`, kolom `course_id` dengan `nullOnDelete`, kolom progres/`completed_at`).
- Jalankan migrasi:

  ```bash
  php artisan migrate
  ```

  Di produksi gunakan `php artisan migrate --force`.
- **Jangan** menjalankan `migrate:fresh`, `migrate:reset`, `db:wipe`, atau drop/truncate database pengembangan.
- `php artisan db:seed` menjalankan `DatabaseSeeder` yang membuat user dummy `test@example.com` — hanya untuk pengembangan lokal, jangan dijalankan di produksi.
- Ringkasan relasi: `users` 1→N `courses`/`schedules`/`tasks`/`notes`/`attachments`/`task_progress_logs` (cascade delete untuk data milik user); `schedules`/`tasks`/`notes` opsional milik `courses` (`course_id` nullable, `nullOnDelete`); `tasks` 1→N `task_progress_logs` (cascade); `attachments` polimorfik ke task/note (`attachable_type`, `attachable_id`) dengan `user_id` cascade.

---

## 8. Perintah Development

- **Menjalankan dev environment:** `composer run dev` (membungkus `php artisan dev`; di Windows menggunakan `concurrently`, di OS lain memakai optional dependency `@laravel/multiplex`).
- **Atau jalankan terpisah di dua terminal:**

  ```bash
  php artisan serve      # default http://localhost:8000
  npm run dev            # Vite dev server
  ```

- **Build aset:** lihat bagian 10.
- **Migrasi:** `php artisan migrate`.
- **Route list:** `php artisan route:list --except-vendor`.
- **Format PHP (cek):** `vendor/bin/pint --test`; untuk merapikan: `vendor/bin/pint`.
- **Health endpoint:** `GET /up` (dikonfigurasi di `bootstrap/app.php`).

---

## 9. Perintah Testing

```bash
php artisan test
```

- Konfigurasi default `phpunit.xml`: SQLite `:memory:`, cache/session/mail array, queue sync. Hasil verifikasi akhir Phase 11: **45 tests, 1.153 assertions, PASS**.
- Test mencakup auth/rate limit, CRUD dan ownership/IDOR, jadwal/bentrok, tugas/progres/log, catatan, lampiran privat, dashboard, kalender, rekap, insights, serta skenario integrasi Phase 5. Phase 11 menambahkan `tests/Feature/AttachmentStorageTest.php` (kanonik/legacy, validasi batas/tipe/kosong/PHP error, ekstensi tersimpan) dan `tests/Feature/PasswordResetTest.php` (alur notifikasi reset dengan `Notification::fake()`).
- **Opsional — test terhadap MariaDB:** tersedia `phpunit.mariadb.xml` yang mengarah ke database khusus test `notelf_v2_test` di `127.0.0.1:3307` (tanpa kredensial hardcoded; gunakan env/kredensial lokal). Jalankan hanya jika database test terpisah sudah disiapkan:

  ```bash
  vendor/bin/phpunit -c phpunit.mariadb.xml
  ```

  **Jangan** arahkan konfigurasi ini ke database pengembangan/produksi. Phase 11 tidak menjalankan suite MariaDB karena MariaDB lokal 3307 tidak tersedia.
- **Audit dependency (opsional):**

  ```bash
  composer audit --no-dev
  npm audit --omit=dev
  ```

  Hasil Phase 11: `composer audit --no-dev` → tidak ada advisory; `npm audit --omit=dev` → 0 vulnerabilities.
- Phase 8 browser QA, Phase 9 audit, dan Phase 11 remediasi tersimpan di `docs/phase-5/` (bukti historis; script QA eksternal tidak dilacak di repo).

---

## 10. Perintah Build

```bash
npm ci          # instalasi deterministik dari package-lock.json
npm run build   # build produksi Vite ke public/build
```

- Build produksi Phase 11 (Vite 8.4.6) menghasilkan `public/build/manifest.json` serta aset ber-hash di `public/build/assets/` (JS sekitar 307.44 kB / gzip 89.15 kB; CSS sekitar 66.12 kB / gzip 14.52 kB). Nama hash dan ukuran dapat berubah setelah perubahan source.
- `public/build` di-ignore Git; selalu build pada tahap deployment.
- Jangan menjalankan `npm run build` bersamaan dengan `php artisan test` karena proses build menghapus sementara `public/build` (manifest bisa tidak tersedia saat test berjalan).

---

## 11. Deployment

Panduan deployment lengkap (persyaratan server, environment produksi, migrasi, permission storage, cache Laravel, web server, HTTPS/proxy, backup/recovery, monitoring, smoke test, rollback) tersedia di:

- [`docs/deployment/deployment-guide.md`](docs/deployment/deployment-guide.md)
- [`docs/deployment/staging-deployment-checklist.md`](docs/deployment/staging-deployment-checklist.md)
- [`docs/deployment/smtp-configuration.md`](docs/deployment/smtp-configuration.md)
- [`docs/deployment/backup-and-restore.md`](docs/deployment/backup-and-restore.md)

Dokumen audit dan rilis terkait:

- [`docs/phase-5/phase-11-production-readiness-remediation-report.md`](docs/phase-5/phase-11-production-readiness-remediation-report.md) — remediasi kesiapan produksi Phase 11, bukti verifikasi, dan blocker tersisa.
- [`docs/phase-5/phase-9-final-stabilization-report.md`](docs/phase-5/phase-9-final-stabilization-report.md) — audit stabilisasi & kesiapan deployment.
- [`docs/release/NOTELF-V2-RELEASE-NOTES.md`](docs/release/NOTELF-V2-RELEASE-NOTES.md) — release notes Release Candidate 1.
- [`docs/release/phase-10-final-handover-report.md`](docs/release/phase-10-final-handover-report.md) — laporan final handover.
- [`docs/phase-5/`](docs/phase-5/) — laporan historis Phase 5–8 (QA browser, desain UI/UX, dsb.).

Deployment produksi belum pernah dijalankan; produksi memerlukan kredensial/konfigurasi nyata dan verifikasi staging (lihat bagian 12 dan deployment guide).

---

## 12. Known Limitations (Batasan yang Diketahui)

- **Batas upload lokal:** PHP CLI aktif tetap `upload_max_filesize=2M` (`post_max_size=8M`), sehingga upload 5 MB melalui CLI default ditolak sebelum validasi aplikasi. Phase 13 secara terpisah memverifikasi Apache FastCGI pada vhost QA loopback dengan PHP 8.5.5, `upload_max_filesize=8M`, `post_max_size=12M`, dan upload nyata sampai tepat 5 MiB; satu byte di atas ditolak. Bukti tersebut hanya berlaku pada vhost QA/DB/storage terisolasi, bukan konfigurasi umum, staging, atau produksi.
- **Web server lokal:** Phase 13 memverifikasi vhost Apache QA yang dibatasi ke loopback dan menggunakan PHP 8.5.5 FastCGI serta penyimpanan/database QA terisolasi. Perubahan runtime khusus workstation tidak dibundel dengan aplikasi dan tidak mengubah runtime global Laragon/PHP. Jangan menganggap konfigurasi lokal ini sebagai validasi deployment.
- **Konfigurasi upload produksi/staging:** batas upload PHP SAPI web dan web server harus disesuaikan (mis. `upload_max_filesize=8M`, `post_max_size=12M`, body limit web server ≥12M) dan diuji dengan upload nyata, atau `ATTACHMENT_MAX_SIZE_KB=2048` disetel agar konsisten. 5 MB belum diverifikasi di staging/produksi.
- **Lampiran legacy:** inventaris Phase 12 menemukan 9 file di `storage/app/private/private/attachments`: 1 file dipetakan ke record dan 8 PNG identik tanpa record. Tidak ada yang dipindahkan/dihapus; kepemilikan/retensi orphan masih menunggu keputusan owner. Kode tetap membaca/menghapus file lama melalui fallback.
- **Kesiapan produksi:** memerlukan kredensial dan konfigurasi produksi nyata (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` unik, `APP_URL` HTTPS, kredensial database, `SESSION_SECURE_COOKIE=true`, SMTP, permission storage, cache, backup, monitoring) serta verifikasi staging sesuai checklist.
- **Pengiriman email:** pengiriman SMTP/mail nyata belum diuji; lokal memakai `MAIL_MAILER=log`, sehingga email reset password hanya tercatat di log (sensitif) dan tidak benar-benar terkirim. Kegagalan SMTP saat ini tidak ditangkap controller dan dapat menghasilkan error 500 (terdokumentasi di runbook SMTP).
- **Reset/ubah password tidak menginvalidasi session lain:** session/remember token perangkat lain tetap aktif setelah reset/ubah password (batasan yang diketahui).
- **Backup/restore:** prosedur terdokumentasi (`docs/deployment/backup-and-restore.md`) tetapi belum dieksekusi; belum ada backup terjadwal, enkripsi/off-site, restore drill, atau RPO/RTO yang disepakati/diverifikasi.
- **Belum ada deployment:** verifikasi lokal Phase 11–14 tidak mencakup deployment staging/produksi, migrasi pada target deployment, atau pengujian restore di lingkungan terisolasi staging.
- **Belum ada penetration test profesional:** audit keamanan yang dilakukan bersifat internal (review kode/konfigurasi, automated tests, dan browser QA Phase 8), bukan uji penetrasi profesional.
- Batasan lain yang lebih rinci (mis. email verification/2FA belum ada, lampiran hanya di disk lokal, CSRF same-origin framework behavior, sebagian touch target sekunder <24px, timezone tunggal `Asia/Makassar`, query duplikat/technical debt) tercatat di `docs/phase-5/phase-9-final-stabilization-report.md` dan `docs/release/phase-10-final-handover-report.md`.
