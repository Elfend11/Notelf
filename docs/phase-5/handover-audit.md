# NOTELF V2 — Phase 5 Handover Audit

Tanggal audit: 30 Desember 2026
Lokasi proyek: `C:\laragon\www\notelf-v2`
Legacy (tidak disentuh): `C:\xampp1\htdocs\notelf`

## 1. Kondisi Proyek Saat Ini

- Proyek **belum berupa repository Git** (tidak ada folder `.git` di `C:\laragon\www\notelf-v2`), sehingga tidak ada riwayat commit / diff untuk diperiksa. Pemeriksaan dilakukan langsung terhadap struktur file, isi kode, migration, dan database.
- Stack aktual: Laravel 13.50.0, PHP 8.5.5, Vue 3, Inertia.js 3.x, Tailwind CSS 4, Vite 8, MariaDB 11.4.14 (port 3307, database `notelf_v2`, test DB `notelf_v2_test`), SQLite untuk test (`:memory:`).
- Baseline Phase 1–4 lengkap dan berfungsi:
  - Auth (login, register, logout, forgot/reset password) dan Profile.
  - Schedule CRUD + deteksi bentrok (`ScheduleConflictService`).
  - Task CRUD + toggle selesai/belum + filter status.
  - Notes CRUD + pencarian.
  - Attachment polimorfik privat (task/note) dengan Policy.
  - Dashboard dengan data aktual (jadwal hari ini, tugas belum selesai, catatan terbaru).
  - User ownership + Policies untuk Schedule, Task, Note, Attachment.
- Baseline test terverifikasi saat audit:
  - SQLite: **12 tests, 61 assertions — PASS**
  - MariaDB `notelf_v2_test`: **12 tests, 61 assertions — PASS**
- Data pengembangan MariaDB `notelf_v2` (dipertahankan, tidak dihapus): 1 user, 1 schedule, 1 task, 1 note, 1 attachment.

## 2. Perubahan dari Coding Agent Sebelumnya

Tidak ditemukan artefak implementasi Phase 5 di source code:

- Tidak ada model/controller/migration/route/Form Request/Policy untuk Course, Progress Log, Calendar, Recap, maupun Insights.
- Folder `docs/phase-5/` belum ada; `docs/qa/dashboard/` ada tetapi kosong.
- File terakhir dimodifikasi 30 Desember 2026 pukul 12:29 (Dashboard.vue, test baseline) masih merupakan penyempurnaan baseline Phase 4.
- Dengan demikian tidak ada pekerjaan Phase 5 yang perlu dipertahankan/ditinjau ulang; implementasi Phase 5 dimulai dari baseline Phase 4 yang bersih.

## 3. Audit Fitur Phase 5

| Fitur | Status | Bukti / Catatan |
|---|---|---|
| Course Management | NOT IMPLEMENTED | Tidak ada tabel `courses`, model `Course`, CRUD, relasi, maupun halaman. |
| Schedule Integration | NOT IMPLEMENTED | `schedules` hanya punya `course_name` teks, belum ada `course_id`. |
| Task Integration | NOT IMPLEMENTED | `tasks` hanya punya `course_name` teks, belum ada `course_id`. |
| Task Progress Tracking | NOT IMPLEMENTED | Status hanya `belum`/`selesai`; belum ada `progress`, `completed_at`, riwayat, kendala, rencana. |
| Daily Progress Log | NOT IMPLEMENTED | Tidak ada tabel log progres maupun timeline. |
| Monthly Recap | NOT IMPLEMENTED | Tidak ada query/statistik rekap bulanan. |
| Academic Calendar | NOT IMPLEMENTED | Tidak ada route/halaman kalender. |
| Course-Based Notes | NOT IMPLEMENTED | `notes` hanya punya `course_name` teks, belum ada `course_id`/filter mata kuliah. |
| Productivity Insights | NOT IMPLEMENTED | Tidak ada halaman/statistik insight. |
| Dashboard Integration | PARTIAL | Dashboard Phase 4 sudah menampilkan jadwal hari ini, tugas pending, catatan terbaru, dan quick modal yang hanya mengarahkan ke halaman modul (belum quick form nyata dan belum ada progres/rekap bulanan). |
| Form Requests | PARTIAL | Validasi masih inline di controller untuk fitur lama; akan dimigrasikan bertahap. |
| Flash message global | NOT IMPLEMENTED | Controller mengirim `with('status')` tetapi middleware Inertia belum membagikan flash ke Vue. |

## 4. Struktur Database Saat Ini (sebelum Phase 5)

Tabel aplikasi di `notelf_v2` (MariaDB) dan migration yang sudah berjalan:

- `users`: id, name, email, email_verified_at, password, remember_token, timestamps.
- `schedules`: id, user_id (FK cascade), course_name varchar(120), lecturer nullable, day enum(Senin..Minggu), start_time, end_time, room nullable, timestamps. Index `(user_id, day)`.
- `tasks`: id, user_id (FK cascade), title varchar(150), course_name varchar(120), description nullable, deadline date, status enum('belum','selesai') default 'belum', timestamps. Index `(user_id, status, deadline)`.
- `notes`: id, user_id (FK cascade), title varchar(150), course_name varchar(120), content text, note_date date, timestamps. Index `(user_id, course_name)`.
- `attachments`: id, user_id (FK cascade), attachable_type/id (morphs), original_name, stored_name, mime_type, size_bytes, timestamps.
- Tabel framework: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `migrations`.

Catatan keamanan data:
- Tidak ada tabel duplikat, relasi bertentangan, atau migration destruktif.
- Semua data milik user via `user_id` FK cascade; tidak ada cross-user relation.
- Migration Phase 5 akan bersifat aditif (`courses`, kolom `course_id` nullable, kolom progres, tabel log) + backfill data lama ke tabel `courses`; tidak ada drop/truncate data.

## 5. Masalah dan Risiko yang Ditemukan

1. **Tidak ada Git** di proyek V2 — risiko kehilangan perubahan; disarankan inisialisasi Git setelah Phase 5 atau segera (tidak dilakukan tanpa persetujuan).
2. **Timezone aplikasi masih UTC** (`config/app.php`), sementara kode dan kebutuhan memakai `Asia/Makassar`. Beberapa kode memaksa `now('Asia/Makassar')`; perlu diselaraskan ke `Asia/Makassar`.
3. **Status task masih enum 2 nilai** di MariaDB (`belum`, `selesai`) dan check constraint di SQLite; perlu migrasi aman ke string dengan 4 status (`belum`, `sedang`, `menunggu`, `selesai`).
4. **Denormalisasi `course_name`** di schedules/tasks/notes; perlu dipertahankan sementara sebagai snapshot/kompatibilitas test lama sambil menjadikan `course_id` sumber relasi utama. Rename course harus menyinkronkan snapshot.
5. **Quick action Dashboard masih placeholder navigasi**, belum berupa form nyata.
6. **Flash status tidak tampil di UI** karena belum di-share ke Inertia.
7. Nama file Vue/encoding mengandung karakter em-dash; edit harus mempertahankan UTF-8.

## 6. Rencana Implementasi (Urutan)

1. **Course Management**: migration `courses`, backfill `course_id` di schedules/tasks/notes, model `Course`, `CourseService`, Policy, Form Request, controller, halaman Index/Show.
2. **Integrasi Course–Schedule–Task–Notes**: Form Request + relasi `course_id` di ketiga modul, fallback kompatibilitas `course_name`, form memakai pilih mata kuliah, detail course/schedule dapat membuat tugas terkait.
3. **Task Progress Tracking**: migration kolom `progress`, `completed_at`, ubah `status`; `TaskProgressService` menegakkan aturan 100% ⇔ Selesai; UI status/progress/badge.
4. **Daily Progress Log**: tabel `task_progress_logs`, model, endpoint store (append-only), timeline & ringkasan "terakhir dikerjakan" pada detail tugas.
5. **Monthly Task Recap**: `AcademicStatsService`, halaman `/recap` dengan periode berdasarkan deadline, breakdown per mata kuliah, tren antar bulan.
6. **Academic Calendar**: halaman `/calendar` bulanan/mingguan/harian dengan event jadwal, deadline, dan tanggal selesai yang dapat diklik.
7. **Academic Productivity Insights**: halaman `/insights` dengan statistik aktual dan pernyataan yang hanya didukung data.
8. **Dashboard Integration**: jadwal hari ini, deadline terdekat, tugas dikerjakan + progres + rencana berikutnya, catatan terbaru, ringkasan bulanan, quick action nyata (Tambah Jadwal, Tambah Tugas, Tambah Catatan, Lanjutkan Tugas).
9. **Testing & QA**: tambah feature test Phase 5, jalankan SQLite + MariaDB + `npm run build`, dokumentasi laporan akhir.

## 7. File yang Akan Dilanjutkan / Dibuat

- Migration baru (aditif): `courses`, `course_id` pada 3 tabel, progress fields, `task_progress_logs`.
- Backend: `Course`, `TaskProgressLog`, update `Schedule`/`Task`/`Note`/`User`; `CourseService`, `TaskProgressService`, `AcademicStatsService`; `CoursePolicy`; Form Request untuk Course/Schedule/Task/Note/ProgressLog; controller Course, TaskProgressLog, Calendar, Recap, Insight; update controller lama & Dashboard; `routes/web.php`; `AppServiceProvider`; `config/app.php`.
- Frontend: komponen modal reusable (`ScheduleFormModal`, `TaskFormModal`, `NoteFormModal`, `ProgressLogModal`, `ProgressBar`, `StatusBadge`), halaman `Courses/Index`, `Courses/Show`, `Calendar/Index`, `Recap/Index`, `Insights/Index`, update `Dashboard`, `Tasks/Index`, `Notes/Index`, `Schedules/Index`, `AppLayout`, CSS utilitas.
- Tests: feature test Phase 5 (course, integrasi, progress, log, recap, kalender, insights, dashboard, ownership/IDOR).
