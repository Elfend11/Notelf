# NOTELF V2 — Your Academic Space.

Aplikasi produktivitas akademik mahasiswa berbasis **Laravel 13 + Vue 3 + Inertia.js + Tailwind CSS + MariaDB 11.4.14**.

## 1. Persyaratan Sistem
- **PHP:** `8.5.5` (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `tokenizer`, `xml`, `curl`, `zip`)
- **Database:** `MariaDB 11.4.14` (port `3307`, `utf8mb4`)
- **Node.js & npm:** `v24.16.0` / `11.13.0`
- **Composer:** `2.9.7`

## 2. Instalasi & Konfigurasi Environment
1. Salin `.env.example` menjadi `.env` dan jalankan `php artisan key:generate`.
2. Atur konfigurasi MariaDB di `.env`:
   ```env
   APP_NAME=NOTELF
   APP_ENV=local
   APP_DEBUG=true
   DB_CONNECTION=mariadb
   DB_HOST=127.0.0.1
   DB_PORT=3307
   DB_DATABASE=notelf_v2
   ```
3. Jalankan migrasi & build aset:
   ```bash
   composer install
   npm install
   php artisan migrate
   npm run build
   ```

## 3. Arsitektur & Skema Database (ERD)
- **Backend (`app/`):** `DashboardController`, `ScheduleController`, `TaskController`, `NoteController`, `AttachmentController`, `ProfileController`, `AuthController`, `PasswordResetController`, `ScheduleConflictService`, `AttachmentStorageService`, dan Policies (`SchedulePolicy`, `TaskPolicy`, `NotePolicy`, `AttachmentPolicy`).
- **Frontend (`resources/js/`):** `Layouts/AppLayout.vue`, `Pages/Dashboard.vue`, `Pages/Schedules/Index.vue`, `Pages/Tasks/Index.vue`, `Pages/Notes/Index.vue`, `Pages/Profile/Edit.vue`, serta halaman Auth.
- **Relasi Database:**
  - `users` `1──*` `schedules` (`ON DELETE CASCADE`)
  - `users` `1──*` `tasks` (`ON DELETE CASCADE`)
  - `users` `1──*` `notes` (`ON DELETE CASCADE`)
  - `users` `1──*` `attachments` (polimorfik `attachable_type` + `attachable_id`, `ON DELETE CASCADE`)

## 4. Panduan Pengguna Singkat
- **Dashboard (`/`):** Ringkasan Fokus Hari Ini, jadwal hari ini, tugas belum selesai terdekat, dan catatan terbaru.
- **Jadwal (`/schedules`):** Kelola jadwal mingguan dengan validasi jam dan deteksi bentrok otomatis.
- **Tugas (`/tasks`):** Kelola tugas, filter status, toggle selesai/belum, dan lampiran privat.
- **Catatan (`/notes`):** Kelola catatan per mata kuliah, pencarian (`q`), dan lampiran privat.
- **Profil (`/profile`):** Perbarui nama/email dan ubah kata sandi.

## 5. Pengujian
```bash
php artisan test
```
- **SQLite (`:memory:`):** `11 tests, 11 passed, 53 assertions`
- **MariaDB `11.4.14` (`notelf_v2_test`, port `3307`):** `11 tests, 11 passed, 53 assertions`

## 6. Panduan Deployment Produksi
- Set `APP_ENV=production` dan `APP_DEBUG=false`.
- Pastikan `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, dan `npm run build` dijalankan.
- Pastikan direktori `storage/app/private/attachments` berada di luar `public/` dan memiliki izin tulis untuk web server.
