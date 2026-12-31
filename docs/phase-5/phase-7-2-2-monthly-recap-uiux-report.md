# PHASE 7.2.2 — Monthly Recap UI/UX Audit & Refinement

Tanggal: 31 Desember 2026  
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Audit dan penyempurnaan dilakukan pada halaman Monthly Recap (`/recap`). Fokus utama adalah tabel **Breakdown per Mata Kuliah** yang sebelumnya memiliki horizontal scrollbar, sekaligus audit menyeluruh terhadap summary cards, tabel **Daftar Tugas**, header navigasi bulan, grafik tren, empty state, dan integritas perhitungan rekap.

Perubahan utama:

- Breakdown per Mata Kuliah sekarang memakai **compact table** pada desktop/tablet (4 kolom inti + distribusi status di bawah nama mata kuliah) dan **card-based breakdown** pada mobile.
- Tabel Daftar Tugas memakai tabel penuh pada desktop dan **card list** pada tablet/mobile.
- Summary cards dilengkapi menjadi **5 kartu** konsisten dengan data aktual; kartu "Belum Selesai" dihitung dari `total - selesai`.
- Bug interpolasi label bulan pada `EmptyState` diperbaiki.
- Navigasi bulan, grafik tren, dan grid summary mobile disesuaikan agar tidak overflow pada 320×568.

Tidak ada perubahan pada route, autentikasi, migration, database, atau business logic backend. Perubahan Phase 7.2.1 yang belum di-commit (`resources/css/app.css`, `resources/js/Layouts/AppLayout.vue`) tetap dipertahankan dan tidak diubah pada fase ini.

## 2. Audit awal

### File yang diperiksa

- `resources/js/Pages/Recap/Index.vue` — halaman Monthly Recap.
- `app/Http/Controllers/RecapController.php` — resolver bulan dan query tasks.
- `app/Services/AcademicStatsService.php` — `monthBounds`, `summarize`, `monthlyRecap`, `monthlyTrend`.
- `app/Models/Task.php`, `app/Models/Course.php`, migration terkait (`tasks`, `courses`, progress tracking).
- `resources/css/components.css` — `.data-table`, `.table-shell`, `.stat-grid`, `.stat-card`, `.chart-bars`, `.summary-tiles`, `.task-card`.
- `resources/css/app.css` — shell, `.workspace-main`, breakpoint.
- `resources/js/Components/EmptyState.vue`, `ProgressBar.vue`, `StatusBadge.vue`.
- `resources/js/Pages/Dashboard.vue` — pembanding pola summary tiles dan task card.
- `tests/Feature/Phase5AcademicProductivityTest.php`, `tests/Feature/Phase5AcademicSuiteTest.php` — coverage rekap yang sudah ada.

### Temuan audit

1. **Horizontal scrollbar pada Breakdown per Mata Kuliah**
   - Tabel memiliki 7 kolom (`Mata Kuliah`, `Total`, `Selesai`, `Sedang`, `Menunggu`, `Terlambat`, `Progres`) di dalam kartu setengah lebar pada grid `xl:grid-cols-2`.
   - Pengukuran baseline di Chrome headless:
     - 1440×900: `.table-shell` `clientWidth = 491`, `scrollWidth = 594` → scrollable, kolom `Progres` terpotong.
     - 1280×650: `clientWidth = 411`, `scrollWidth = 594` → scrollable.
   - Hal yang sama terjadi pada lebar kartu setengah kolom di 1366×768.
2. **Tabel Daftar Tugas**
   - Memiliki 5 kolom dan memakai `.table-shell` dengan `overflow-x: auto`; di layar kecil tabel tidak nyaman dan memunculkan scroll internal.
3. **Bug interpolasi teks EmptyState**
   - `description="Rekap per mata kuliah ... {{ recap.label }}."` adalah atribut statis, sehingga Vue tidak menginterpolasi `{{ recap.label }}`; teks literal `{{ recap.label }}` akan tampil saat belum ada tugas.
4. **Summary cards tidak lengkap**
   - Implementasi aktual halaman Rekap memiliki 4 `.stat-card` (Total, Selesai, Rata-rata Progres, Terlambat), bukan 5 seperti pola ringkasan bulanan di Dashboard.
   - Informasi "Tugas belum selesai" tidak ditampilkan eksplisit, dan `completion_rate` hanya muncul sebagai hint di kartu Selesai.
5. **Header navigasi bulan**
   - Grup tombol `← Bulan Sebelumnya / badge periode / Bulan Berikutnya →` tidak memiliki aturan wrap yang aman; pada 320px berpotensi melebar/overflow.
6. **Grafik Tren 6 Bulan**
   - `.chart-bar-label` memakai `white-space: nowrap` dalam 6 kolom flex; pada lebar mobile sempit berpotensi saling mendekat/overflow. Kartu juga ikut stretch setinggi kartu Breakdown sehingga menyisakan ruang kosong besar di bawah legend.
7. **Grid summary Dashboard mobile**
   - `.summary-tile:last-child { grid-column: span 2; }` tetap berlaku pada media query mobile yang mengubah grid menjadi 1 kolom; berpotensi membuat kolom implisit. Ini diperbaiki agar konsisten untuk kartu ringkasan bulanan.
8. **Perhitungan data**
   - Audit `AcademicStatsService` tidak menemukan kesalahan agregasi: periode berdasarkan `deadline`, isolasi `user_id`, status counts, persentase penyelesaian dibulatkan integer, rata-rata progres dibulatkan 1 desimal, grouping per `course_id` dengan fallback legacy `course_name`, dan trend 6 bulan berurutan.
   - `RecapController` memuat daftar tasks dan `monthlyRecap` memuat tasks lagi (dua query set). Tidak diubah karena tidak menimbulkan kesalahan data dan constraint meminta tidak mengubah business logic tanpa alasan terbukti.

## 3. Root cause

- **Breakdown**: struktur data memiliki 7 metrik per mata kuliah, tetapi layout grid membagi ruang menjadi dua kartu setengah lebar. Tabel dipaksa menampilkan seluruh kolom dengan lebar minimum konten, melebihi lebar kartu, sehingga `.table-shell` menampilkan horizontal scrollbar dan memotong kolom Progres. Tidak ada breakpoint yang mengubah tabel menjadi compact/card.
- **Daftar Tugas**: tabel 5 kolom hanya mengandalkan `.table-shell` scroll, tanpa alternatif card untuk layar kecil.
- **EmptyState**: interpolasi Vue ditulis di dalam atribut HTML biasa, bukan binding (`:description`).
- **Summary cards**: hanya 4 metrik yang dirender, belum ada tile eksplisit "Belum Selesai".
- **Header/grafik mobile**: tidak ada aturan responsif khusus untuk grup tombol bulan dan label grafik 6 bulan.
- **Dashboard mobile**: aturan `span 2` pada tile terakhir tidak di-reset di media query 1 kolom.

## 4. File yang diperiksa dan diubah

### Diubah

- `resources/js/Pages/Recap/Index.vue`
- `resources/css/components.css`
- `tests/Feature/Phase5AcademicProductivityTest.php`
- `docs/phase-5/phase-7-2-2-monthly-recap-uiux-report.md` (laporan ini)

### Diperiksa, tidak diubah

- `app/Http/Controllers/RecapController.php`
- `app/Services/AcademicStatsService.php`
- `app/Models/Task.php`, `app/Models/Course.php`
- `resources/css/app.css`, `resources/css/tokens.css`
- `resources/js/Layouts/AppLayout.vue` (perubahan Phase 7.2.1 dibiarkan utuh)
- `resources/js/Components/EmptyState.vue`, `ProgressBar.vue`, `StatusBadge.vue`
- `resources/js/Pages/Dashboard.vue`
- `database/migrations/*` (tidak diubah)

## 5. Perbaikan responsive

### 5.1 Breakdown per Mata Kuliah

- **Desktop/tablet (≥768px): compact table** dengan 4 kolom inti:
  - `Mata Kuliah` (fleksibel, wrap teks panjang dengan `overflow-wrap: anywhere`)
  - `Total` (rata kanan)
  - `Selesai` (rata kanan)
  - `Progres` (bar + persentase)
- Distribusi status per mata kuliah (`Belum`, `Sedang`, `Menunggu`, `Terlambat`) dipindahkan menjadi meta kecil di bawah nama mata kuliah, sehingga tidak ada informasi yang hilang dan tidak perlu 7 kolom sempit. Terlambat > 0 diberi warna danger.
- Header dan isi kolom numerik sama-sama rata kanan; kolom progres sama-sama rata kiri; lebar kolom diatur lewat `colgroup` + `table-layout: fixed` sehingga tidak ada scroll horizontal.
- **Mobile (<768px): card-based breakdown** — setiap mata kuliah menjadi kartu berisi nama + jumlah tugas, progress bar + persentase, dan badge status `Belum/Sedang/Menunggu/Selesai/Terlambat` (badge Terlambat hanya tampil jika > 0).
- Link mata kuliah tetap berfungsi menuju `/courses/{id}`; tugas legacy tanpa `course_id` tetap tampil sebagai teks biasa.

### 5.2 Daftar Tugas

- **Desktop (≥1024px): tabel** dengan `table-layout: fixed`, proporsi kolom persentase, teks panjang wrap, status badge dapat wrap, progres bar + persentase sejajar.
- **Tablet/mobile (<1024px): card list** memakai gaya `.task-list` / `.task-card` yang sudah ada di Dashboard (judul, StatusBadge, mata kuliah, tenggat, ProgressBar dengan label), sehingga konsisten dan tidak ada scroll horizontal.
- Tidak ada `.table-shell` yang tersisa di halaman Rekap; semua tabel memakai lebar 100% dan tidak scrollable.

### 5.3 Summary cards

- Lima `.stat-card` dalam `.recap-summary-grid`:
  1. **Total Tugas** — total; hint: `X belum selesai`.
  2. **Selesai** — selesai; hint: `X% completion rate`.
  3. **Belum Selesai** — `total - selesai`; hint: belum, sedang, atau menunggu.
  4. **Terlambat** — belum selesai & lewat tenggat.
  5. **Rata-rata Progres** — rata-rata progres seluruh tugas bulan ini.
- Grid: 5 kolom pada ≥1280px; 3 kolom pada 640–1279px dengan tile terakhir span 2; 2 kolom pada <640px dengan tile terakhir span 2. Semua nilai berasal dari props backend (tidak ada angka statis/dummy).
- `summary-tiles` Dashboard mobile juga di-reset `grid-column: auto` untuk tile terakhir agar grid 1 kolom tidak membuat kolom implisit.

### 5.4 Header, grafik, dan empty state

- Header bulan memakai `.recap-header` fleksibel; pada ≤639px tombol sebelumnya/berikutnya menjadi grid 2 kolom dengan badge periode di baris atas; pada ≤359px menjadi 1 kolom penuh. Tidak ada overflow di 320px.
- Kartu Tren 6 Bulan memakai flex column sehingga area grafik mengisi tinggi kartu dan legend berada di bawah; label grafik boleh wrap dan gap diperkecil di mobile.
- `EmptyState` Breakdown memakai binding `:description` sehingga label bulan terinterpolasi dengan benar.

## 6. Pemeriksaan data integrity

Verifikasi dilakukan dengan database SQLite sementara (`D:\HermesTemp\opencode\notelf-recap-qa.sqlite`) berisi data aktual yang dibuat untuk QA (bukan data dummy dalam kode aplikasi), ditambah automated feature test baru.

### 6.1 Skenario data QA (Desember 2026)

Data QA: 3 course + 1 tugas legacy tanpa `course_id` (`Kuliah Umum`), total 9 tugas.

| Metrik | Nilai backend | Hasil di UI/verifikasi |
|---|---|---|
| Total tugas | 9 | 9 |
| Selesai | 3 | 3 |
| Belum selesai (`total - selesai`) | 6 | 6 |
| Belum / Sedang / Menunggu | 3 / 2 / 1 | badges: Belum 3, Sedang 2, Menunggu 1 |
| Terlambat | 6 | 6 (konsisten dengan tugas belum selesai yang tenggatnya lewat 31 Des 2026) |
| Completion rate | 33% | 33% |
| Rata-rata progres | 52.2% | 52.2% |
| Breakdown per course | Total 3+3+2+1 = 9; Selesai 1+1+1+0 = 3 | Semua baris tampil dan jumlahnya konsisten |
| Avg progress per course | 56.7 / 53.3 / 70 / 0 | Tampil sesuai perhitungan |
| Tugas legacy `course_id = null` | Terkelompok `Kuliah Umum` | Tampil tanpa link course |

### 6.2 Edge cases

- **Belum ada tugas & belum ada mata kuliah** (`2025-01`): summary semua 0 (`total`, `selesai`, `belum`, `sedang`, `menunggu`, `terlambat`, `completion_rate`, `avg_progress`), `by_course` kosong, `tasks` kosong, trend 6 bulan berisi nol; UI menampilkan kedua empty state.
- **Teks empty state**: terverifikasi di browser menampilkan `"... dengan tenggat di Januari 2025."` — bukan literal `{{ recap.label }}`.
- **Semua tugas selesai** (`2026-11`): total 2, selesai 2, belum selesai 0, terlambat 0, completion rate 100%, avg progress 100%; badge Terlambat tidak ditampilkan; breakdown card menampilkan `Selesai 2` dan status lain 0.
- **Tidak ada aktivitas pada bulan dipilih** (`2026-09`): summary 0, `by_course` kosong, `tasks` kosong.
- **Isolasi user & batas bulan** sudah dicakup test existing dan tetap PASS.

Automated test baru `test_monthly_recap_handles_empty_all_completed_and_legacy_course_months` ditambahkan ke `Phase5AcademicProductivityTest` untuk mengunci perilaku edge case tersebut.

## 7. Hasil testing

### 7.1 Laravel test suite

```sh
php artisan test
```

Hasil: **PASS — 39 tests, 1047 assertions** (sebelumnya 38 tests; +1 test baru untuk edge case rekap).

### 7.2 Vite build

```sh
npm run build
```

Hasil: **PASS — 602 modules transformed**, tanpa error/warning build.

Asset hasil build:
- `public/build/assets/app-DGkr-jFP.css`
- `public/build/assets/app-C5IePkDW.js`

### 7.3 Verifikasi interaksi browser

- Klik `← Bulan Sebelumnya`: URL berubah ke `/recap?month=2026-11`, label berubah ke `November 2026`.
- Klik `Bulan Berikutnya →`: kembali ke `/recap?month=2026-12`.
- Klik nama mata kuliah pada baris pertama Breakdown: berhasil menuju `/courses/{id}` sesuai href.

## 8. Visual QA

Visual QA dilakukan nyata menggunakan **Chrome headless + Chrome DevTools Protocol** terhadap aplikasi Laravel yang berjalan dengan database SQLite sementara pada `http://127.0.0.1:8124`.

### 8.1 Hasil pengukuran DOM

| Viewport | Horizontal overflow halaman | Summary cards | Breakdown | Tabel tugas | Teks terpotong / keluar viewport | Scroll table-shell |
|---|---|---|---|---|---|---|
| 1440×900 | Tidak | 5 kartu, 1 baris, tinggi seragam 131.4px | Tabel terlihat, `clientWidth = scrollWidth = 491` | Tabel terlihat, tidak scroll | 0 / 0 | 0 |
| 1366×768 | Tidak | 5 kartu, 1 baris, tinggi seragam 131.4px | Tabel, `454 = 454` | Tabel, tidak scroll | 0 / 0 | 0 |
| 1280×650 | Tidak | 5 kartu, 1 baris, tinggi seragam 131.4px | Tabel, `411 = 411` | Tabel, tidak scroll | 0 / 0 | 0 |
| 1024×768 | Tidak | 5 kartu, grid 3 kolom (3+2) | Tabel, `635 = 635` | Tabel, tidak scroll | 0 / 0 | 0 |
| 768×1024 | Tidak | 5 kartu, grid 3 kolom (3+2) | Tabel, `655 = 655` | Card list (9 kartu) | 0 / 0 | 0 |
| 390×844 | Tidak | 5 kartu, grid 2 kolom (2+2+1 penuh) | Card breakdown (4 kartu) | Card list (9 kartu) | 0 / 0 | 0 |
| 320×568 | Tidak | 5 kartu, grid 2 kolom (2+2+1 penuh) | Card breakdown (4 kartu) | Card list (9 kartu) | 0 / 0 | 0 |
| 1440×900 (bulan kosong) | Tidak | 5 kartu nilai 0 | EmptyState | EmptyState | 0 / 0 | 0 |
| 390×844 (bulan kosong) | Tidak | 5 kartu nilai 0 | EmptyState | EmptyState | 0 / 0 | 0 |
| 390×844 (semua selesai) | Tidak | 5 kartu (2/2/0/0/100%) | Card `Selesai 2`, tanpa badge Terlambat | Card list | 0 / 0 | 0 |

Pemeriksaan tambahan:
- Label grafik Tren 6 Bulan: 0 label keluar batas kartu di semua viewport.
- `.table-shell` di halaman Rekap: 0 elemen (tidak ada tabel scrollable).
- Header/navigasi bulan: semua tombol berada di dalam viewport; pada 390×844 tombol prev/next sejajar di baris yang sama di bawah badge periode; pada 320×568 masing-masing full-width dan tidak overflow.
- Regresi Dashboard mobile 390×844: 5 summary tiles tersusun 1 kolom (masing-masing lebar 308px), tidak ada horizontal overflow.

### 8.2 Review screenshot

Screenshot diambil dan direview visual untuk 1440×900, 1366×768, 1280×650, 1024×768, 768×1024, 390×844, 320×568, empty state 1440/390, all-done 390, breakdown cards mobile, task cards mobile, dan Dashboard mobile.

Hasil review visual:
- Breakdown desktop menampilkan nama mata kuliah panjang dengan wrap rapi, meta status di bawah nama, angka rata kanan sejajar dengan header, progress bar + persentase terbaca jelas, dan tidak ada scrollbar horizontal.
- Breakdown mobile tampil sebagai kartu dengan hierarki nama → jumlah tugas → progres → badge status yang jelas.
- Daftar Tugas mobile tampil sebagai card list konsisten dengan style task card Dashboard.
- Summary cards konsisten, tidak ada kartu meluber/terpotong; lima kartu tetap terbaca di 320px.
- Empty state menampilkan label bulan yang benar.
- Halaman all-done menampilkan 100% completion rate dan tidak menampilkan badge Terlambat.

Screenshot QA disimpan sementara di `D:\HermesTemp\opencode\recap-*.png` dan `dashboard-mobile-390x844.png` (di luar repository).

### 8.3 Console & network

- Runtime exception: **0**
- Console warning: **0**
- Network failure: **0**
- HTTP error (≥400): **0**
- Console error: **8 kemunculan** selama sesi QA multi-halaman, seluruhnya pesan yang sama dan bersumber dari komponen lain yang sudah ada sebelumnya:
  `[Inertia] useForm() data contains field(s) that conflict with form properties: "progress"` (berasal dari field `progress` pada `TaskFormModal.vue` dan `ProgressLogModal.vue`).
  Tidak diperbaiki karena di luar cakupan halaman Monthly Recap dan constraint untuk tidak mengubah komponen yang tidak berkaitan.

## 9. Known limitations

- Console error Inertia pra-existing terkait `useForm()` field `progress` pada modal tugas/progress log tetap ada dan tidak diubah pada fase ini.
- `RecapController` dan `AcademicStatsService::monthlyRecap` masih mengambil data tasks melalui dua query terpisah; dibiarkan karena tidak memengaruhi akurasi data dan menghindari perubahan backend tanpa kebutuhan terbukti.
- Visual QA hanya dilakukan di Chrome (headless). Safari dan Firefox belum diverifikasi langsung.
- Data QA menggunakan SQLite sementara di luar repository; database pengguna (MariaDB) tidak diubah.
- Perubahan Phase 7.2.1 yang belum di-commit tetap dipertahankan.
