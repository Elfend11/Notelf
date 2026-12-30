# PHASE 7.2 — Task Management & Progress Tracking UI/UX Audit

Tanggal: 30 Desember 2026
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Audit dilakukan pada halaman Tugas (`resources/js/Pages/Tasks/Index.vue`), halaman tugas di mata kuliah (`resources/js/Pages/Courses/Show.vue`), `resources/js/Components/ProgressLogList.vue`, `resources/js/Components/ProgressLogModal.vue`, `resources/js/Components/TaskFormModal.vue`, dan backend `TaskController`.

Temuan utama: satu bug fungsional (nama relasi salah sehingga blok "Terakhir dikerjakan" tidak pernah tampil), dua gap UI (pencarian dan prioritas tidak tersedia), dan beberapa perbaikan pada riwayat log serta lampiran.

## 2. Temuan audit

### Bug (fungsional)

1. **Blok "Terakhir dikerjakan" tidak pernah tampil** di `Tasks/Index.vue` dan `Courses/Show.vue`.
   - Cause: template membaca `task.latest_log`, sedangkan relasi Eloquent dari `App\Models\Task` bernama `latestLog` (sudah eager-load oleh `TaskController::index` dengan `->with([... 'latestLog'])`).
   - Akibat: `task.latest_log` selalu `undefined`, sehingga tanggal terakhir dikerjakan, aktivitas, rencana berikutnya tidak ditampilkan.
2. **Riwayat log tidak terurut secara kronologis** di `ProgressLogList.vue`.
   - Cause: relasi `Task::logs()` mengurutkan `log_date` dan `id` secara descending (terbaru dulu).
   - Akibat: timeline tampak terbalik.

### Gap UI

3. **Pencarian tidak tersedia** di halaman Tugas (tidak ada input pencarian; backend `TaskController::index` tidak menangani query `q`).
4. **Prioritas tidak ditampilkan** di kartu tugas (butuh prioritas Tinggi/Sedang/Normal berbasis deadline, sama seperti di Dashboard).
5. **Lampiran di kartu tugas**: hanya nama file yang tampil; jenis file tidak dikenali; tidak ada tombol penghapusan (route `DELETE /attachments/{attachment}` sudah ada, hanya UI-nya yang hilang).

### Sudah benar (tidak diubah)

- Filter status (Semua/Belum Dimulai/Sedang Dikerjakan/Menunggu/Selesai) dan filter mata kuliah berfungsi.
- Invariant status ↔ progres terjaga di backend (`TaskProgressService`): progres 100% ⇒ status `selesai`; status `selesai` ⇒ progres 100%; toggle menandai selesai (progress 100) atau kembali ke `belum` (progress 0). UI di `TaskFormModal` mensinkronkan status/progres.
- Form ProgressLogModal: tanggal, progres setelah aktivitas (range + angka), aktivitas (wajib), hasil, kendala, rencana berikutnya.
- Empty state informatif di halaman Tugas.
- Tombol tambah/edit/hapus tugas jelas dan memakai konfirmasi untuk penghapusan.
- Tidak ada route edit/hapus untuk log progres (hanya `POST /tasks/{task}/progress-logs`) — sesuai aturan backend, hanya penambahan yang didukung.

## 3. File yang diubah

- `app/Http/Controllers/TaskController.php`
- `resources/js/Pages/Tasks/Index.vue`
- `resources/js/Pages/Courses/Show.vue`
- `resources/js/Components/ProgressLogList.vue`

## 4. Perbaikan UI/UX

### `resources/js/Pages/Tasks/Index.vue`
- **Pencarian**: menambahkan input pencarian ("Cari judul, isi, atau mata kuliah...") dengan tombol `Cari` dan `Reset`, mengirim query `q` ke `/tasks`; pencarian cocok dengan `title`, `description`, dan `course_name` (backend).
- **Prioritas**: baris info tugas sekarang juga menampilkan `· Prioritas: Tinggi|Sedang|Normal` (dihitung dari tenggat, pola yang sama dengan Dashboard).
- **Lampiran**: setiap lampiran ditampilkan dengan ikon 📎, label jenis (PDF/Gambar/Dokumen/Lampiran berdasarkan `mime_type`) dan nama file, plus tombol `Hapus` dengan konfirmasi (`window.confirm`) yang memanggil `DELETE /attachments/{id}`.
- **"Terakhir dikerjakan"**: diperbaiki menjadi `task.latestLog` dan kini juga menampilkan Hasil dan Kendala dari log terakhir (bersama tanggal, aktivitas, dan rencana berikutnya).
- Pencarian dipertahankan saat mengubah filter status/mata kuliah/urutkan (query `q` ikut dikirim).

### `resources/js/Pages/Courses/Show.vue`
- "Terakhir dikerjakan" diperbaiki menjadi `task.latestLog` dengan penambahan Hasil dan Kendala.

### `resources/js/Components/ProgressLogList.vue`
- Riwayat kini diurutkan secara kronologis (oldest first) via computed `sortedLogs` (dari data terbaru-first menjadi urut tanggal/id ascending).

## 5. Perbaikan fungsional

- `TaskController::index` mendukung query `q` (search) dan menyertakan `q` di `filters` untuk prefill input pencarian.
- Tidak ada perubahan pada route, database, migration, atau logika bisnis.

## 6. Hasil responsive check

Tidak ada headless browser di environment ini, sehingga visual QA di ukuran tepi per sisi (1440×900, 900×1024, 390×844) belum dapat diverifikasi. Perubahan bersifat struktural/template sederhana dengan kelas Tailwind yang sudah ada (`flex flex-wrap`, `flex-col`, `max-w-xl`, `gap-2/3`), sehingga tidak menambah horizontal overflow yang baru; grid/card tugas tetap menggunakan flex-wrap.

## 7. Hasil pengujian

- `php artisan test`
  - **38 tests, 940 assertions — PASS**
- `php artisan test --configuration=phpunit.mariadb.xml`
  - **38 tests, 940 assertions — PASS**
- `npm run build`
  - **PASS** (602 modules, berhasil)

## 8. Batasan

- Belum ada headless browser, jadi visual QA di tiga ukuran viewport belum dapat diukur langsung.
- Tidak ada halaman detail tunggal untuk tugas (route `/tasks/{task}` tidak ada); kartu tugas dengan riwayat yang bisa dilipat berfungsi sebagai detail, sesuai batasan "jangan mengubah route".
- Edit/hapus log progres tidak didukung oleh backend (hanya store), sehingga tidak ditambahkan.
