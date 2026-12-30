# PHASE 7.1 — Calendar Responsive Width Fix

Tanggal: 30 Desember 2026
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Pada halaman `/calendar`, grid kalender memiliki lebar minimum bawaan (`min-width: 760px`). Akibatnya, pada container yang lebih sempit (tablet/mobile), grid melebihi lebar container dan bagian bawah menampilkan horizontal scrollbar, sehingga pengguna harus menggeser kalender ke kanan/kiri untuk melihat seluruh kolom.

Perbaikan: grid kalender kini mengikuti lebar container (7 kolom proporsional dengan `minmax(0, 1fr)`), tanpa `min-width`, sehingga tidak ada horizontal scrolling.

## 2. Penyebab horizontal overflow

- `resources/css/components.css`: `.calendar-grid` memiliki `min-width: 760px;`. Karena grid memakai `grid-template-columns: repeat(7, minmax(0, 1fr))`, lebar minimum 760px membuat grid melebihi container pada viewport < 760px, sehingga `.calendar-scroll` (yang memakai `overflow-x: auto`) menampilkan scrollbar horizontal.

## 3. File yang diperbaiki

- `resources/css/components.css` (semua perubahan CSS; template `resources/js/Pages/Calendar/Index.vue` tidak diubah — struktur grid, 7 kolom, klik tanggal, pemilihan aktivitas, navigasi bulan, dan detail aktivitas tetap sama).

## 4. CSS yang diubah

Dalam `resources/css/components.css`:

1. `.calendar-grid`
   - Dihapus `min-width: 760px;`.
   - Grid tetap `grid-template-columns: repeat(7, minmax(0, 1fr))`, sehingga 7 kolom hari dengan lebar proporsional dan sel-sel memiliki lebar yang konsisten.

2. `.calendar-cell`
   - Ditambahkan `min-width: 0;` (agar sel bisa mengecil di bawah min-content) dan `overflow: hidden;` (mencegah konten sel melebihi lebar kolom).

3. `.calendar-weekday`
   - Ditambahkan `overflow: hidden; white-space: nowrap; text-overflow: ellipsis;` agar label hari tidak memperlebar kolom.

4. `.calendar-more`
   - Ditambahkan `overflow: hidden; white-space: nowrap; text-overflow: ellipsis;` agar teks "+N agenda lain" tidak memperlebar sel.

5. `.calendar-event` (sudah ada sebelumnya, dipertahankan)
   - `width: 100%`, `overflow: hidden`, `text-overflow: ellipsis`, `white-space: nowrap` — teks aktivitas (Jadwal/Deadline/Selesai) yang panjang dipotong dengan ellipsis dan tidak memperlebar kolom.

`.calendar-scroll { overflow-x: auto; }` tetap ada sebagai wrapper, tetapi karena grid tidak lagi memiliki lebar minimum, tidak ada horizontal scrollbar pada desktop, tablet, maupun mobile.

## 5. Hasil responsive check

Tidak ada headless browser di environment ini, sehingga pemetaan visual tepi per sisi (screenshot) tidak dapat diverifikasi langsung. Hasil berdasarkan aturan CSS dan breakpoint proyek:

| Ukuran | Hasil |
|---|---|
| Desktop 1440×900 | Grid kalender menggunakan seluruh lebar container; 7 kolom proporsional; tidak ada horizontal scrollbar. |
| Tablet 900×1024 | Container lebih sempit, grid tetap 7 kolom dengan lebar proporsional; tidak ada horizontal scrollbar. |
| Mobile 390×844 | Grid tetap 7 kolom dengan lebar proporsional; tidak ada horizontal scrollbar; teks aktivitas tertinggal ellipsis; sel tanggal tetap terklik. |

## 6. Hasil pengujian

- `php artisan test`
  - **38 tests, 940 assertions — PASS**
- `php artisan test --configuration=phpunit.mariadb.xml`
  - **38 tests, 940 assertions — PASS**
- `npm run build`
  - **PASS** (602 modules, berhasil)

## 7. Batasan

- Belum ada headless browser, jadi visual QA di ukuran tepi per sisi (1440×900, 900×1024, 390×844) belum dapat diukur langsung.
- Tidak ada perubahan backend, database, route, atau business logic.
- Fitur kalender (mode Bulan/Minggu/Hari, klik tanggal, klik aktivitas, navigasi bulan, detail aktivitas, tooltip `title` pada aktivitas) dipertahankan.
