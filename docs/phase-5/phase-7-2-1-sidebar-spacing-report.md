# PHASE 7.2.1 — Sidebar Spacing Fix

Tanggal: 31 Desember 2026  
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Perbaikan difokuskan pada layout sidebar di `resources/js/Layouts/AppLayout.vue` dan `resources/css/app.css`. Masalah utama adalah area navigasi yang dapat meluap dan bertumpuk dengan bagian Profil/Logout pada viewport pendek, serta jarak divider yang tidak memiliki batas minimum yang aman.

Tidak ada perubahan pada backend, database, migration, route, autentikasi, logika bisnis, atau fitur navigasi. Tidak ada redesign visual: warna, token, tipografi, ikon, hover state, dan active state tetap sama.

## 2. Audit awal

File dan selector yang diperiksa:

- `resources/js/Layouts/AppLayout.vue`
  - Struktur `header.mobile-topbar`, `div.sidebar-backdrop`, `aside.sidebar`, `div.sidebar-nav-section`, `div.sidebar-bottom`, dan `main.workspace-main`.
  - 8 item navigasi utama: Dashboard, Mata Kuliah, Jadwal, Tugas, Catatan, Kalender, Rekap Bulanan, Insights.
  - Profil dan Logout berada di `.sidebar-bottom`.
- `resources/css/app.css`
  - `.app-shell`, `.sidebar`, `.sidebar-nav-section`, `.sidebar-bottom`, `.mobile-topbar`, `.sidebar-backdrop`, `.workspace-main`, `.dashboard-grid`, dan media query `max-width: 1023px` / `max-width: 767px`.
- `resources/css/components.css`
  - `.nav-link-active`, `.nav-link-idle`, `.nav-link-idle:hover`, dan komponen global lain.
- `resources/css/tokens.css`
  - Token spacing (`--space-*`), warna, radius, typography, `--sidebar-width: 260px`, dan `--header-height: 60px`.
- `resources/js/Pages/**` dan komponen lain: tidak ada selector/coupling sidebar tambahan selain penggunaan `AppLayout`.

Temuan audit pada implementasi sebelum perbaikan:

1. `.sidebar` memakai tinggi `100dvh`, `display: flex`, `justify-content: space-between`, dan `overflow: hidden`.
2. `.sidebar-nav-section` memakai `flex: 1; min-height: 0`, lalu `nav` juga `flex: 1; min-height: 0`.
3. Daftar menu (`ul`) tidak memiliki pengaturan tinggi/scroll sendiri dan justru diberi `overflow: hidden`, sementara `nav` tidak memiliki `overflow-y: auto`.
4. `.sidebar-bottom` hanya memiliki `padding-top: var(--space-4)` dan `border-top`; tidak ada gap terjaga antara area navigasi dan divider.
5. Spacing brand dan navigasi menggunakan utility Tailwind (`px-3 pb-6 border-b`, `mt-6`, `gap-2`) yang tidak menyesuaikan tinggi viewport pendek.

## 3. Root cause

Akar masalahnya adalah kombinasi layout flex yang tidak memiliki mekanisme overflow yang benar:

- Saat tinggi viewport mencukupi, `.sidebar-nav-section` dan `nav` menyusut sesuai ruang tersisa. Namun `ul` tetap setinggi kontennya dan tidak bisa di-scroll.
- Pada viewport pendek (contoh: laptop 1280×650 atau 1024×560), tinggi yang tersedia untuk navigasi lebih kecil daripada tinggi 8 item menu (44px × 8 + gap). Karena `nav` tidak meng-clip/meng-scroll dan `.sidebar-bottom` memiliki `flex-shrink: 0`, item terakhir (Insights) meluap ke area bawah dan bertumpuk dengan divider/Profil.
- `justify-content: space-between` pada `.sidebar` tidak melindungi dari kondisi ini karena `.sidebar-nav-section` yang memiliki `flex: 1` tetap menyusut.
- `overflow: hidden` pada `.sidebar` hanya memotong luapan di batas luar sidebar, bukan mencegah tumpang tindih di dalam sidebar.
- Tidak ada jarak minimum yang eksplisit antara daftar menu dan divider karena jarak hanya bergantung pada padding-top `.sidebar-bottom`.

Selain itu, pencampuran utility Tailwind pada wrapper brand/nav membuat spacing sulit dikontrol secara responsif pada tinggi viewport terbatas.

## 4. File yang diubah

- `resources/js/Layouts/AppLayout.vue`
- `resources/css/app.css`
- `docs/phase-5/phase-7-2-1-sidebar-spacing-report.md` (laporan ini)

`public/build` juga diperbarui sebagai hasil `npm run build`.

## 5. Detail perbaikan

### 5.1 `resources/js/Layouts/AppLayout.vue`

- Mengganti wrapper brand menjadi kelas semantik `.sidebar-brand` dan `.sidebar-brand-link`.
- Mengganti wrapper navigasi menjadi `.sidebar-nav` dan `.sidebar-nav-list`.
- Menyatukan style link navigasi, Profil, dan Logout ke kelas `.sidebar-nav-link` agar konsisten (lebar penuh, tinggi minimum 44px, padding, radius pill, font-size, perataan teks, dan transisi).
- Mempertahankan urutan menu, href, label, kondisi active (`nav-link-active` / `nav-link-idle`), `aria-label`, dan perilaku tutup drawer di mobile.
- Tidak mengubah `activeNav`, `navItems`, `drawerOpen`, flash banner, atau topbar mobile.

### 5.2 `resources/css/app.css`

- `.sidebar` sekarang memakai `display: flex; flex-direction: column; gap: var(--space-4)` tanpa `justify-content: space-between`.
- `.sidebar-nav-section` memakai `flex: 1 1 auto; min-height: 0; gap: var(--space-5)`, sehingga brand dan area navigasi tetap terpisah dan area navigasi dapat menyusut dengan benar.
- `.sidebar-brand` memiliki `flex-shrink: 0`, padding, dan border-bottom yang sama secara visual dengan sebelumnya.
- `.sidebar-nav` memakai `flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden; overscroll-behavior: contain` dengan scrollbar tipis (`scrollbar-width: thin`). Scrollbar hanya muncul jika konten benar-benar tidak muat.
- `.sidebar-nav-list` memakai `display: flex; flex-direction: column; gap: var(--space-2)`, tanpa margin/padding bawaan list.
- `.sidebar-bottom` memakai `flex-shrink: 0`, `gap: var(--space-2)`, `padding-top: var(--space-4)`, dan `border-top`, sehingga Profil/Logout selalu di bawah dan tidak pernah ikut menyusut.
- Ditambahkan media query `@media (min-width: 1024px) and (max-height: 760px)` untuk mode kompak pada laptop/desktop ber-height terbatas:
  - padding sidebar `--space-4`,
  - gap vertikal `--space-3`,
  - gap brand ke navigasi `--space-3`,
  - gap antar item menu `--space-1`,
  - padding-top area bawah `--space-3`.
- Media query tablet/mobile (`max-width: 1023px` dan `max-width: 767px`) tidak diubah, sehingga perilaku off-canvas, backdrop, dan topbar tetap berfungsi seperti sebelumnya.

Dengan struktur baru:

- Jarak minimum antara area navigasi dan divider selalu `gap` sidebar (16px normal / 12px kompak) ditambah `padding-top` area bawah (16px / 12px), sehingga Insights dan Profil tidak pernah bertumpuk.
- Jarak Profil–Logout konsisten `var(--space-2)` (8px) di semua ukuran.
- Tinggi tiap item konsisten 44px dan gap antar item navigasi konsisten (8px normal, 4px pada height kompak).
- Divider berada tepat di atas bagian Profil dan tetap proporsional.

## 6. Hasil testing

### 6.1 Laravel test suite

```sh
php artisan test
```

Hasil: **PASS — 38 tests, 940 assertions**.

### 6.2 Vite build

```sh
npm run build
```

Hasil: **PASS** — 602 modules transformed, tanpa error/warning build.

Output utama:
- `public/build/assets/app-kOjztPgz.css`
- `public/build/assets/app-BhNvKlFf.js`
- `public/build/manifest.json`

### 6.3 Pemeriksaan error/warning browser

QA browser dijalankan dengan Chrome headless (CDP) terhadap aplikasi Laravel yang dijalankan memakai database SQLite sementara di `D:\HermesTemp\opencode\notelf-qa.sqlite` (database pengguna/MariaDB tidak disentuh).

Hasil:
- `Runtime.exceptionThrown`: **0**
- Console warning: **0**
- Network failure: **0**
- HTTP error (>=400): **0**
- Console error: **4**, seluruhnya pesan Inertia yang sudah ada dan tidak berkaitan dengan sidebar:
  `[Inertia] useForm() data contains field(s) that conflict with form properties: "progress"`.
  Error ini berasal dari halaman/komponen lain dan tidak diubah karena di luar cakupan Phase 7.2.1.

## 7. Responsive verification

Diukur langsung dari DOM di Chrome headless pada aplikasi yang berjalan (login sebagai user seed `test@example.com`).

| Viewport | Mode | Hasil aktual |
|---|---|---|
| 1440×900 | Desktop | Sidebar 260×900 sticky. Tidak ada scrollbar internal. Gap antar item 8px. Jarak area nav ke divider 16px, divider ke Profil 17px (termasuk border), Profil ke Logout 8px. Logout berakhir di y=876 (<900). Tidak ada overlap/overflow horizontal. |
| 1366×768 | Laptop | Sidebar 260×768. Tidak ada scrollbar internal. Gap item 8px. Nav ke divider 16px, Profil–Logout 8px. Insights ke divider 109.2px. Logout tidak terpotong. |
| 1280×650 | Laptop height terbatas | Mode kompak aktif. Tidak ada scrollbar internal. Gap item 4px. Insights ke divider 55.2px, nav ke divider 12px, divider ke Profil 13px, Profil–Logout 8px. Logout tidak terpotong. |
| 1024×560 | Desktop sangat pendek | Mode kompak aktif. Area nav dapat di-scroll (clientHeight 333px, scrollHeight 380px); scrollbar muncul hanya karena diperlukan. Setelah scroll ke bawah, Insights terlihat penuh dan berjarak 12.2px dari divider. Tidak ada overlap, Logout tidak terpotong. |
| 1280×480 | Desktop ekstrem | Area nav scrollable (253px vs 380px). Setelah scroll, Insights terlihat penuh dengan jarak 12.2px ke divider, tanpa overlap, Logout tetap terlihat. |
| 900×1024 | Tablet | Off-canvas tertutup (transform -260px), topbar terlihat. Setelah dibuka: sidebar di x=0, tidak ada scrollbar internal, tidak ada overlap, Logout tidak terpotong, backdrop aktif, dan menutup lagi lewat backdrop. Tidak ada horizontal overflow. |
| 768×1024 | Tablet | Sama seperti 900×1024: off-canvas berfungsi, backdrop menutup drawer, tidak ada overlap/overflow. |
| 390×844 | Mobile | Off-canvas berfungsi. Drawer terbuka di x=0, tidak ada scrollbar internal, Profil–Logout 8px, Logout tidak terpotong, tidak ada horizontal overflow. |
| 320×568 | Mobile kecil | Drawer terbuka; area nav scrollable. Setelah scroll, Insights terlihat penuh dengan jarak 16.2px ke divider, tanpa overlap, Logout tidak terpotong, tidak ada horizontal overflow. |
| 844×390 | Mobile landscape | Drawer terbuka; area nav scrollable. Setelah scroll, Insights terlihat penuh dengan jarak 16.2px ke divider, Logout tidak terpotong, tidak ada horizontal overflow. |

Verifikasi navigasi:

- Klik menu `Insights` mengarah ke `/insights`.
- Active state berpindah ke `Insights`.
- Jumlah link navigasi utama tetap 8.
- Profil dan Logout tetap tersedia di bagian bawah sidebar.

## 8. Visual QA result

Visual QA dilakukan nyata dengan Chrome headless + Chrome DevTools Protocol, bukan hanya inspeksi kode:

- Screenshot diambil untuk 1440×900, 1366×768, 1280×650, 1024×560, 1280×480, 900×1024, 768×1024, 390×844, 320×568, dan 844×390.
- Screenshot desktop 1440×900 dan laptop 1280×650 direview visual: sidebar rapi, navigasi utama di atas, divider dan Profil/Logout di bawah, tidak ada elemen bertumpuk atau terpotong.
- Screenshot mobile 390×844 direview visual: drawer off-canvas terbuka benar, Profil dan Logout berada di bawah, dan halaman di belakang tidak mengalami horizontal overflow.
- Screenshot 1024×560 direview visual: area navigasi memiliki scrollbar tipis yang memang diperlukan, divider dan Profil/Logout tetap terlihat di bawah.
- Screenshot 1280×480 setelah scroll juga memastikan Insights, divider, Profil, dan Logout semuanya terlihat tanpa tumpang tindih.

Screenshot QA disimpan sementara di `D:\HermesTemp\opencode\*.png` (di luar repository).

## 9. Known limitations

- Pada viewport dengan tinggi sangat terbatas (di bawah sekitar 560–600px untuk desktop dan sekitar 568px untuk mobile), area navigasi memerlukan scroll internal. Ini disengaja agar Profil dan Logout selalu berada di bawah dan tidak terpotong. Scrollbar hanya muncul saat diperlukan.
- Pada tablet/mobile, drawer tetap menutupi topbar saat terbuka karena perilaku z-index yang sudah ada sebelumnya; tidak diubah agar tidak mengubah desain di luar cakupan.
- Terdapat 4 console error Inertia pra-existing terkait field `progress` pada `useForm()` di halaman lain. Tidak diperbaiki karena berada di luar cakupan sidebar dan constraint tidak mengubah komponen yang tidak berkaitan.
- Visual QA dilakukan di Chrome (headless). Safari dan Firefox belum diverifikasi langsung.
- Tidak ada perubahan backend, database, migration, route, autentikasi, atau business logic. Database pengguna tidak diubah; QA memakai database SQLite sementara.
