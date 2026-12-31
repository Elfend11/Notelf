# PHASE 7.3 — Dashboard Audit & Polish

Tanggal: 31 Desember 2026  
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Phase 7.3 melakukan audit dan polish pada halaman Dashboard (`/`) NOTELF V2 tanpa redesign total dan tanpa mengubah backend, database, maupun route. Fokus pekerjaan:

- memperbaiki kontras progress di kartu gelap **Fokus Hari Ini**;
- menghilangkan duplikasi daftar tugas antara kartu fokus dan section **Deadline & Tugas Aktif**;
- menjadikan judul tugas sebagai tautan yang mengarah ke tugas terkait;
- memperjelas meta tugas (tenggat, status terlambat, prioritas);
- merapikan grid tile ringkasan dan layout responsif pada 7 viewport target;
- mempertahankan perubahan Phase 7.2.1, 7.2.2, dan 7.2.3 yang belum di-commit.

Perubahan source Phase 7.3 hanya pada:

- `resources/js/Pages/Dashboard.vue`
- `resources/css/components.css`
- `resources/css/app.css`
- laporan baru ini (`docs/phase-5/phase-7-3-dashboard-polish-report.md`)

## 2. Audit Awal

Audit dilakukan pada build sebelum polish dengan Chrome headless + CDP, server lokal `127.0.0.1:8125`, database SQLite sementara `D:\HermesTemp\opencode\notelf-dashboard-qa.sqlite`, user berdata `test@example.com` (6 tugas aktif, 2 selesai bulan ini, 3 jadwal hari ini, 3 catatan) dan user kosong `kosong@example.com`. Hasil mentah: `D:\HermesTemp\opencode\baseline-results.json`.

### 2.1 Temuan visual & kontras

| Area | Temuan baseline |
| --- | --- |
| Progress di kartu Fokus Hari Ini | Label `Progres` berwarna `rgb(38, 55, 70)` dan nilai `40%` berwarna `rgb(21, 27, 34)` di atas gradient gelap `#151B22 → #263746` (kontras sangat rendah, di ujung gelap mendekati 1:1). |
| Track progress di kartu gelap | Track memakai `#DCEAF2` solid sehingga terlihat seperti bar terisi terang walaupun nilai baru 40%. |
| Judul tugas fokus | Berupa `<div>` (`DIV`), tidak dapat diklik. |
| Duplikasi informasi | Kartu fokus menampilkan 5 `.focus-task` yang sama persis dengan 5 `.task-card` di section **Deadline & Tugas Aktif**. |
| Spacing aksi fokus | `.focus-actions` memiliki `margin-top: 24px` sementara parent `.focus-card` sudah memberi `gap: 24px` (spacing ganda). |
| Meta tugas | Tanggal deadline tidak berlabel, tidak ada penanda tugas terlambat di task card. |
| Judul tugas di task card | Tautan hanya mengarah ke `/tasks` tanpa membawa konteks tugas. |

### 2.2 Temuan responsive baseline

| Viewport | Grid dashboard | Tile ringkasan | Temuan |
| --- | --- | --- | --- |
| 1440×900 | `628.25px 448.75px` | 3 kolom, `125/125/125/125/262` | Baik |
| 1366×768 | `585.078px 417.922px` | 3 kolom, `115/115/115/115/241` | Baik |
| 1280×650 | `534.906px 382.078px` | 3 kolom, `103/103/103/103/217` | Baik |
| 1024×768 | `385.578px 275.406px` | 3 kolom, `67/67/67/67/146` | Kolom kanan terjepit; tile hanya 67px sehingga label rapat/terpotong secara visual |
| 768×1024 | `705px` | 3 kolom, `210/210/210/210/433` | Baik |
| 390×844 | `358px` | 1 kolom, `308` | Tile dan focus-stats bertumpuk 1 kolom (kurang ringkas) |
| 320×568 | `288px` | 1 kolom, `238` | Tidak overflow, tetapi layout memanjang |

Baseline tidak memiliki overflow horizontal dan tidak ada error console/network. Semua 7 viewport memiliki 5 `.focus-task` (duplikat).

## 3. Root Cause

1. **Kontras progress gelap**: `.progress-label` dan `.progress-value` didefinisikan global untuk kartu terang (`var(--ink-charcoal)` / `var(--ink-deep)`) tanpa override di dalam `.focus-card` yang memakai `.surface-dark`.
2. **Duplikasi tugas**: template lama melakukan `v-for="task in activeTaskList"` di kartu fokus sekaligus di section **Deadline & Tugas Aktif**.
3. **Judul tidak bisa diklik**: judul fokus memakai `<div>` dan judul task card memakai `Link href="/tasks"` statis.
4. **Deadline tidak kontekstual**: data `deadline` ditampilkan sebagai teks tanggal polos tanpa label dan tanpa perhitungan terlambat di sisi tampilan.
5. **Spacing ganda**: `.focus-card` sudah memakai flex gap, tetapi `.focus-actions` masih menambah `margin-top`.
6. **Tile terjepit di 1024–1199px**: `.dashboard-grid` tetap 2 kolom (`7fr 5fr`) padahal sidebar masih tampil, sehingga kolom kanan hanya ~275px dan tile 3 kolom menjadi ~67px.
7. **Mobile kurang ringkas**: media query ≤767px memaksa `.focus-stats` dan `.summary-tiles` menjadi 1 kolom; di 390px tile menjadi sangat lebar dan halaman memanjang. Di sisi lain, label/angka panjang belum memiliki `min-width: 0` / `overflow-wrap` yang konsisten.

## 4. File Diperiksa dan Diubah

### 4.1 File diperiksa

- `resources/js/Pages/Dashboard.vue`
- `resources/js/Layouts/AppLayout.vue`
- `resources/css/app.css`
- `resources/css/components.css`
- `resources/css/tokens.css`
- `resources/js/Components/ProgressBar.vue`
- `resources/js/Components/StatusBadge.vue`
- `resources/js/Components/EmptyState.vue`
- `resources/js/Components/ProgressLogModal.vue`
- `resources/js/Components/TaskFormModal.vue`
- `resources/js/Components/ScheduleFormModal.vue`
- `resources/js/Components/NoteFormModal.vue`
- `resources/js/Pages/Tasks/Index.vue`, `Schedules/Index.vue`, `Notes/Index.vue`, `Recap/Index.vue`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/TaskController.php`
- `app/Services/AcademicStatsService.php`
- `app/Services/TaskProgressService.php`
- `routes/web.php`

### 4.2 File diubah pada Phase 7.3

- `resources/js/Pages/Dashboard.vue`
- `resources/css/components.css`
- `resources/css/app.css`
- `docs/phase-5/phase-7-3-dashboard-polish-report.md` (baru)

Tidak ada perubahan pada controller, service, model, migration, route, atau komponen lain untuk Phase 7.3. Perubahan Phase 7.2.1–7.2.3 tetap utuh.

## 5. Detail Penyempurnaan

### 5.1 Kartu Fokus Hari Ini

- Menampilkan **satu tugas prioritas teratas** (`focusTask = activeTaskList[0]`) untuk menghilangkan duplikasi dengan section **Deadline & Tugas Aktif**. Daftar lengkap tetap tersedia di section bawah.
- Judul tugas fokus kini `<Link>` dengan `taskHref(task)` → `/tasks?q=<encodeURIComponent(title)>`; hover/focus menampilkan underline.
- Meta fokus: `mata kuliah · Tenggat: YYYY-MM-DD · StatusBadge`, dengan tanggal `font-mono` `white-space: nowrap` dan warna merah (`#FCA5A5`) bila terlambat.
- Progress di kartu gelap:
  - `.focus-card .progress-label` → `#DCEAF2` (kontras ≈ 9.95:1 di `#263746`, ≈ 14.1:1 di `#151B22`);
  - `.focus-card .progress-value` → `#FFFFFF`;
  - `.focus-card .progress-track` → `rgba(255, 255, 255, 0.18)` agar track kosong tidak tampak terisi;
  - `.focus-card .is-overdue` → `#FCA5A5`.
- Empty state fokus memakai `.focus-empty` bergaya dark translucent (bukan `EmptyState` terang di atas kartu gelap), dengan teks “Belum ada tugas aktif” / “Tambahkan tugas untuk melanjutkan fokus hari ini.”
- Tombol aksi dinamis: `Lanjutkan Tugas` saat ada tugas fokus, `Tambah Tugas` saat kosong; `Lihat Rekap Bulanan` tetap ada.
- `margin-top: var(--space-6)` pada `.focus-actions` dihapus karena sudah diatur `gap` kartu.

### 5.2 Task card & informasi tugas

- Judul task card memakai `Link` ke `/tasks?q=<judul>` (bukan `/tasks` statis).
- Badge status konsisten memakai `StatusBadge`; ditambah badge `Terlambat` (`.badge-danger`) untuk tugas belum selesai dengan deadline sebelum hari ini (`isOverdue`).
- Meta task card: `mata kuliah · Tenggat: YYYY-MM-DD · Prioritas: ...`; tanggal terlambat berwarna `var(--status-danger)` dan tebal.
- `.task-card-header` dapat `flex-wrap`; `.task-card-badges` menjaga badge tidak menyusut dan tidak terpotong; judul memakai `overflow-wrap: anywhere` / `word-break: break-word` dan `flex: 1 1 12rem`.

### 5.3 Summary tiles

- Definisi metrik backend tidak diubah (Total tugas, Tugas selesai, Tugas terlambat, Completion rate, Rata-rata progres).
- `.summary-tile` mendapat `min-width: 0`; label dan nilai mendapat `overflow-wrap: anywhere` serta `line-height` yang lebih terkontrol.
- Grid responsif:
  - desktop ≥768px: 3 kolom, tile terakhir `grid-column: span 2`;
  - ≤767px: 2 kolom, tile terakhir `span 2`;
  - ≤359px: 1 kolom, tile terakhir `grid-column: auto`.
- Pada 1024–1199px, dashboard menjadi 1 kolom (lihat 5.5) sehingga tile tidak lagi 67px, melainkan 204px (4 tile) + 419px (tile terakhir).

### 5.4 Section jadwal, catatan, dan heading

- `.card-header` mendapat `flex-wrap`, `gap: var(--space-2) var(--space-3)`, `h2` dengan `min-width: 0` + `overflow-wrap: anywhere`, dan tombol `flex-shrink: 0` / `white-space: nowrap` agar tombol tidak terpotong saat judul panjang.
- `.schedule-item-main` / `.note-item-main` mendapat `flex: 1 1 auto`; judul dan meta jadwal/catatan mendapat `overflow-wrap`; badge waktu/status `flex-shrink: 0` dan `white-space: nowrap`.
- Link jadwal/catatan menampilkan underline saat hover/focus.
- Tanggal `.font-mono` di meta tidak dipatahkan (`white-space: nowrap`).
- Tidak ada perubahan pada empty state section: hanya muncul saat data kosong dan tombol aksinya tetap berfungsi.

### 5.5 Layout & breakpoint

- `resources/css/app.css`: ditambahkan
  ```css
  @media (max-width: 1199px) {
    .dashboard-grid {
      grid-template-columns: 1fr;
    }
  }
  ```
  agar pada 1024–1199px (sidebar masih tampil) dashboard ditumpuk satu kolom dan kolom kanan tidak terjepit.
- `resources/css/components.css` media query ≤767px:
  - padding `.dashboard-card` dan `.focus-card` → `var(--space-4)`;
  - `.focus-stats` tetap 3 kolom (`gap: var(--space-2)`, padding tile `var(--space-2)`, label `0.7rem`);
  - `.summary-tiles` 2 kolom;
  - `.focus-task` tetap `flex-direction: column`, `.task-card` gap `var(--space-2)`.
- Media query ≤359px: `.focus-stats` dan `.summary-tiles` 1 kolom, tile terakhir `grid-column: auto`.

## 6. Responsive QA

QA final dijalankan ulang setelah build terakhir (`app-B6fzL8FE.css`, `app-DQ-6OG7g.js`) pada Chrome headless via CDP. Hasil: `D:\HermesTemp\opencode\final-results.json`, screenshot full-page `D:\HermesTemp\opencode\after-full-<WxH>.png`.

| Viewport | Overflow horizontal | Clipped card | Grid dashboard | Kolom tile | Lebar tile (px) | Tinggi tile (px) | `.focus-task` | `.task-card` | Tinggi fokus (px) |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1440×900 | Tidak | 0 | `628.25px 448.75px` | 3 | 125/125/125/125/262 | 71 | 1 | 5 | 426 |
| 1366×768 | Tidak | 0 | `585.078px 417.922px` | 3 | 115/115/115/115/241 | 86 | 1 | 5 | 426 |
| 1280×650 | Tidak | 0 | `534.906px 382.078px` | 3 | 103/103/103/103/217 | 86 | 1 | 5 | 426 |
| 1024×768 | Tidak | 0 | `685px` (1 kolom) | 2 | 204/204/204/204/419 | 71 | 1 | 5 | 426 |
| 768×1024 | Tidak | 0 | `705px` | 3 | 210/210/210/210/433 | 71 | 1 | 5 | 426 |
| 390×844 | Tidak | 0 | `358px` | 2 | 156/156/156/156/324 | 71 | 1 | 5 | 487 |
| 320×568 | Tidak | 0 | `288px` | 1 | 254/254/254/254/254 | 71 | 1 | 5 | 662 |

Catatan QA visual:

- Semua viewport: `documentScrollWidth <= innerWidth`, `clippedCards=0`, `focusTaskCount=1`, `taskCardCount=5`.
- Pada 1024px sidebar tetap tampil (kiri 0, terlihat) dan dashboard satu kolom; tile membesar dari 67px menjadi 204px.
- Screenshot full-page tersedia untuk ketujuh viewport. Pemeriksaan visual langsung dilakukan pada 1440, 1280, 1024, 768, 390, dan 320: tidak ada teks terpotong/bertumpuk; 1024 rapi satu kolom; 320 tetap muat tanpa overflow.
- Pengecekan lebar teks mobile 320px: seluruh judul fokus/task card memiliki `scrollWidth == clientWidth` (222px/220px) dan wrap 2 baris untuk judul normal; judul jadwal/catatan juga tidak terpotong.
- Console/network: 0 exception, 0 console error, 0 console warning, 0 network failure, 0 HTTP error.

## 7. Functional QA

Dijalankan nyata via Chrome headless + CDP terhadap server QA (`D:\HermesTemp\opencode\dashboard-functional.mjs`, hasil `dashboard-functional-results.json`).

### 7.1 Data aktual berdata (`test@example.com`)

- Dashboard awal: judul “Selamat pagi, Raka Pratama”, eyebrow “Kamis, 31 Desember 2026”; fokus “Laporan Praktikum Basis Data Lanjut” (tag `A`, href `/tasks?q=Laporan%20Praktikum%20Basis%20Data%20Lanjut`, progres 40%, fill 40%); 1 `.focus-task`; 5 `.task-card`; stats fokus 6 tugas aktif / 3 sedang dikerjakan / 2/3 selesai bulan ini.
- Task card pertama menampilkan badge `Terlambat` + `Sedang Dikerjakan`, meta `Basis Data Lanjut · Tenggat: 2026-12-29 · Prioritas: Tinggi`.
- Summary tiles: Total tugas 3, Tugas selesai 2, Tugas terlambat 1, Completion rate 67%, Rata-rata progres 80%; catatan “Total keseluruhan 8 tugas (25% selesai).”
- Jadwal hari ini 3 item, catatan terbaru 3 item, 0 empty state section.

### 7.2 Navigasi & tautan

- Klik judul fokus → `/tasks?q=Laporan%20Praktikum%20Basis%20Data%20Lanjut`, kolom pencarian terisi, daftar tugas menampilkan 1 tugas yang cocok.
- Klik judul task card “Membangun REST API dengan Laravel” → `/tasks?q=Membangun%20REST%20API%20dengan%20Laravel`, pencarian terisi, 1 tugas cocok.
- “Lihat Rekap Bulanan” → `/recap` (judul “Rekap Bulanan”).
- Klik item jadwal → `/courses/1` sesuai href; “Mingguan →” → `/schedules`.
- Klik item catatan → `/courses/1` sesuai href; “Semua Catatan →” → `/notes`.
- “Lihat Semua →” pada tugas → `/tasks`.
- Sidebar “Mata Kuliah” → `/courses`.
- Mobile 390×844: drawer terbuka (`is-open`, left 0, lebar 260, tanpa overflow); klik “Jadwal” → `/schedules` dan drawer tertutup.

### 7.3 Modal & pembaruan data (regresi Phase 7.2.3)

- “Lanjutkan Tugas” membuka modal “Catat Progres Harian” untuk tugas fokus; label “Progres Setelah Aktivitas: 40%”, activity kosong.
- Log aktivitas dengan progres 0 → modal tertutup, dashboard menampilkan fokus 0%, fill 0px dari track 546px, `aria-valuenow="0"`, task card 0%.
- Log aktivitas “QA menyelesaikan laporan” dengan progres 100 → tugas selesai dan keluar dari daftar aktif; fokus berganti ke “Tugas Besar Algoritma & Struktur Data” (75%); stats 5 tugas aktif / 2 sedang dikerjakan / 3/3 selesai bulan ini; tiles Total 3, Selesai 3, Terlambat 0, Completion 100%, Avg 100%; catatan “Total keseluruhan 8 tugas (38% selesai).” DB: task `progress=100`, `status=selesai`, `completed_at` terisi; log progress 0 dan 100 tersimpan.
- Payload JSON `POST /tasks/1/progress-logs` berisi `"progress":0` lalu `"progress":100` (properti `progress_value` di-transform sebelum dikirim).
- Create via header “+ Tambah Tugas” dengan judul “Tugas QA Dashboard 7.3”, deadline 2027-01-08, progres 35, status sedang → task card muncul dengan 35%, fill 35%, badge “Sedang Dikerjakan”, meta “Tenggat: 2027-01-08 · Prioritas: Normal”; DB `progress=35`, `status=sedang`; stats fokus 6 tugas aktif / 3 sedang dikerjakan / 3/3 selesai.
- Validasi gagal TaskFormModal (judul 160 karakter, progres 80) → modal tetap terbuka, error “The judul tugas field must not be greater than 150 characters.”, label “Progres: 80%”, nilai number 80.
- Modal “+ Buat Catatan” dan “+ Tambah Jadwal” terbuka dan dapat ditutup.

### 7.4 User kosong (`kosong@example.com`)

- Fokus menampilkan `.focus-empty` “Belum ada tugas aktif” / “Tambahkan tugas untuk melanjutkan fokus hari ini.”; tombol pertama “Tambah Tugas” membuka modal “Tambah Tugas”; tombol “Lihat Rekap Bulanan” tetap ada.
- Stats fokus 0/0/0-0; seluruh summary tile 0 / 0%; catatan “Total keseluruhan 0 tugas (0% selesai).”
- Empty state section muncul hanya saat kosong: “Belum ada tugas tertunda” + “+ Tambah Tugas”, “Belum ada jadwal hari ini” + “+ Tambah Jadwal”, “Belum ada catatan terbaru” + “+ Buat Catatan”; 0 task/schedule/note item.

### 7.5 Error & network sepanjang sesi functional QA

- 0 exception, 0 console error, 0 console warning, 0 network failure, 0 HTTP error.

## 8. Edge-case QA

Dijalankan pada database SQLite QA sementara (`dashboard-edge.mjs`, hasil `dashboard-edge-results.json`, screenshot `qa-edge-320.png`), dengan state khusus QA.

- **Progress 100%** (state QA-only: tugas fokus `progress=100`, `status=sedang`): fokus dan task card menampilkan `100%`; fill 100%; class `progress-fill is-success`; gradient hijau `rgb(30,142,104) → rgb(53,180,135)`; `aria-valuenow="100"`.
- **Progress 0%**: diverifikasi pada functional QA via log progres 0 (lihat 7.3) — teks 0%, fill 0px, `aria-valuenow="0"`.
- **Judul sangat panjang tanpa spasi** (120+ karakter) pada 320×568: tidak ada overflow horizontal (`scrollWidth=320`), judul wrap 6 baris, `scrollWidth == clientWidth` (220px).

## 9. Hasil Testing

| Pemeriksaan | Hasil |
| --- | --- |
| `php artisan test` (setelah seluruh edit final) | PASS — 39 tests, 1047 assertions |
| `npm run build` (setelah seluruh edit final) | PASS — 602 modules; `public/build/assets/app-B6fzL8FE.css` (65.56 kB, gzip 14.39 kB) + `app-DQ-6OG7g.js` (305.37 kB, gzip 88.75 kB) |
| Browser QA 7 viewport | PASS — tanpa overflow, tanpa clipped card, tanpa error console/network |
| Functional QA & empty state | PASS — semua tautan, modal, create, log progres, validasi, dan empty state sesuai hasil aktual di atas |
| Edge-case 0% / 100% / judul panjang | PASS |

## 10. Kompatibilitas & Regresi

- Perubahan Phase 7.2.1 (sidebar spacing), 7.2.2 (monthly recap UI/UX), dan 7.2.3 (Inertia `progress` field fix via `progress_value` + `transform()`, middleware `HandleInertiaRequests`) tidak dihapus/di-revert.
- Functional QA memverifikasi kembali alur Phase 7.2.3: log progres 0/100 dan create tugas dengan progres 35 mengirim payload yang benar dan memperbarui UI; error validasi tetap tampil di modal.
- Route `/tasks?q=...` sudah didukung `TaskController@index` (`$request->query('q')`) tanpa perubahan backend.

## 11. Known Limitations

1. **Lingkungan QA**: pengujian browser dilakukan pada Chrome headless + CDP di Windows, bukan Firefox/Safari atau perangkat fisik. Hasil layout dan interaksi di browser lain belum diverifikasi langsung.
2. **Progress 100% di daftar aktif**: `DashboardController` mengecualikan tugas berstatus `selesai` dari daftar tugas aktif, sehingga state 100% pada kartu fokus/task card tidak muncul pada alur normal setelah log 100% (tugas langsung keluar dari daftar aktif). Tampilan 100% diverifikasi melalui state QA-only (`progress=100`, `status=sedang`) dan transisi penyelesaian diverifikasi melalui functional QA.
3. **Zona waktu `isOverdue`**: perhitungan terlambat di frontend memakai tanggal lokal browser, sedangkan backend memakai `Asia/Makassar`. Pada perbedaan zona waktu ekstrem di sekitar tengah malam, badge tanggal bisa berbeda satu hari dari hitungan `overdueCount` backend. Tidak diubah karena di luar cakupan polish tampilan.
4. **Pencarian judul**: tautan judul memakai query judul. Bila pengguna memiliki beberapa tugas dengan judul identik, halaman `/tasks?q=` dapat menampilkan lebih dari satu hasil; ini perilaku filter pencarian yang sudah ada.
5. **Tradeoff 1024–1199px**: dashboard ditumpuk satu kolom sehingga halaman lebih panjang (1024×768: tinggi halaman 2537px) demi keterbacaan tile dan kartu; ini disengaja dan bukan overflow.
6. **Database QA**: QA memakai SQLite sementara di `D:\HermesTemp\opencode\notelf-dashboard-qa.sqlite`; database pengguna (MariaDB) tidak disentuh. Server QA (port 8125) dan Chrome CDP (port 9225) sudah dihentikan setelah pengujian.

## 12. Status Git

Belum ada commit baru; perubahan Phase 7.2.x tetap belum di-commit dan dipertahankan. File Phase 7.3 dan laporan ini muncul sebagai perubahan tambahan di working tree tanpa menghapus perubahan sebelumnya.
