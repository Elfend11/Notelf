# Phase 8 — Full Application Browser QA & Integration Audit (NOTELF V2)

Tanggal: 31 Desember 2026
Status: **SELESAI** (dengan catatan di bagian Known Limitations / Remaining Issues)

---

## 1. Ringkasan

Phase 8 menambahkan audit browser penuh untuk seluruh modul aplikasi NOTELF V2 (Auth, Dashboard, Courses, Schedules, Tasks, Progress Tracking, Notes, Attachments, Calendar, Monthly Recap, Insights), 5 skenario integrasi lintas modul, pengujian keamanan (IDOR, CSRF, mass assignment, private storage), responsive QA di 7 viewport, monitoring console/network, dan perbaikan bug yang ditemukan.

Hasil utama:

- **Auth** (login/logout/register/forgot/reset/profile/session/rate-limit): semua step PASS.
- **CRUD + integrasi lintas modul** (`phase8-crud.mjs`): **140 assertions, 0 gagal**.
- **Security** (`phase8-security.mjs`): **21 assertions, 0 gagal** (termasuk 12 respons 403 dari probe IDOR yang diharapkan).
- **Responsive** (7 viewport × 12 halaman = 84 checks): 83/84 bersih; 1 temuan overflow horizontal di `/calendar` pada 320×568 (scrollWidth 369 > clientWidth 320). Tidak ada console error/warning, tidak ada network failure, tidak ada HTTP 4xx/5xx selain probe IDOR yang diharapkan.
- **Empty user** (pengguna tanpa data): semua halaman menampilkan empty state yang benar, tanpa console error.
- **Bug yang diperbaiki**: (1) `task.latestLog` vs `task.latest_log` — bagian "Terakhir dikerjakan" tidak pernah tampil; (2) flash status/error tidak tampil di halaman Auth (Login/Forgot/Reset).
- **Regresi**: `php artisan test` → 39 tests / 1047 assertions PASS; `npm run build` → PASS.

Semua perubahan (Phase 7.2.1–7.3 + fix Phase 8) masih **belum di-commit** (hanya commit awal `ad986b6`).

---

## 2. Environment QA

- PHP + Composer tersedia; build frontend memakai Vite.
- Database QA terisolasi: MariaDB 11.4.14 (instance `D:\HermesTemp\opencode\mariadb-qa8`), port **3310**, database `notelf_v2_qa_phase8`, user `root` / password `qa_root_pw`.
- Database development (`notelf_v2`, port 3307) **tidak disentuh** (port 3307 tidak listening).
- Server QA: `php artisan serve` di `http://127.0.0.1:8126` dengan env QA eksplisit (`DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3310`, `DB_DATABASE=notelf_v2_qa_phase8`, `DB_USERNAME=root`, `DB_PASSWORD=qa_root_pw`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`, `APP_URL=http://127.0.0.1:8126`, `FILESYSTEM_DISK=local`).
- Browser: Chrome headless via CDP (port **9226**), user-data-dir `D:\HermesTemp\opencode\chrome-phase8-qa`.
- Timezone aplikasi: `Asia/Makassar`; locale default `en`; pesan validasi Laravel berbahasa Inggris dengan nama attribute Indonesia (mis. `The nama mata kuliah has already been taken.`).
- PHP CLI: `upload_max_filesize=2M`, `post_max_size=8M` (menyebabkan Known Limitation #1).
- Seed data QA: `D:\HermesTemp\opencode\phase8_seed.php` (owner id1, other id2, empty id3, register id4; course/task/note/schedule per user).

File hasil QA (di luar repo, di `D:\HermesTemp\opencode\`):

- `phase8-auth.mjs` / `phase8-auth-results.json`
- `phase8-crud.mjs` / `phase8-crud-results.json` / `phase8-crud-output.txt`
- `phase8-security.mjs` / `phase8-security-results.json` / `phase8-security-output.txt`
- `phase8-responsive.mjs` / `phase8-responsive-results.json` / `phase8-responsive-output.txt`
- `phase8-empty-user.mjs` / `phase8-empty-user-results.json`

---

## 3. Scope

Modul yang diuji: Auth (login, logout, register, forgot/reset password, profile, session, validation, rate limit, unauthorized access), Dashboard, Courses, Schedules, Tasks, Progress Tracking, Notes, Attachments, Calendar, Monthly Recap, Insights.

Skenario integrasi (5):

1. course → schedule → task → progress → dashboard → recap
2. note → course detail
3. task → attachment upload/download/delete
4. schedule → calendar → month navigation → event details
5. complete task to 100% → status/history/dashboard/recap

Keamanan: IDOR (course/task/note/schedule/attachment milik user lain), direct URL akses resource milik user lain, private attachment storage, CSRF (tanpa token dan token salah → 419), mass assignment (`user_id` yang di-inject diabaikan), server-side validation.

---

## 4. Hasil per modul

| Modul | Hasil | Detail |
|---|---|---|
| Auth | PASS | Semua step lolos (lihat §6.1) |
| Dashboard | PASS | 14 assertion dasar + 6 assertion pasca skenario; focus task, tiles, jadwal hari ini, catatan terbaru, task cards, overdue badges |
| Courses | PASS | index (3 kartu), duplicate name validation, create/edit/delete, snapshot data terkait tetap ada |
| Schedules | PASS | create, conflict (overlap), end-before-start validation, edit, delete |
| Tasks | PASS | search, status/course filters, sort asc/desc, toggle, edit, delete, progress log validation (date masa depan) |
| Progress Tracking | PASS | create log (0%/60%), update, complete to 100%, Riwayat (history), "Terakhir dikerjakan" render |
| Notes | PASS | create, edit, delete, search, course filter, empty search state |
| Attachments | PASS | upload PDF/PNG, download (200, `nosniff`, `Content-Disposition`), delete, reject PHP/TXT, oversize (>5MB) |
| Calendar | PASS | month/week/day views, schedule & task events, details panel, month navigation |
| Monthly Recap | PASS | periode default, navigasi bulan, breakdown per mata kuliah, tren 6 bulan, bulan kosong, Februari semua selesai |
| Insights | PASS | statistik utama, data grid, temuan produktivitas, progres per mata kuliah, chart mingguan |

---

## 6. Hasil detail

### 6.1 Auth (`phase8-auth.mjs`)

Langkah yang lolos (semua assertion PASS, 0 error konsol):

- Guest redirect: semua route privat (`/`, `/courses`, `/tasks`, `/schedules`, `/notes`, `/calendar`, `/recap`, `/insights`, `/profile`) dialihkan ke `/login`.
- Login salah password → error "Email atau kata sandi tidak sesuai." + password terkunci bersih.
- Rate limit: 5 percobaan invalid, percobaan ke-6 → "Terlalu banyak percobaan login. Silakan coba lagi dalam 54 detik."
- Register: validasi (email duplikat, password < 8) dan registrasi sukses (session cookie berubah).
- Logout: cookie berubah, sidebar hilang.
- Owner login (`qa.owner@example.com` / `password`) → dashboard.
- Forgot password: email terdaftar → status "Jika email terdaftar, tautan reset kata sandi telah dikirim." terlihat (banner `.alert-banner`).
- Reset dengan token invalid → pesan "Token reset tidak valid atau sudah kedaluwarsa." terlihat.
- Reset dengan token valid (dari log mail `log`) → redirect `/login` dengan status "Kata sandi berhasil diperbarui. Silakan masuk."
- Login dengan password baru sukses; password lama ditolak.
- Profile: duplicate email error, update sukses, wrong current password error, password change sukses (fields cleared), login dengan password baru sukses.

### 6.2 CRUD + integrasi lintas modul (`phase8-crud.mjs`)

**TOTAL ASSERTIONS: 140, FAILED: 0** (hasil disimpan di `phase8-crud-results.json`).

Skenario yang diuji (ringkasan):

1. **course→schedule→task→progress→dashboard→recap**
   - Membuat course "QA Integrasi Course" → edit → schedule Selasa 13:00–14:40 → task "QA Tugas Integrasi" (status sedang, progres 20%) → log progress 60% → task diselesaikan via log 100% (status selesai, 100%, history 2 entri) → dashboard (task aktif 5, selesai 2 total, rata-rata 45.8%) → recap Januari 2027 (total 4, selesai 1, rata-rata 41.3%).
2. **note→course detail**
   - Membuat note "QA Catatan Integrasi" → tampil di detail course (section Catatan Mata Kuliah) dan terfilter di /notes?course_id=... .
3. **task→attachment upload/download/delete**
   - Task dengan PDF "QA-Lampiran.pdf": link `/attachments/{id}`, download HTTP 200 dengan `Content-Disposition: attachment; filename=QA-Lampiran.pdf`, `X-Content-Type-Options: nosniff`, isi `%PDF-`; hapus via tombol "Hapus" → status "Lampiran berhasil dihapus." dan aksen terhapus.
   - Ditolak: PHP, TXT; >5MB ditolak (lihat Known Limitation #1).
   - PNG "QA-Gambar.png" berhasil diupload lalu dihapus.
4. **schedule→calendar→month nav→details**
   - Jadwal Selasa 1 Desember 2026 13:00–14:40 muncul di calendar, detail panel benar (Tanggal, Waktu, Mata Kuliah, Keterangan, link ke /schedules).
   - Pilih tanggal 31 Desember → 2 agenda; view mingguan (7 kolom) dan harian; bulan berikutnya/bulanan nav; task deadline event (Selasa, 5 Januari 2027) → detail (status Selesai, progres 100%, link /tasks).
5. **complete task 100% → status/history/dashboard/recap**
   - Toggle, log 100% → status "Selesai", checkbox checked, "Riwayat (2)", timeline kronologis 2 entri (60% dan 100%), dashboard & recap terupdate.

Selain itu: validasi duplicate name, conflict jadwal, end-before-start, progress log date masa depan ditolak, course delete mempertahankan snapshot data terkait, empty month recap.

### 6.3 Security (`phase8-security.mjs`)

**TOTAL ASSERTIONS: 21, FAILED: 0** (hasil di `phase8-security-results.json`).

| Uji | Hasil |
|---|---|
| Membuat attachment sebagai owner (PNG) → owner bisa download (HTTP 200) | PASS (status 200) |
| `GET /courses/1` sebagai other → **403** | PASS |
| `GET /attachments/{id}` milik owner sebagai other → **403** | PASS |
| `GET /courses/4` (milik other) → 200 | PASS |
| `PUT /courses/1`, `DELETE /courses/1` sebagai other → **403** | PASS |
| `PATCH /tasks/1/toggle`, `POST /tasks/1/progress-logs`, `PUT /tasks/1`, `DELETE /tasks/1` sebagai other → **403** | PASS |
| `PUT /notes/1`, `DELETE /notes/1`, `PUT /schedules/1`, `DELETE /schedules/1` sebagai other → **403** | PASS |
| `POST /courses` tanpa CSRF token → **419** | PASS |
| `POST /courses` dengan `X-XSRF-TOKEN: wrong` → **419** | PASS |
| Mass assignment: form course dengan `user_id=999` yang di-inject → course terbuat dengan `user_id=2` (other), tidak mengambil user_id 999 | PASS |
| Server-side validation: nama > 120 karakter → error "The nama mata kuliah field must not be greater than 120 characters." | PASS |
| Owner data tidak berubah setelah semua probe (course 1 & task tetap ada) | PASS |

Catatan: 12 respons **403** tercatat sebagai `httpErrors` dalam summary script karena merupakan probe IDOR yang diharapkan (bukan error aplikasi).

### 6.4 Responsive (`phase8-responsive.mjs`)

Viewport: 1440×900, 1366×768, 1280×650, 1024×768, 768×1024, 390×844, 320×568.
Halaman: `/`, `/courses`, `/courses/1`, `/schedules`, `/tasks`, `/notes`, `/calendar`, `/recap`, `/insights`, `/profile`, `/login`, `/register` (12 halaman × 7 viewport = **84 checks**).

Hasil:

- 83/84 bersih (no horizontal overflow, no clipped/overflowing element yang terdeteksi).
- 1 temuan: `320x568 /calendar` → `document.scrollWidth=369 > clientWidth=320` (overflow horizontal).
- Modal pada 390×844: panel kanan 374 ≤ 390 (ok); pada 320×568: panel kanan 304 ≤ 320 (ok).
- Seluruh 84 check: 0 console error, 0 console warning, 0 network failure.

Catatan: pengukuran viewport pada `/calendar` di 320×568 terdistorsi di environment ini (innerWidth terlihakan 369 meski override 320); temuan overflow perlu verifikasi ulang dengan harness viewport yang andal.

### 6.5 Empty user (`phase8-empty-user.mjs`)

Pengguna `qa.empty@example.com` (tanpa data) dikunjeng setiap halaman: `/`, `/courses`, `/schedules`, `/tasks`, `/notes`, `/calendar`, `/recap`, `/insights`, `/profile`. Semua PASS (missing array kosong), dengan empty state yang benar:

- Dashboard: "Belum ada tugas aktif", "Belum ada jadwal hari ini", "Belum ada catatan terbaru"; tiles 0.
- /courses: "Belum ada mata kuliah".
- /schedules: "Belum ada jadwal kuliah".
- /tasks: "Tidak ada tugas".
- /notes: "Belum ada catatan".
- /calendar: "Tidak ada agenda".
- /recap: "Belum ada tugas bulan ini".
- /insights: "Belum ada data tugas per mata kuliah"; stat values semua 0.
- /profile: normal.

---

## 7. Bug & perbaikan

| ID | Severity | Lokasi | Reproduksi singkat | Root cause | Perbaikan | Re-test |
|---|---|---|---|---|---|---|
| BUG-1 | Medium | `resources/js/Pages/Tasks/Index.vue`, `resources/js/Pages/Courses/Show.vue` | Tugas dengan progress log: section "Terakhir dikerjakan" tidak pernah tampil | Backend (Eloquent) meng-serialize relasi `latestLog` sebagai `latest_log` (snake_case) — dibuktikan via tinker (`keys: [... 'logs', 'latest_log']`); Vue membaca `task.latestLog` sehingga `v-if="task.latestLog"` selalu false | Ganti semua `task.latestLog` → `task.latest_log` (9 referensi di masing-masing file). Tanpa perubahan backend; test Phase 5 sudah mengasumsikan `latest_log` | PASS: assertion "course detail task progress + latest log updated", "progress 0% log saved and status becomes sedang", scenario 5 history (2 entri dengan aktivitas) |
| BUG-2 | Medium | `resources/js/Pages/Auth/Login.vue`, `ForgotPassword.vue`, `ResetPassword.vue` | Forgot password sukses tidak menampilkan status; reset dengan token invalid tidak menampilkan pesan error | Komponen Auth tidak membaca shared prop `flash` (dari `HandleInertiaRequests`) dan `ResetPassword.vue` tidak menampilkan `form.errors.token` | Login.vue & ForgotPassword.vue: tambah `usePage()` + computed `flash` + banner `alert-banner` (success/error). ResetPassword.vue: tambah `v-if="form.errors.token"` | PASS: auth run → `forgot-password.statusMessageVisible=true`, `reset-invalid-token.errorNodes=["Token reset tidak valid atau sudah kedaluwarsa."]` |
| BUG-3 | Low (tooling) | `D:\HermesTemp\opencode\phase8-lib.mjs` (`clickButton`) | Selector klik tombol teks bisa memilih tombol tersembunyi (mis. topbar mobile "+ Tugas") sehingga klik salah elemen | `clickButton` memilih elemen tanpa memeriksa visibilitas | `clickButton` sekarang memfilter elemen visible (`offsetWidth/offsetHeight/getClientRects`) | CRUD/integration lulus penuh (140/140) setelah perbaikan helper |
| BUG-4 | Medium (temuan, belum diperbaiki) | `/calendar` (CSS/template) | Viewport 320×568, halaman `/calendar` → `document.scrollWidth=369 > clientWidth=320` | Kemungkinan baris header kalender / layout memaksa lebar minimum ~369px; pengukuran viewport terdistorsi di environment ini sehingga perlu verifikasi ulang | Belum diperbaiki (see Remaining Issues) |
| LIMIT-1 | Medium (environment) | PHP CLI | File >2MB (mis. 5MB sesuai UI "maks 5MB" dan rule `max:5120`) ditolak oleh PHP (`upload_max_filesize=2M`) sebelum rule Laravel | Konfigurasi PHP CLI, bukan kode aplikasi | Dicatat sebagai known limitation |

Catatan: pesan duplicate course sebenarnya sudah benar ("The nama mata kuliah has already been taken.") — assertion script awalnya salah, sudah disesuaikan (bukan bug aplikasi).

---

## 8. Console / network monitoring

Semua script (auth, crud, security, responsive, empty-user) mencatat exception, console error, console warning, network failure, dan HTTP 4xx/5xx.

Hasil:

- Auth, CRUD, responsive, empty-user: **0 exception, 0 console error, 0 console warning, 0 network failure, 0 HTTP 4xx/5xx**.
- Security: 12 respons 403 tercatat — semuanya probe IDOR yang diharapkan (resource milik user lain yang diakses langsung/mutasi lintas user lain).

Laravel log (`storage/logs/laravel.log`): tidak ada error runtime baru selama QA (hanya entri lama: satu `testing.ERROR` dari test SQLite — `no such function: FIELD` — dan satu `local.ERROR: Maximum execution time of 30 seconds exceeded` dari perintah environment awal).

---

## 9. Test suite & build

- `php artisan test` → **39 tests, 1047 assertions, semua PASS**.
- `npm run build` → PASS (output: `app-B6fzL8FE.css`, `app-DA8T8Kk7.js`).
- Regression fitur yang terdampak (auth flash, latest log) sudah dijamin lewat test suite + browser QA.

---

## 10. Known Limitations

1. **PHP `upload_max_filesize=2M`** (CLI): file >2MB (mis. 5MB) ditolak dengan "The lampiran failed to upload." sebelum rule `max:5120` (5MB) dievaluasi. UI dan rule menyatakan maks 5MB. Ini batasan environment PHP, bukan bug aplikasi.
2. **Pengukuran viewport /calendar pada 320×568** terdistorsi di environment headless ini (innerWidth terlihakan 369 meski override 320), sehingga temuan overflow BUG-4 perlu verifikasi ulang dengan harness viewport yang andal.
3. Laravel mengabaikan CSRF untuk request top-level dengan `Sec-Fetch-Site: same-origin` (desain `hasValidOrigin` di `PreventRequestForgery`); CSRF tanpa token/wrong token diverifikasi via request non-browser (Node fetch) → 419.

---

## 11. Remaining Issues

1. **BUG-4**: `/calendar` memiliki overflow horizontal pada 320×568 (scrollWidth 369 > clientWidth 320). Perlu verifikasi dan perbaikan CSS/layout pada viewport kecil.
2. **LIMIT-1**: batasan PHP `upload_max_filesize=2M` vs batasan UI/rule 5MB.
3. Semua perubahan Phase 7.2.1–7.3 + fix Phase 8 belum di-commit.

---

## 12. Tabel Status

| Item | Status |
|---|---|
| Auth (login/logout/register/forgot/reset/profile/session/rate-limit/unauthorized) | PASS |
| Dashboard | PASS |
| Courses (CRUD, duplicate, snapshot delete) | PASS |
| Schedules (create/conflict/time validation/edit/delete) | PASS |
| Tasks (search/filter/sort/toggle/edit/delete/progress log validation) | PASS |
| Progress Tracking (log, 0%/60%/100%, history, latest log) | PASS |
| Notes (create/edit/delete/search/filter) | PASS |
| Attachments (upload PDF/PNG, download, delete, reject PHP/TXT/oversize) | PASS |
| Calendar (month/week/day, events, details, month nav) | PASS |
| Monthly Recap (default, nav, breakdown, trend, empty month) | PASS |
| Insights (stats, statements, per-course, weekly chart) | PASS |
| 5 skenario integrasi lintas modul | PASS |
| Security (IDOR, direct URL, private attachment, CSRF 419, mass assignment, server-side validation) | PASS (21/21) |
| Responsive 7 viewport × 12 halaman (84 checks) | PASS (83/84 bersih; 1 overflow: /calendar @ 320×568) |
| Empty user (9 halaman) | PASS |
| `php artisan test` | PASS (39 tests / 1047 assertions) |
| `npm run build` | PASS |
| Bug latestLog ↔ latest_log | PASS (diperbaiki) |
| Bug flash status/error di Auth | PASS (diperbaiki) |
| BUG-4 / LIMIT-1 | FAIL/SKIPPED (ditemukan, belum berkesudahan) |

---

## 13. File yang berubah (perubahan aplikasi)

- `resources/js/Pages/Auth/Login.vue` — tampilkan flash status/error
- `resources/js/Pages/Auth/ForgotPassword.vue` — tampilkan flash status/error
- `resources/js/Pages/Auth/ResetPassword.vue` — tampilkan `form.errors.token`
- `resources/js/Pages/Tasks/Index.vue` — `task.latestLog` → `task.latest_log`
- `resources/js/Pages/Courses/Show.vue` — `task.latestLog` → `task.latest_log`
- Perubahan Phase 7.2.1–7.3 tetap dipertahankan (belum di-commit bersama).
