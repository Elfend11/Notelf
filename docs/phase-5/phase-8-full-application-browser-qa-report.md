# Phase 8 - Full Application Browser QA & Integration Audit (NOTELF V2)

Tanggal final QA: 1 Januari 2027
Status: **SELESAI** (dengan Known Limitations / Remaining Issues yang tercatat di bawah)

---

## 1. Ringkasan

Phase 8 mencakup audit browser seluruh modul NOTELF V2 (Auth, Dashboard, Courses, Schedules, Tasks, Progress Tracking, Notes, Attachments, Calendar, Monthly Recap, Insights), pengujian keamanan, responsive QA 7 viewport, empty-user QA, regresi setelah perbaikan, monitoring console/network, inspeksi log, serta test suite dan build final.

Hasil final putaran ini:

- **Security** (`phase8-security.mjs`): **42 assertions, 0 gagal; 34 skenario, 0 gagal**.
- **Responsive** (`phase8-responsive.mjs`): **118 checks, 0 gagal** (84 page checks + 21 calendar views + 10 modal checks + 3 drawer checks), ditambah **7 table checks, 0 gagal**. Tidak ada horizontal overflow, clipping non-ellipsis, overlap, maupun error browser.
- **Empty user** (`phase8-empty-user.mjs`, `qa.empty@example.com`): **63 page checks, 0 gagal** (9 halaman x 7 viewport) dan **18 navigation checks, 0 gagal** (desktop sidebar + mobile drawer).
- **Targeted regression** (`phase8-regression.mjs`, setelah fix final): **48 assertions, 0 gagal; 9 step, 0 error browser**.
- **Regresi yang diverifikasi**: `latest_log` tampil dan ter-update di Tasks & Course Detail, auth validation/flash, task create/edit, progress log create, serta progres **0% / 50% (intermediate) / 100%**.
- **Visual evidence** (`phase8-visual-evidence.mjs`): **6 checks, 0 gagal**; label ringkas kalender 320/390, Schedules 320 tanpa overlap, Task modal 320 tanpa horizontal overflow.
- **Console/network/browser errors**: **0** exception, **0** console error/warning, **0** network failure, **0** HTTP 4xx/5xx pada seluruh run browser final.
- **Laravel log**: tidak ada entri baru selama QA final; 2 error historis yang sudah diketahui tetap terdokumentasi (lihat Bagian 8).
- **Test suite & build**: `php artisan test` -> **39 tests, 1047 assertions PASS**; `npm run build` -> **PASS**.
- **Cleanup**: server QA PHP 8126, Chrome CDP 9226, dan MariaDB QA 3310 sudah dihentikan; port development 3307 tidak listening dan tidak disentuh.

Hasil penuh Auth dan CRUD/integrasi sebelumnya tetap tercatat PASS (lihat Bagian 4); pada putaran final tidak diulang mentah-mentah, melainkan diverifikasi ulang lewat targeted regression di atas.

---

## 2. Environment QA

- Database QA terisolasi: MariaDB 11.4.14 (instance `D:\HermesTemp\opencode\mariadb-qa8`), port **3310**, database `notelf_v2_qa_phase8`, user `root` / password `qa_root_pw`.
- Database development (`notelf_v2`, port 3307) **tidak disentuh**; port 3307 tidak listening sebelum maupun sesudah QA.
- Server QA: `php artisan serve` di `http://127.0.0.1:8126` dengan env eksplisit:
  `DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3310`, `DB_DATABASE=notelf_v2_qa_phase8`, `DB_USERNAME=root`, `DB_PASSWORD=qa_root_pw`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`, `APP_URL=http://127.0.0.1:8126`, `FILESYSTEM_DISK=local`.
- Browser: Chrome headless via CDP port **9226**, user-data-dir `D:\HermesTemp\opencode\chrome-phase8-qa`.
- Timezone aplikasi: `Asia/Makassar`; locale default `en`; pesan validasi Laravel berbahasa Inggris dengan nama attribute Indonesia.
- PHP CLI: `upload_max_filesize=2M`, `post_max_size=8M`.
- QA accounts: `qa.owner@example.com` (id1), `qa.other@example.com` (id2), `qa.empty@example.com` (id3); password `password`.
- Seed QA: `D:\HermesTemp\opencode\phase8_seed.php`.

File hasil QA di `D:\HermesTemp\opencode\`:

- `phase8-security.mjs` / `phase8-security-results.json` / `phase8-security-output.txt`
- `phase8-responsive.mjs` / `phase8-responsive-results.json`
- `phase8-empty-user.mjs` / `phase8-empty-user-results.json`
- `phase8-regression.mjs` / `phase8-regression-results.json`
- `phase8-visual-evidence.mjs` / `phase8-visual-evidence-results.json`
- Screenshot evidence: `phase8-owner-calendar-390-month.png`, `phase8-owner-calendar-320-month.png`, `phase8-owner-calendar-390-week.png`, `phase8-owner-calendar-320-week.png`, `phase8-owner-schedules-320.png`, `phase8-owner-task-modal-320.png`, `phase8-empty-dashboard-1440.png`, `phase8-empty-dashboard-390.png`, `phase8-empty-calendar-320.png`
- Hasil putaran Phase 8 sebelumnya: `phase8-auth.mjs` / `phase8-auth-results.json`, `phase8-crud.mjs` / `phase8-crud-results.json` / `phase8-crud-output.txt`

---

## 3. Scope

Modul yang diuji: Auth (login, logout, register, forgot/reset password, profile, session, validation, rate limit, unauthorized access), Dashboard, Courses, Schedules, Tasks, Progress Tracking, Notes, Attachments, Calendar, Monthly Recap, Insights.

Skenario integrasi (5):

1. course -> schedule -> task -> progress -> dashboard -> recap
2. note -> course detail
3. task -> attachment upload/download/delete
4. schedule -> calendar -> month navigation -> event details
5. complete task to 100% -> status/history/dashboard/recap

Keamanan: IDOR (course/task/note/schedule/attachment milik user lain), direct URL resource user lain, private attachment storage, cross-tenant `course_id`, CSRF (tanpa token / token salah / token valid), mass assignment (`user_id`), server-side validation dengan status HTTP dan verifikasi data owner tidak berubah.

Responsive: 7 viewport (1440x900, 1366x768, 1280x650, 1024x768, 768x1024, 390x844, 320x568), 12 halaman, calendar month/week/day, modal 390/320, drawer 768/390/320, tabel recap, touch targets, console/network/HTTP errors.

Empty user: 9 halaman tanpa data, empty state, zero tiles/stats, tidak ada data dummy/owner, navigasi desktop/mobile, layout 7 viewport.

Regresi final: `latest_log` di Tasks & Course Detail, auth flash/validation, task create/edit, progress log create, progres 0/intermediate/100.

---

## 4. Hasil per modul

| Modul | Status | Detail |
|---|---|---|
| Auth (full suite sebelumnya) | PASS | Login/logout/register/forgot/reset/profile/session/rate-limit/guest redirect; tidak diulang penuh di putaran final |
| Dashboard | PASS | Focus task, tiles, jadwal hari ini, catatan terbaru, task cards, overdue badges (sebelumnya) |
| Courses | PASS | Index, duplicate name validation, create/edit/delete, snapshot data terkait (sebelumnya) |
| Schedules | PASS | Create, conflict, end-before-start validation, edit, delete (sebelumnya); responsive 320 diperbaiki dan lulus |
| Tasks | PASS | Search, filter, sort, toggle, edit, delete, progress log validation (sebelumnya); create/edit final PASS |
| Progress Tracking | PASS | Log 0%/50%/100%, status transitions, history 3 entri, `latest_log` di Tasks & Course Detail PASS final |
| Notes | PASS | Create/edit/delete/search/filter (sebelumnya); modal 320 diperbaiki dan lulus |
| Attachments | PASS | Upload PDF/PNG, download aman (200, `nosniff`, `Content-Disposition`), delete, reject PHP/TXT, oversize >5MB ditolak (lihat Known Limitation #1) |
| Calendar | PASS | Month/week/day, events, details, month nav (sebelumnya); responsive semua viewport lulus setelah fix |
| Monthly Recap | PASS | Periode default, navigasi bulan, breakdown per mata kuliah, tren 6 bulan, bulan kosong (sebelumnya); tabel vs cards lulus |
| Insights | PASS | Statistik, data grid, temuan produktivitas, progres per mata kuliah, chart mingguan (sebelumnya) |
| Targeted regression final | PASS | 48 assertions / 9 step, 0 gagal |
| Security | PASS | 42 assertions / 34 skenario, 0 gagal |
| Responsive | PASS | 118 checks + 7 table checks, 0 gagal |
| Empty user | PASS | 63 page checks + 18 nav checks, 0 gagal |
| `php artisan test` | PASS | 39 tests, 1047 assertions |
| `npm run build` | PASS | Vite build sukses |

---

## 5. Hasil detail

### 5.1 Targeted Regression Final (`phase8-regression.mjs`)

**48 assertions, 0 gagal; 9 step; 0 browser/network/HTTP error.**

Auth validation & flash:

- Login dengan password salah -> pesan `Email atau kata sandi tidak sesuai.`, tetap di `/login`, field password bersih, error node render.
- Register dengan email existing + password pendek -> tetap di `/register`, error email dan password tampil (minimal 2 error).
- Forgot password dengan email tidak terdaftar -> flash `.alert-banner` berisi `Jika email terdaftar, tautan reset kata sandi telah dikirim.`, tetap di `/forgot-password`. Email tidak terdaftar dipakai agar tidak menambah mail log.

Task create/edit dan `latest_log`:

- Membuat task `QA Regresi Latest Log` di course 1, deadline `2027-02-15`, status `belum`, progres 0% -> tampil di `/tasks` dan `/courses/1`, status `Belum Dimulai`, 0%, deskripsi/deadline sesuai, belum ada `Terakhir dikerjakan:`.
- Edit task: modal prefilled benar (`Edit Tugas`, title, description, deadline, status, progress 0), ubah deskripsi dan deadline ke `2027-02-16` -> flash `Tugas berhasil diperbarui.`, perubahan tampil di Tasks dan Course Detail, status/progres tetap.

Progress log & `latest_log` di kedua halaman:

- Log 0% dari Tasks (`QA Regresi Log Nol` / `Hasil log nol` / `Kendala log nol` / `Rencana log nol`) -> tersimpan, status menjadi `Sedang Dikerjakan`, 0%, `latest_log` tampil lengkap di Tasks dan Course Detail.
- Log 50% dari Course Detail (`QA Regresi Log Tengah`) -> prefilled progress 0, tersimpan, status `Sedang Dikerjakan`, 50%, `latest_log` di kedua halaman berganti ke log terbaru (log lama tidak lagi menjadi latest), Tasks menampilkan `Riwayat (2)`.
- Log 100% dari Tasks (`QA Regresi Log Selesai`) -> prefilled progress 50, tersimpan, status `Selesai`, 100%, checkbox checked, `latest_log` di kedua halaman berganti ke log selesai, Tasks menampilkan `Riwayat (3)`; timeline riwayat berisi 3 entri dengan log 0/50/100.
- Cleanup: task regresi dihapus via UI -> flash `Tugas berhasil dihapus.`, task tidak lagi ada di daftar.

### 5.2 Security (`phase8-security.mjs`)

**42 assertions, 0 gagal; 34 skenario, 0 gagal.**

Metode: probe keamanan menggunakan Node `fetch` dengan cookie session browser, header `X-XSRF-TOKEN` hasil decode token, dan `Sec-Fetch-Site: cross-site` agar CSRF enforcement benar-benar berjalan. Verifikasi DB dilakukan langsung ke database QA `notelf_v2_qa_phase8` via MariaDB CLI.

| Grup | Skenario | Status |
|---|---|---|
| IDOR / akses resource | Owner download attachment sendiri `/attachments/1` -> 200 dengan `Content-Disposition: attachment; filename=QA-Gambar.png` dan `X-Content-Type-Options: nosniff` | PASS |
| IDOR | Other `GET /courses/1` (owner) -> **403** | PASS |
| IDOR | Other `GET /attachments/1` (owner) -> **403** | PASS |
| IDOR | Other `GET /courses/4` (milik sendiri) -> 200 | PASS |
| IDOR | Other membuka 9 halaman (`/`, `/courses`, `/tasks`, `/notes`, `/schedules`, `/calendar`, `/recap`, `/insights`, `/profile`) tidak membocorkan 8 secret owner | PASS (0 leak) |
| IDOR / cross-tenant | Other `POST /tasks`, `/notes`, `/schedules` dengan `course_id` milik owner -> **422** `errors.course_id`, jumlah row tidak berubah | PASS (3 skenario) |
| Mutation authorization | Other `PUT`/`DELETE` course owner `/courses/1` -> **403** (2) | PASS |
| Mutation authorization | Other `PUT`/`DELETE` task owner `/tasks/1` -> **403** (2) | PASS |
| Mutation authorization | Other `PATCH /tasks/1/toggle` -> **403** | PASS |
| Mutation authorization | Other `POST /tasks/1/progress-logs` -> **403** | PASS |
| Mutation authorization | Other `PUT`/`DELETE` note owner `/notes/1` -> **403** (2) | PASS |
| Mutation authorization | Other `PUT`/`DELETE` schedule owner `/schedules/1` -> **403** (2) | PASS |
| Mutation authorization | Other `DELETE /attachments/1` -> **403** | PASS |
| CSRF | `POST /courses` tanpa token -> **419**, jumlah course sebelum/sesudah sama | PASS |
| CSRF | `POST /courses` dengan token salah -> **419**, tidak ada row baru | PASS |
| CSRF | `POST /courses` dengan token valid (decoded) -> **302** membuat course id6, row DB benar | PASS |
| CSRF | Cleanup `DELETE /courses/6` dengan token valid -> **302**, remaining row 0 | PASS |
| Mass assignment | Form course dengan injeksi `user_id=999` -> diabaikan, row DB memakai user authenticated (id2); course test dibersihkan via DELETE valid -> 0 remaining | PASS |
| Validation | UI modal course nama >120 karakter -> error `The nama mata kuliah field must not be greater than 120 characters.` | PASS |
| Validation | `POST /courses` nama kosong -> **422** `errors.name`, tidak ada row | PASS |
| Validation | `POST /courses` `sks=999` -> **422** `errors.sks`, tidak ada row | PASS |
| Validation | `POST /tasks` title/deadline kosong -> **422** `errors.title`, `errors.deadline`, tidak ada row | PASS |
| Validation | `POST /tasks` deadline invalid + `progress=150` -> **422** `errors.deadline`, `errors.progress`, tidak ada row | PASS |
| Validation | `POST /notes` title/content kosong -> **422**, tidak ada row | PASS |
| Validation | `POST /schedules` field wajib kosong -> **422** (`course_name`, `day`, `start_time`, `end_time`), tidak ada row | PASS |
| Validation | `POST /schedules` `end_time` sebelum `start_time` -> **422** `errors.end_time`, tidak ada row | PASS |
| Validation | `POST /tasks/6/progress-logs` activity kosong + progress invalid + tanggal masa depan -> **422** (`log_date`, `progress`, `activity`), tidak ada row | PASS |
| Validation | `PUT /profile` name/email kosong -> **422**, user tidak berubah | PASS |
| Integritas data | Snapshot DB owner sebelum vs sesudah seluruh unauthorized mutation identik (`changed: []`); owner tetap bisa membuka course 1, download attachment (200), data final tidak berubah | PASS |

Catatan: 13 respons 403, 419, dan 422 di atas adalah respons yang diharapkan dari probe; karena probe dilakukan via Node `fetch`, tidak muncul sebagai `httpErrors` pada browser console/network. Kunjungan browser selama security QA mencatat **0 error**.

### 5.3 Responsive (`phase8-responsive.mjs`)

Viewport: **1440x900, 1366x768, 1280x650, 1024x768, 768x1024, 390x844, 320x568**.

- Page checks: **84** = 70 owner checks (10 halaman: `/`, `/courses`, `/courses/1`, `/schedules`, `/tasks`, `/notes`, `/calendar`, `/recap`, `/insights`, `/profile` x 7 viewport) + 14 guest checks (`/login`, `/register` real setelah logout x 7 viewport).
- Hasil page checks: **84/84 PASS**. `hOverflow=false`, `overflowEls=0`, `clipped=0` (non-ellipsis), `overlaps=0`, layout desktop/mobile sesuai, error browser 0.
- Kalender month/week/day: **21/21 PASS** (3 mode x 7 viewport). Grid/cells/tab (3 tab) dan teks `Agenda Terpilih` terverifikasi; tidak ada overflow/clipping/overlap.
- Modal pada 390x844 dan 320x568: **10/10 PASS** untuk Task Form, Course Form, Note Form, Schedule Form, Progress Log Modal. Semua panel berada di dalam viewport, `panelHScroll=false`, seluruh kontrol di dalam batas panel, tidak ada document horizontal overflow, panel dapat di-scroll vertikal (`overflow-y: auto`) bila perlu, tombol tutup/Batal berfungsi.
- Drawer pada 768/390/320: **3/3 PASS**. Tertutup saat awal, terbuka dengan benar, navigasi link `Tugas` menuju `/tasks` dan drawer menutup otomatis, buka ulang lalu tutup via backdrop, tanpa overflow.
- Tabel recap: **7/7 PASS**. Breakdown table tampil pada viewport >=768 (cards pada <768); task table tampil pada >=1024 (cards pada <1024); tabel muat di viewport.
- Ellipsis: `ellipsisTruncatedCount=14` pada `/calendar` di semua viewport (label event kalender memang di-truncate dengan ellipsis sesuai desain Phase 7.1). Ini bukan clipping yang tidak disengaja; `clipped` non-ellipsis = 0.
- Touch target: **0 primary button** (`btn-primary`/`btn-secondary`) berukuran <36px. Terdapat **73 kontrol non-primary** <24px pada snapshot mobile/tablet (checkbox native 16x16/13x13, link teks inline seperti course 22px / `Lupa kata sandi?` 16px, tombol event kalender 16-20px). Tidak menyebabkan overlap/overflow; dicatat sebagai observasi minor di Remaining Issues.
- Label kalender mobile (evidence): pada 390 dan 320, header bulanan tampil `Sen Sel Rab Kam Jum Sab Min`; header mingguan tampil `Sen 28` ... `Min 3`; tidak ada overflow.
- Screenshot/evidence 320/390: `phase8-owner-calendar-320-month.png`, `phase8-owner-calendar-320-week.png`, `phase8-owner-calendar-390-month.png`, `phase8-owner-calendar-390-week.png`, `phase8-owner-schedules-320.png`, `phase8-owner-task-modal-320.png`.

### 5.4 Empty User (`phase8-empty-user.mjs`)

Akun `qa.empty@example.com` (Pengguna Kosong QA, tanpa data).

- Page checks: **63/63 PASS** = 9 halaman x 7 viewport (`/`, `/courses`, `/schedules`, `/tasks`, `/notes`, `/calendar`, `/recap`, `/insights`, `/profile`).
- Empty state yang terverifikasi di semua viewport:
  - Dashboard: `Belum ada tugas aktif`, `Belum ada jadwal hari ini`, `Belum ada catatan terbaru`.
  - Courses: `Belum ada mata kuliah`.
  - Schedules: `Belum ada jadwal kuliah`.
  - Tasks: `Tidak ada tugas`.
  - Notes: `Belum ada catatan`.
  - Calendar: `Tidak ada agenda`; jumlah event kalender 0.
  - Recap: `Belum ada tugas bulan ini`.
  - Insights: `Belum ada data tugas per mata kuliah`.
  - Profile: heading dan form lengkap; nilai input `Pengguna Kosong QA` / `qa.empty@example.com`.
- Zero data: dashboard 5 summary tiles (`0`, `0`, `0`, `0%`, `0%`) dan 3 focus stats (`0`, `0`, `0/0`); Recap 5 stat values (`0`, `0`, `0`, `0`, `0%`); Insights 4 stat values (`0`, `0`, `0%`, `0`); tidak ada rows tabel dummy.
- Tidak ada 27 string data owner/other/dummy yang dicek (mis. `QA Basis Data`, `QA Pemrograman Web`, `QA Tugas Tenggat Dekat`, `Other Secret`, `Rani Owner`, `Budi Other`, `Dr. QA Sari`, `SEC-001`) yang muncul di halaman mana pun.
- Layout 7 viewport: 0 horizontal overflow, 0 clipping, 0 overlap, layout desktop/mobile benar, 0 error browser.
- Navigasi: **18/18 PASS** = 9 halaman via sidebar desktop 1440 + 9 halaman via drawer mobile 390. URL, konten, active nav, dan penutupan drawer terverifikasi.
- Screenshot evidence: `phase8-empty-dashboard-1440.png`, `phase8-empty-dashboard-390.png`, `phase8-empty-calendar-320.png`.

### 5.5 Visual Evidence (`phase8-visual-evidence.mjs`)

**6 checks, 0 gagal**:

- Label kalender bulanan dan mingguan pada 390x844 dan 320x568 benar dan tanpa overflow.
- `/schedules` 320: tidak ada overlap antar kontrol interaktif dan tidak ada horizontal overflow.
- Task modal 320: panel 16..304px, file input 41..279px di dalam panel, `panelHScroll=false`, document overflow false.

### 5.6 Full Auth & CRUD/Integrasi Sebelumnya (tidak diulang penuh)

Putaran Phase 8 sebelumnya mencatat:

- Auth (`phase8-auth.mjs`): PASS seluruh step (guest redirect, login invalid, rate limit, register validation/success, logout, forgot/reset invalid & valid token, login password baru, profile update/password change).
- CRUD + 5 skenario integrasi (`phase8-crud.mjs`): **140 assertions, 0 gagal** (hasil di `phase8-crud-results.json`).

Pada putaran final, area yang relevan dengan perubahan CSS/Vue dan bug sebelumnya diverifikasi ulang lewat `phase8-regression.mjs` (Bagian 5.1).

---

## 6. Console / Network Monitoring

Semua script browser final (responsive, empty-user, regression, visual evidence) memantau `Runtime.exceptionThrown`, `console` error/warning, `Network.loadingFailed`, dan response HTTP >=400.

Hasil:

- Responsive: **0 exception, 0 console error, 0 console warning, 0 network failure, 0 HTTP error**.
- Empty user: **0 exception, 0 console error, 0 console warning, 0 network failure, 0 HTTP error**.
- Regression: **0 exception, 0 console error, 0 console warning, 0 network failure, 0 HTTP error**.
- Security: kunjungan browser **0 error**; probe Node `fetch` menghasilkan status yang diharapkan (200/403/419/422/302) dan tidak dihitung sebagai error aplikasi.
- QA server log (`qa-server-8126.log`): tidak ditemukan 500/419/422/Fatal/PHP Warning; hanya access log request normal.

---

## 7. Bug & Perbaikan

### 7.1 Temuan yang diperbaiki pada putaran final (responsive 320)

| ID | Severity | Lokasi | Gejala | Root cause | Perbaikan | Re-test |
|---|---|---|---|---|---|---|
| BUG-4 | Medium | `resources/css/app.css` + `resources/js/Pages/Calendar/Index.vue` | `/calendar` 320x568 overflow horizontal (scrollWidth > clientWidth) | `.workspace-main` tidak dibatasi `width: 100%` pada layout <=1023px; header kalender/tablist tidak wrap | `.workspace-main { width: 100%; }` pada `@media (max-width: 1023px)`; `flex-wrap` pada container bulan-nav dan tablist | PASS: 320/390 `/calendar` tidak overflow; 7 viewport calendar lulus |
| BUG-5 | Medium | `resources/js/Pages/Schedules/Index.vue` | 320x568 item jadwal: link mata kuliah overlap tombol Edit | Baris item jadwal tidak membungkus kontrol | Tambah `flex-wrap` pada baris item jadwal | PASS: schedule 320 no overlap, responsive 7 viewport lulus |
| BUG-6 | Medium | `resources/js/Components/TaskFormModal.vue`, `resources/js/Components/NoteFormModal.vue`, `resources/css/components.css` | Modal Task/Note 320: input file melebar melewati panel (`panelHScroll=true`) | Input file tidak dibatasi lebar | `w-full` pada input file kedua modal + global `input[type="file"] { max-width: 100%; }` | PASS: modal 320 Task/Note panel tidak scroll horizontal, kontrol di dalam panel |
| BUG-7 | Low | `resources/js/Pages/Calendar/Index.vue`, `resources/css/components.css` | Label hari/tanggal kalender terlalu panjang di layar sempit; padding/event terlalu lebar | Label panjang dan ukuran event tidak adaptif di <=639px | Label ringkas `Sen..Min` via `hidden sm:inline` / `sm:hidden`; `formatShortCompact()` untuk week view; media query <=639px untuk padding/event/see more | PASS: label 320/390 terverifikasi, clipped 0, ellipsis hanya intentional |

### 7.2 Perbaikan Phase 8 sebelumnya (tetap terverifikasi)

| ID | Lokasi | Perbaikan | Verifikasi final |
|---|---|---|---|
| BUG-1 | `resources/js/Pages/Tasks/Index.vue`, `resources/js/Pages/Courses/Show.vue` | `task.latestLog` -> `task.latest_log` agar "Terakhir dikerjakan" tampil | PASS regression: `latest_log` tampil di Tasks & Course Detail untuk log 0/50/100 |
| BUG-2 | `Login.vue`, `ForgotPassword.vue`, `ResetPassword.vue` | Tampilkan shared prop `flash` status/error dan `form.errors.token` | PASS regression auth validation/flash |
| BUG-3 | `D:\HermesTemp\opencode\phase8-lib.mjs` | `clickButton` hanya memilih elemen visible | PASS seluruh script final |

---

## 8. Inspeksi Laravel Log

File: `storage/logs/laravel.log`

Kondisi akhir: **size 91,479 bytes**, mtime **31 Desember 2026 12:08:27**, **7 entry**, tidak berubah selama QA final (termasuk setelah `php artisan test`).

Klasifikasi entry:

- 1x `testing.ERROR`: `SQLSTATE[HY000]: General error: 1 no such function: FIELD (Connection: sqlite, ...)` (30 Desember 2026 04:04:22) - error test SQLite historis, bukan runtime QA.
- 1x `local.ERROR`: `Maximum execution time of 30 seconds exceeded` (31 Desember 2026 11:18:19) - error lokal historis sebelum QA final.
- 5x `local.DEBUG`: konten email password reset (`From: NOTELF <hello@example.com>`) dari QA auth sebelumnya.

Tidak ada entry baru dari security, responsive, empty-user, regression, visual evidence, maupun test/build final.

---

## 9. Test Suite & Build

- `php artisan test` -> **39 tests, 1047 assertions, 39 passed**, durasi 77.312s.
- `npm run build` -> **PASS** (Vite 8.4.6, 602 modules, `public/build/assets/app-CC-UQk2Z.css` 65.96 kB, `public/build/assets/app-DLvhv7oi.js` 306.61 kB, manifest.json).
- Build final dijalankan setelah seluruh perubahan aplikasi.

---

## 10. Known Limitations

1. **PHP `upload_max_filesize=2M`, `post_max_size=8M`**: file >2MB (termasuk skenario 5MB yang UI/rule izinkan `max:5120`) ditolak oleh PHP sebelum rule Laravel dengan pesan "The lampiran failed to upload." Ini batasan environment PHP CLI, bukan bug aplikasi. **Upload 5MB tidak boleh diklaim berhasil.**
2. **CSRF bypass same-origin**: Laravel mengabaikan CSRF untuk request top-level dengan `Sec-Fetch-Site: same-origin` (desain framework). Oleh karena itu enforcement diuji dengan Node `fetch` memakai cookie session + decoded `X-XSRF-TOKEN` + `Sec-Fetch-Site: cross-site` (hasil: tanpa token/salah 419, valid 302).
3. **Touch target sekunder**: sebagian kontrol non-primary (checkbox, link teks inline, tombol event kalender) memiliki tinggi <24px pada viewport kecil; tidak ada primary action <36px dan tidak ada overlap/overflow.
4. **Working tree belum di-commit**: perubahan aplikasi Phase 8 dan update report ini masih berupa perubahan lokal.

---

## 11. Remaining Issues

1. **LIMIT-1**: batasan PHP `upload_max_filesize=2M` vs UI/rule 5MB (environment; tidak diubah).
2. **Minor observation**: 73 kontrol non-primary <24px pada snapshot mobile/tablet; tidak memblokir fungsi/layout.
3. **BUG-4 s.d. BUG-7**: sudah diperbaiki dan lulus re-test (tidak lagi menjadi remaining issue).
4. Perubahan aplikasi dan report belum di-commit.

---

## 12. Tabel Status

| Item | Status |
|---|---|
| Auth full suite (sebelumnya) | PASS |
| CRUD + 5 skenario integrasi (sebelumnya, 140 assertions) | PASS |
| Targeted regression final (48 assertions / 9 step) | PASS |
| Security (42 assertions / 34 skenario) | PASS |
| Responsive page checks (84/84) | PASS |
| Responsive calendar views (21/21) | PASS |
| Responsive modals (10/10) | PASS |
| Responsive drawers (3/3) | PASS |
| Responsive recap tables (7/7) | PASS |
| Visual evidence 320/390 (6/6) | PASS |
| Empty user pages (63/63) | PASS |
| Empty user navigation (18/18) | PASS |
| Console/network/HTTP monitoring | PASS (0 error) |
| Laravel log final | PASS (no new runtime errors) |
| `php artisan test` | PASS (39 tests / 1047 assertions) |
| `npm run build` | PASS |
| Cleanup QA services | PASS (3310/8126/9226 stopped; 3307 untouched/not listening) |
| Upload 5MB | SKIPPED / Known limitation (PHP 2M) |

---

## 13. File yang Berubah

Perubahan aplikasi (uncommitted, `git diff --stat` 6 file):

- `resources/css/app.css` - `.workspace-main { width: 100%; }` pada `@media (max-width: 1023px)`.
- `resources/css/components.css` - media query kalender mobile <=639px; `input[type="file"] { max-width: 100%; }`.
- `resources/js/Pages/Calendar/Index.vue` - `flex-wrap` nav/tablist; label hari ringkas `hidden sm:inline` / `sm:hidden`; `formatShortCompact()`.
- `resources/js/Pages/Schedules/Index.vue` - `flex-wrap` baris jadwal.
- `resources/js/Components/TaskFormModal.vue` - `w-full` pada input file.
- `resources/js/Components/NoteFormModal.vue` - `w-full` pada input file.
- `docs/phase-5/phase-8-full-application-browser-qa-report.md` - laporan final ini.

Perbaikan Phase 8 sebelumnya (Auth flash, `latestLog` -> `latest_log`, helper QA) sudah berada di basis kode sebelum putaran final dan diverifikasi ulang lewat regression.

File QA eksternal (di `D:\HermesTemp\opencode\`, bukan bagian repo): script dan hasil JSON/screenshot yang tercantum di Bagian 2.
