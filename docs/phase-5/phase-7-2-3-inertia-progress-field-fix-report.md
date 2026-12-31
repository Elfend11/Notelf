# PHASE 7.2.3 — Inertia useForm "progress" Field Conflict Fix

Tanggal: 31 Desember 2026  
Proyek: `C:\laragon\www\notelf-v2`

## 1. Ringkasan

Console error `[Inertia] useForm() data contains field(s) that conflict with form properties: "progress"` diperbaiki pada dua komponen:

- `resources/js/Components/TaskFormModal.vue`
- `resources/js/Components/ProgressLogModal.vue`

State input progres di dalam form diganti namanya menjadi `progress_value`, lalu dipetakan kembali ke field backend `progress` melalui `transform()` saat submit. Kontrak data frontend-backend tidak berubah: backend tetap menerima `progress` (integer 0–100) sesuai `TaskRequest` dan `TaskProgressLogRequest`.

Saat memverifikasi alur validasi, ditemukan masalah tambahan: aplikasi belum memiliki middleware Inertia yang membagikan prop `errors`, sehingga kegagalan validasi tidak pernah menampilkan pesan error dan modal tertutup. Middleware standar `HandleInertiaRequests` ditambahkan untuk membagikan `errors` (dan `flash`), sehingga alur submit gagal → error tampil → nilai progres tetap → retry berhasil dapat diverifikasi nyata.

Tidak ada perubahan pada database, migration, route, atau business logic. Perubahan Phase 7.2.1 dan 7.2.2 yang belum di-commit tetap dipertahankan.

## 2. Audit

### File yang diperiksa

- `resources/js/Components/TaskFormModal.vue`
- `resources/js/Components/ProgressLogModal.vue`
- `resources/js/Pages/Tasks/Index.vue` (pemakaian kedua modal)
- Seluruh pemakaian `useForm()` lain: `CourseFormModal.vue`, `ScheduleFormModal.vue`, `NoteFormModal.vue`, `Profile/Edit.vue`, `Login.vue`, `Register.vue`, `ForgotPassword.vue`, `ResetPassword.vue` — tidak ada yang memakai field data `progress`.
- `resources/js/Components/ProgressBar.vue`, `ProgressLogList.vue`, `StatusBadge.vue`.
- `node_modules/@inertiajs/vue3/dist/index.js` (versi `3.12.0`) — implementasi `useForm`, `validateFormDataKeys`, dan `useFormState`.
- Backend: `app/Http/Requests/TaskRequest.php`, `app/Http/Requests/TaskProgressLogRequest.php`, `app/Http/Controllers/TaskController.php`, `app/Http/Controllers/TaskProgressLogController.php`, `app/Services/TaskProgressService.php`.
- `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/` (tidak ada `HandleInertiaRequests`).

### Temuan

1. **Konflik nama field `progress` dengan properti internal Inertia**
   - Pada `@inertiajs/vue3` 3.12.0, `useFormState()` membentuk objek reaktif:
     ```js
     reactive({
       ...defaults,
       isDirty: false,
       errors: {},
       hasErrors: false,
       processing: false,
       progress: null,       // properti internal upload progress
       wasSuccessful: false,
       recentlySuccessful: false,
       ...methods
     })
     ```
   - `validateFormDataKeys()` membandingkan key data dengan `Object.keys(useForm({}))`; key `"progress"` terdeteksi sebagai konflik dan memicu `console.error(...)`.
   - Properti `progress` milik form adalah **satu objek reaktif yang sama** dengan data field. Saat upload file (mis. lampiran pada `TaskFormModal`), handler internal Inertia menjalankan `form.progress = event ?? null` (progress upload), sehingga menimpa nilai progres yang dipilih pengguna. Sebaliknya, perubahan input pengguna juga mengubah indikator upload progress internal Inertia.
   - `form.data()` membaca `this[key]` untuk setiap key defaults, jadi konflik ini bukan sekadar peringatan kosmetik: state pengguna dan state internal saling bertabrakan pada property yang sama.

2. **Nama internal yang sama memicu error berulang di console**
   - Setiap kali `TaskFormModal` dan `ProgressLogModal` di-mount, `useForm()` dipanggil dengan data berisi `progress`, sehingga error tercetak sekali per komponen (pada QA Phase 7.2.2 tercatat 8 kemunculan sepanjang sesi multi-halaman).

3. **Masalah tambahan pada alur validasi (ditemukan saat browser QA)**
   - Aplikasi hanya memiliki `Inertia::share('flash', ...)` di `AppServiceProvider` dan belum memiliki middleware `Inertia\Middleware`.
   - Akibatnya response validasi Laravel (redirect back dengan session `errors`) tiba di frontend tanpa prop `errors`. Inertia menganggapnya sebagai kunjungan sukses biasa: `onSuccess` terpanggil, modal tertutup, pesan error tidak tampil, dan nilai form hilang — padahal data di database tidak tersimpan.
   - Verifikasi sebelum perbaikan (Chrome headless): submit edit dengan judul 160 karakter (melebihi `max:150`) menutup modal, `errors` kosong, dan task di database tidak berubah.
   - Karena task ini secara eksplisit meminta pemeriksaan alur "validation errors" dan "submit gagal karena validasi", sharing `errors` standar Inertia ditambahkan agar kontrak error frontend-backend bekerja.

## 3. Root cause

- `progress` adalah reserved/internal form property pada `useForm()` Inertia (`progress: null`, dipakai untuk upload progress). Menaruh field data bernama `progress` membuat dua state bertabrakan di reactive object yang sama dan memicu `validateFormDataKeys()` mencetak console error.
- Form validasi Laravel tidak terhubung ke Inertia karena middleware `HandleInertiaRequests` tidak terpasang, sehingga session validation errors tidak pernah menjadi prop `errors` di halaman Inertia.

## 4. Solusi

### 4.1 Rename state internal + `transform()`

`TaskFormModal.vue`:

- Field data `progress` diganti menjadi `progress_value` pada `useForm({...})`, `fillForm()`, `onStatusChange()`, `onProgressInput()`, dan seluruh binding input/label (`range`, `number`, label `Progres: X%`).
- Helper payload:
  ```js
  function taskPayload(data) {
    const { progress_value, ...rest } = data;
    return { ...rest, progress: progress_value };
  }
  ```
- Submit create memakai `.transform((data) => taskPayload(data))`; submit edit memakai `.transform((data) => ({ ...taskPayload(data), _method: 'put' }))`.
- `_method: 'put'`, `forceFormData`, `preserveScroll`, `onSuccess` tetap seperti sebelumnya.

`ProgressLogModal.vue`:

- Field data `progress` diganti menjadi `progress_value` pada `useForm({...})`, `fillForm()`, `clampProgress()`, dan binding input/label.
- `progressLogPayload(data)` memetakan `progress_value` → `progress`.
- Submit memakai `.transform((data) => progressLogPayload(data)).post('/tasks/${id}/progress-logs', ...)`.
- Error backend tetap ditampilkan lewat `form.errors.progress` karena key error dari server memang `progress` dan tidak berubah.

Dengan cara ini:

- Payload network ke backend tetap memuat field `progress` bertipe angka, sesuai validasi `TaskRequest` (`nullable|integer|between:0,100`) dan `TaskProgressLogRequest`.
- Properti internal `form.progress` (upload progress) tidak lagi dipakai untuk data pengguna, sehingga upload lampiran tidak menimpa nilai progres.
- Console error Inertia tidak lagi muncul karena tidak ada key data yang berkonflik.

### 4.2 Sharing validation errors Inertia

- Menambahkan `app/Http/Middleware/HandleInertiaRequests.php` yang meng-extend `Inertia\Middleware`:
  - `share()` memakai `parent::share($request)` (membagikan `errors` melalui `resolveValidationErrors`) dan membagikan `flash` (`status`, `error`).
  - `$rootView = 'app'` sesuai template yang ada.
- Registrasi di `bootstrap/app.php`:
  ```php
  $middleware->web(append: [
      \App\Http\Middleware\HandleInertiaRequests::class,
  ]);
  ```
- `app/Providers/AppServiceProvider.php`: sharing `flash` yang sebelumnya ada di provider dipindahkan ke middleware dan import `Inertia` yang tidak lagi dipakai dihapus.

## 5. File yang diubah

| File | Perubahan |
|---|---|
| `resources/js/Components/TaskFormModal.vue` | `progress` → `progress_value`, `taskPayload()` + `transform()` untuk create/edit, binding template diperbarui. |
| `resources/js/Components/ProgressLogModal.vue` | `progress` → `progress_value`, `progressLogPayload()` + `transform()`, binding template diperbarui. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Baru — middleware standar Inertia untuk share `errors` dan `flash`. |
| `bootstrap/app.php` | Append `HandleInertiaRequests` ke middleware `web`. |
| `app/Providers/AppServiceProvider.php` | Sharing `flash` dipindahkan ke middleware; import tidak terpakai dihapus. |
| `docs/phase-5/phase-7-2-3-inertia-progress-field-fix-report.md` | Laporan ini. |

Tidak diubah: model, migration, controller, request validation, service business logic, route, layout/CSS, serta perubahan Phase 7.2.1/7.2.2 yang belum di-commit (`resources/css/app.css`, `resources/css/components.css`, `resources/js/Layouts/AppLayout.vue`, `resources/js/Pages/Recap/Index.vue`, `tests/Feature/Phase5AcademicProductivityTest.php`).

## 6. Testing

### 6.1 Laravel test suite

```sh
php artisan test
```

Hasil: **PASS — 39 tests, 1047 assertions**.

### 6.2 Vite build

```sh
npm run build
```

Hasil: **PASS — 602 modules transformed**.

Asset hasil build:
- `public/build/assets/app-DGkr-jFP.css`
- `public/build/assets/app-CUuuMc-j.js`

## 7. Browser QA

Browser QA dilakukan nyata dengan **Chrome headless + Chrome DevTools Protocol** terhadap `php artisan serve` di `http://127.0.0.1:8124` dengan database SQLite sementara (`D:\HermesTemp\opencode\notelf-progress-qa.sqlite`, di luar repository, database pengguna tidak disentuh), viewport 1440×900.

### 7.1 Skenario dan hasil aktual

| Skenario | Hasil |
|---|---|
| Buka modal create (`+ Tambah Tugas`) | Modal terbuka; label `Progres: 0%`; range `0`; input number `0`. |
| Ubah progres ke 35 di form create | Label `Progres: 35%`; range `35`; number `35`; status tetap `belum`. |
| Submit create (judul `QA Task Progress 723`, status `sedang`, progres 35) | Modal tertutup; kartu tugas muncul dengan progres `35%`, badge `Sedang Dikerjakan`. Payload multipart berisi `name="progress"` value `35`. |
| Tutup lalu buka lagi modal create | Form ter-reset: judul kosong, `Progres: 0%`, number `0`, status `belum`. |
| Buka modal edit pada tugas | Heading `Edit Tugas`; progres awal terbaca `35%` (range & number `35`), status `sedang`. |
| Ubah progres ke 60 lalu submit edit | Modal tertutup; kartu menampilkan `60%`; payload multipart berisi `progress=60` dan `_method=put`. |
| Submit gagal validasi (judul 160 karakter > `max:150`, progres 80) | Modal tetap terbuka; error tampil: `The judul tugas field must not be greater than 150 characters.`; nilai progres tetap `80%` (range `80`, number `80`). |
| Perbaiki judul lalu submit ulang | Berhasil; kartu menampilkan `80%`, badge `Sedang Dikerjakan`. |
| Buka modal log progres (`Log Progres`) | Heading `Catat Progres Harian`; progres awal mengikuti task `80%`; field aktivitas kosong. |
| Ubah progres ke 45, isi aktivitas `Mengerjakan bab 3`, submit | Modal tertutup; kartu menampilkan `45%`, badge `Sedang Dikerjakan`. Payload JSON berisi `"progress":45`. |
| Tutup lalu buka lagi modal log | Progres awal `45%` (mengikuti nilai task terbaru); aktivitas kosong (ter-reset). |
| Submit gagal validasi log (aktivitas 2001 karakter > `max:2000`, progres 55) | Modal tetap terbuka; error tampil: `The aktivitas field must not be greater than 2000 characters.`; progres tetap `55%`. |
| Perbaiki aktivitas menjadi `Revisi bab 3`, submit ulang | Berhasil; kartu menampilkan `55%`; payload JSON `"progress":55`. |
| Submit log dengan progres 100 (`Finalisasi bab 3`) | Task menjadi `100%`, badge `Selesai`; payload JSON `"progress":100`. |
| Buka ulang modal edit setelah selesai | Progres awal `100%`, status `selesai`. |
| Buka riwayat log pada kartu tugas | Timeline menampilkan 3 log berurutan: `45% Mengerjakan bab 3`, `55% Revisi bab 3`, `100% Finalisasi bab 3`. |

Verifikasi database sementara setelah QA:

```json
{
  "title": "QA Task Progress 723",
  "progress": 100,
  "status": "selesai",
  "logs": [
    { "progress": 45, "activity": "Mengerjakan bab 3" },
    { "progress": 55, "activity": "Revisi bab 3" },
    { "progress": 100, "activity": "Finalisasi bab 3" }
  ]
}
```

### 7.2 Payload network aktual

- `POST /tasks` (create): `multipart/form-data` berisi field `progress` = `35` (bukan `progress_value`).
- `POST /tasks/1` (edit, spoofed PUT): `multipart/form-data` berisi `progress` = `60`, lalu pada retry validasi `progress` = `80`, dengan `_method` = `put`.
- `POST /tasks/1/progress-logs` (log): `application/json` berisi `"progress":45`, `"progress":55`, dan `"progress":100` sesuai pilihan pengguna.
- Field internal `progress_value` tidak pernah muncul di payload network.

### 7.3 Console & network

Selama seluruh sesi browser QA:

- Runtime exception: **0**
- Console error: **0** — termasuk **0** pesan `[Inertia] useForm() data contains field(s) that conflict with form properties: "progress"`.
- Console warning: **0**
- Network failure: **0**
- HTTP error (≥400): **0**

Screenshot QA (di luar repo): `D:\HermesTemp\opencode\progress-qa-create-modal.png`, `progress-qa-edit-modal.png`, `progress-qa-validation-error.png`, `progress-qa-log-modal.png`.

## 8. Known limitations

- Pesan validasi backend masih memakai pesan default Laravel berbahasa Inggris (mis. `The judul tugas field must not be greater than 150 characters.`); tidak diubah karena di luar cakupan dan tidak mengubah aturan validasi.
- Penambahan `HandleInertiaRequests` membuat asset version Inertia aktif (hash manifest build) dan berlaku global untuk semua halaman Inertia — ini perilaku standar Inertia, bukan perubahan route/business logic. Semua 39 test tetap PASS.
- Browser QA dilakukan di Chrome headless (1440×900) pada halaman Tugas; Safari dan Firefox belum diverifikasi langsung.
- Nilai progres di UI di-clamp 0–100 oleh handler input, sehingga error validasi backend khusus field `progress` sulit dipicu langsung dari UI; verifikasi error validasi dilakukan melalui field `title` dan `activity` sambil memastikan nilai `progress` tetap terjaga, dan kontrak error backend tetap memakai key `progress`.
- Perubahan Phase 7.2.1 dan 7.2.2 yang belum di-commit tetap dipertahankan dan belum dibuat commit baru.
