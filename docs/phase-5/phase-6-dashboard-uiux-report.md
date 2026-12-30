# PHASE 6 — Dashboard UI/UX Refinement

Tanggal: 30 Desember 2026  
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Fokus utama adalah Dashboard: kartu hitam "Fokus Hari Ini", sidebar, tata letak dashboard, kartu tugas, ringkasan bulan, dan konsistensi empty state. Seluruh implementasi bisnis, route, Inertia, dan database tidak diubah.

## 2. File yang diubah

- `resources/js/Pages/Dashboard.vue`
- `resources/js/Layouts/AppLayout.vue`
- `resources/js/Components/EmptyState.vue` (baru)
- `resources/js/Components/ProgressBar.vue`
- `resources/js/Components/ProgressLogList.vue`
- `resources/js/Pages/Schedules/Index.vue`
- `resources/js/Pages/Tasks/Index.vue`
- `resources/js/Pages/Notes/Index.vue`
- `resources/js/Pages/Courses/Index.vue`
- `resources/js/Pages/Courses/Show.vue`
- `resources/js/Pages/Calendar/Index.vue`
- `resources/js/Pages/Insights/Index.vue`
- `resources/js/Pages/Recap/Index.vue`
- `resources/css/app.css`
- `resources/css/components.css`

`public/build` juga diubah karena hasil `npm run build` (tidak dianggap perubahan source).

## 3. Perbaikan visual

### 3.1 Redesign kartu "Fokus Hari Ini"

- Header sekarang jelas: label kecil `RINGKASAN AKTIVITAS`, judul `Fokus Hari Ini`.
- Tiga area statistik seimbang:
  - Tugas aktif (`pendingCount`)
  - Sedang dikerjakan (`inProgressCount`)
  - Selesai bulan ini (`selesai/total` dari `monthlySummary`)
- Jika ada tugas aktif, setiap tugas menampilkan:
  - Judul
  - Mata kuliah
  - Deadline
  - Status (melalui `StatusBadge`)
  - Persentase progres (melalui `ProgressBar`)
- Jika tidak ada tugas aktif, tampil empty state dengan CTA `+ Tugas`.
- Action buttons: hanya satu tombol utama `Lanjutkan Tugas` (membuka log tugas pertama yang aktif) dan `Lihat Rekap Bulanan`, dengan flex-wrap agar tidak bertumpuk.
- Tombol `Lanjutkan` per tugas (di kartu tugas) sudah dihapus agar tidak terjadi duplikasi aksi yang membingungkan. Akses ke tugas lain tetap tersedia lewat link judul tugas ke `/tasks`.

### 3.2 Sidebar refinement

- Sidebar tidak lagi memiliki scrollbar internal: `.sidebar` memakai `overflow: hidden`, area navigasi dipisah menjadi `.sidebar-nav-section`, dan bagian bawah (Profil/Logout) dibungkus `.sidebar-bottom`.
- Profil dan Logout tetap berada di bagian bawah.
- Logout tidak lagi direntang lebar penuh.
- Navigasi desktop tetap sticky dengan tinggi viewport; pada tablet/mobile sidebar tetap off-canvas dan dibuka lewat tombol Menu.

### 3.3 Dashboard layout

- Header dashboard diformalisasi (`page-header`, `page-eyebrow`, `page-title`, `page-actions`).
- Kartu menggunakan kelas baru `dashboard-card`, `card-header`, dan tata jarak konsisten.
- Komposisi dua kolom pada desktop tetap dipertahankan; pada tablet (<1024px) dashboard berubah ke satu kolom agar kartu tidak terlalu sempit.
- Spacing, padding, radius, dan typography diarahkan ke token design yang sudah ada.

### 3.4 Kartu tugas

Kartu tugas di bagian `Deadline & Tugas Aktif` sekarang menampilkan:
- Judul (link ke `/tasks`)
- Status (`StatusBadge`)
- Mata kuliah, deadline, dan prioritas (`Tinggi` / `Sedang` / `Normal` dihitung dari deadline)
- Progress bar
- Tombol `Lanjutkan` per tugas sudah dihapus (duplikat dengan tombol utama `Lanjutkan Tugas`)

### 3.5 Ringkasan Bulan Ini

Diperluas dari tiga kotak statis menjadi lima tile konsisten:
- Total tugas
- Tugas selesai
- Tugas terlambat
- Completion rate
- Rata-rata progres

Distribusi tile dirancang seimbang: grid 3 kolom, dan tile terakhir (`Rata-rata progres`) memenuhi 2 kolom (`grid-column: span 2`).

Informasi total keseluruhan tetap ditampilkan di bawah.

### 3.6b Polishing detail (Phase 6.1)

- **Progress meta**: bar di `ProgressBar.vue` kini memakai kelas semantic `progress-meta`, `progress-label`, dan `progress-value` (menggantikan utility Tailwind). Kontras dipertingkat (`--ink-charcoal` untuk label, `--ink-deep` untuk nilai), label dapat di-truncate dengan ellipsis, nilai selalu `white-space: nowrap` dan tidak bisa tumpang dengan label, sehingga status dan persentase tidak bertabrakan.
- **Progress bar = persentase sebenarnya**: lebar fill memakai `width: {normalized}%`, sehingga 0% → 0%, 50% → 50%, 100% → 100%. Parsing nilai diperkuat agar string seperti `"50%"` juga diinterpretasikan sebagai 50 (nilai backend sebenarnya integer 0–100).
- **Sidebar**: `.sidebar-bottom` (Profil, Logout) kini dikelola lewat CSS dengan `display: flex`, `flex-direction: column`, `gap: var(--space-2)`, `padding-top: var(--space-4)`, dan garis batas atas; jarak antar item Profil/Logout dipertegas, tanpa kelas Tailwind yang bercampur.
- Kelas `.focus-task-actions` dan `.task-card-actions` sudah dihapus dari template Dashboard dan CSS karena tombol per tugas sudah ditonaktifkan kembali.

### 3.6 Empty state

Dibuat komponen reusable `EmptyState.vue` dan digunakan di:
- Dashboard
- Jadwal
- Tugas
- Catatan
- Mata Kuliah (Index dan Show)
- Kalender
- Insights
- Recap
- Progress log list

Empty state sekarang konsisten: judul jelas, deskripsi membantu, dan CTA (jika relevan) di dalam area aksi.

## 4. Hasil responsive

Diverifikasi lewat breakpoint CSS (tidak tersedia headless browser di lingkungan ini):

| Ukuran | Hasil |
|---|---|
| Desktop 1440×900 | Dua kolom dashboard; kartu Fokus Hari Ini di kolom utama, ringkasan/jadwal/catatan di kolom kanan. Fokus statistik 3 kolom, ringkasan 5 tile dalam grid 3 kolom dengan tile terakhir memenuhi 2 kolom. |
| Tablet 900×1024 | Breakpoint `max-width: 1023px` membuat dashboard satu kolom; sidebar off-canvas dengan tombol Menu. Fokus statistik dan ringkasan berubah ke satu kolom pada ≤767px. |
| Mobile 390×844 | Dashboard satu kolom; fokus statistik, summary tiles, task cards, dan empty state menyesuaikan satu kolom. Tombol menggunakan `flex-wrap`, sehingga tidak tumpuk. |

Tidak ada horizontal overflow yang ditimbulkan oleh CSS baru; grid menggunakan `minmax(0, 1fr)` dan flex items memiliki `min-width: 0` di beberapa tempat. Namun pemetaan visual di browser belum dapat diverifikasi karena browser headless tidak tersedia di environment ini.

## 5. Hasil pengujian

- `php artisan test`  
  **38 tests, 940 assertions — PASS**
- `php artisan test --configuration=phpunit.mariadb.xml`  
  **38 tests, 940 assertions — PASS**
- `npm run build`  
  **PASS** (602 modules, berhasil)

## 6. Masalah yang belum terselesaian

- Belum ada headless browser untuk screenshot/pengukuran tepat di 1440×900, 900×1024, dan 390×844.
- Beberapa halaman lama masih menggunakan Tailwind utility untuk layout, tetapi empty state sudah konsisten melalui komponen `EmptyState`.
- Tidak ada perubahan backend, database, route, atau logika bisnis.
