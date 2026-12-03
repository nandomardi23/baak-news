# Rancangan Pengembangan Fitur Validasi Checklist & Master Data Yudisium

**Status:** Revisi Final (Siap Review Implementasi)  
**Tanggal:** 2026-12-03  
**Ruang Lingkup:** Modul Yudisium Mahasiswa ([Landing/Yudisium](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Landing/Yudisium.vue)) & Panel Admin ([Submissions](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Yudisium/Submissions.vue), [Requirements](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Yudisium/Requirements.vue))

---

## 1. Ringkasan Keputusan & Penyesuaian

Dokumen ini telah disesuaikan berdasarkan hasil review:

1. **Periode & Jenis T.A Menggunakan Data Aplikasi yang Sudah Ada:**
   - **Periode Akademik** langsung mengambil dari tabel `tahun_akademik` ([TahunAkademik.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Models/TahunAkademik.php)). Tidak membuat master periode baru.
   - **Jenis Tugas Akhir** (`Skripsi`, `KTI`, `KIAN`) mengacu pada jenis T.A yang berlaku pada jenjang Program Studi (`program_studi.jenjang`: misal D3 → `KTI`, S1/D4 → `Skripsi`, Profesi → `KIAN`), tanpa membuat tabel master jenis T.A terpisah.
   - Fokus **Master Syarat Yudisium** ([Requirements.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Yudisium/Requirements.vue)) adalah menginputkan aturan **validasi apa saja yang harus diinput dan diupload** mahasiswa berdasarkan **Periode Akademik**, **Program Studi**, dan **Jenis T.A**.
2. **Pembimbing & Penguji Boleh Orang yang Sama:**
   - Dosen yang menjadi **Pembimbing** diperbolehkan merangkap sebagai **Penguji**.
   - Validasi anti-duplikasi hanya berlaku **di dalam peran yang sama** (misal satu dosen internal tidak boleh dipilih dua kali pada daftar Pembimbing, atau dua kali pada daftar Penguji).
3. **Master Syarat Yudisium Terikat Periode Akademik:**
   - Admin dapat mengatur syarat yudisium berlaku untuk **Semua Periode** atau **Periode Akademik tertentu** (serta per **Prodi** dan per **Jenis T.A**).
4. **Wajib Mengisi Form Data Yudisium Terlebih Dahulu:**
   - Mahasiswa **harus** mengisi dan menyimpan Form Data Yudisium (Periode Akademik, Jenis T.A, Judul ID & EN, Pembimbing, Penguji) **sebelum** dapat mengunggah / mengajukan berkas pada Checklist Yudisium (dikunci di UI maupun divalidasi di backend).
5. **Data Pembimbing/Penguji Eksternal Cukup Nama & Gelar:**
   - Tidak memerlukan field asal instansi. Cukup input **Nama** (wajib) dan **Gelar** (opsional), karena pembimbing/penguji eksternal sering berasal dari pembimbing lahan praktik (KTI/KIAN).

---

## 2. Kondisi Saat Ini (Existing Implementation)

| Komponen | Lokasi File | Fungsi Saat Ini |
|---|---|---|
| Master Syarat Model | [YudisiumRequirement.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Models/YudisiumRequirement.php) | Menyimpan `program_studi_id`, `nama_syarat`, `deskripsi`, `is_upload_required`, `allowed_file_types`, `max_file_size`, `is_active`. |
| Checklist Model | [MahasiswaYudisiumChecklist.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Models/MahasiswaYudisiumChecklist.php) | Menyimpan status (`pending`, `approved`, `rejected`), `file_path`, `catatan`, `processed_by`, `processed_at`. |
| Controller Mahasiswa | [StudentYudisiumController.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Controllers/StudentYudisiumController.php) | Menampilkan checklist syarat dan menangani upload berkas per syarat. |
| Controller Admin Checklist | [YudisiumChecklistController.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Controllers/Admin/YudisiumChecklistController.php) | Menampilkan daftar mahasiswa yang submit checklist, modal detail review, dan `approve`/`reject` per berkas. |
| Controller Master Syarat | [YudisiumRequirementController.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Controllers/Admin/YudisiumRequirementController.php) | CRUD master syarat yudisium per prodi atau global. |
| Referensi Periode | [TahunAkademik.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Models/TahunAkademik.php) | Tabel `tahun_akademik` (`id_semester`, `nama_semester`, `tahun`, `semester`, `is_active`). |
| Referensi Prodi & Jenjang | [ProgramStudi.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Models/ProgramStudi.php) | Tabel `program_studi` memiliki kolom `jenjang` (`D3`, `D4`, `S1`, `Profesi`). |
| Referensi Dosen | [Dosen.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Models/Dosen.php) | Tabel `dosen` (`nidn`, `nip`, `nama`, `gelar_depan`, `gelar_belakang`, accessor `nama_lengkap`, `scopeActive()`). |

---

## 3. Alur Bisnis & Hak Akses

```mermaid
flowchart TD
    A[Mahasiswa buka Portal Yudisium] --> B{Sudah isi Form Data Yudisium?}
    B -- Belum --> C[Checklist Berkas Terkunci]
    C --> D[Mahasiswa isi Form: Periode, Jenis TA, Judul ID & EN, Pembimbing & Penguji Dinamis]
    D --> E[Simpan Data Yudisium -> Status: pending]
    B -- Sudah --> F[Checklist Berkas Terbuka sesuai Periode, Prodi & Jenis TA]
    E --> F
    F --> G[Mahasiswa Upload / Ajukan Syarat Checklist]

    H[Admin: Master Syarat Yudisium] --> I[Atur Validasi Syarat: Periode, Prodi, Jenis TA, Tipe & Ukuran File]
    I --> F

    J[Admin: Checklist Yudisium] --> K[Filter Periode / Prodi / Status atau Input Data Mahasiswa]
    K --> L[Modal Review Mahasiswa]
    G --> L
    L --> M[Validasi Data Yudisium: Edit / Setuju / Tolak + Catatan]
    L --> N[Validasi Checklist Berkas: Setuju / Tolak + Catatan]
    M --> O{Data Approved AND Semua Syarat Approved?}
    N --> O
    O -- Ya --> P[Status Keseluruhan: Memenuhi Syarat]
    O -- Tidak --> Q[Status: Ada Ditolak / Menunggu Validasi]
    Q --> D
```

### Aturan Peran
1. **Mahasiswa**
   - **Langkah 1 (Wajib):** Mengisi dan menyimpan Data Yudisium (Periode Akademik dari `tahun_akademik`, Jenis T.A `Skripsi`/`KTI`/`KIAN`, Judul Bahasa Indonesia & Bahasa Inggris, daftar dinamis Pembimbing, daftar dinamis Penguji).
   - **Langkah 2:** Setelah Data Yudisium tersimpan, daftar Checklist Syarat Yudisium terbuka sesuai aturan di Master Syarat (`tahun_akademik_id`, `program_studi_id`, dan `jenis_tugas_akhir`).
   - Jika Data Yudisium sudah **`approved`**, form data terkunci agar tidak diubah sepihak (kecuali dibuka/diedit oleh Admin).
   - Jika Data Yudisium **`rejected`**, mahasiswa melihat catatan penolakan dan bisa memperbaiki lalu mengirim ulang (status kembali `pending`).
2. **Admin BAAK**
   - Di **Master Syarat Yudisium**, Admin menentukan syarat validasi apa saja yang harus diinput/diupload mahasiswa (dapat difilter per **Periode Akademik**, **Program Studi**, dan **Jenis T.A**).
   - Di **Checklist Yudisium**, Admin dapat memfilter pengajuan per **Periode Akademik**, **Prodi**, dan **Status**, **menginputkan langsung** data yudisium untuk mahasiswa, **mengedit** jika ada typo, serta melakukan **Approve / Reject (wajib catatan)** terhadap **Data Yudisium** dan **Checklist Berkas**.

---

## 4. Rancangan Struktur Database

```mermaid
erDiagram
    tahun_akademik ||--o{ yudisium_requirements : "syarat periode"
    tahun_akademik ||--o{ mahasiswa_yudisiums : "periode yudisium"
    mahasiswa ||--o{ mahasiswa_yudisiums : "mengajukan"
    users ||--o{ mahasiswa_yudisiums : "memvalidasi"
    mahasiswa_yudisiums ||--|{ mahasiswa_yudisium_dosens : "pembimbing & penguji"
    dosen ||--o{ mahasiswa_yudisium_dosens : "dosen internal"
    mahasiswa_yudisiums ||--o{ mahasiswa_yudisium_checklists : "berkas periode"
    mahasiswa ||--o{ mahasiswa_yudisium_checklists : "mengunggah"
    yudisium_requirements ||--o{ mahasiswa_yudisium_checklists : "syarat"
```

### 4.1. Perluasan Tabel `yudisium_requirements` (Existing)
Menambahkan cakupan Periode Akademik & Jenis T.A pada Master Syarat Yudisium:

| Kolom Tambahan | Tipe Data | Default / Constraint | Keterangan |
|---|---|---|---|
| `tahun_akademik_id` | `foreignId` | Nullable, FK -> `tahun_akademik.id`, `nullOnDelete` | `null` = berlaku semua periode; terisi = khusus periode tersebut |
| `jenis_tugas_akhir` | `enum('Skripsi', 'KTI', 'KIAN')` | Nullable | `null` = berlaku semua jenis T.A; terisi = khusus jenis T.A tersebut |

### 4.2. Tabel Baru `mahasiswa_yudisiums`
Menyimpan header pengajuan yudisium & tugas akhir mahasiswa per periode.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Primary key |
| `mahasiswa_id` | `foreignId` | FK -> `mahasiswa.id`, `cascadeOnDelete` | Mahasiswa peserta yudisium |
| `tahun_akademik_id` | `foreignId` | FK -> `tahun_akademik.id`, `restrictOnDelete` | Periode akademik yudisium (dari `tahun_akademik`) |
| `jenis_tugas_akhir` | `enum('Skripsi', 'KTI', 'KIAN')` | Not Null | Jenis karya akhir |
| `judul_id` | `text` | Not Null | Judul Tugas Akhir (Bahasa Indonesia) |
| `judul_en` | `text` | Not Null | Judul Tugas Akhir (Bahasa Inggris) |
| `status` | `enum('pending', 'approved', 'rejected')` | Default `'pending'` | Status validasi data yudisium |
| `catatan` | `text` | Nullable | Alasan penolakan dari admin |
| `processed_by` | `foreignId` | Nullable, FK -> `users.id`, `nullOnDelete` | Admin yang memvalidasi |
| `processed_at` | `timestamp` | Nullable | Waktu validasi |
| `timestamps` | `created_at`, `updated_at` | Nullable | |

- **Unique Index:** `unique(['mahasiswa_id', 'tahun_akademik_id'], 'mhs_yudisium_periode_unique')`

### 4.3. Tabel Baru `mahasiswa_yudisium_dosens`
Menyimpan daftar dinamis pembimbing dan penguji (bisa 1, 2, 3, atau lebih).

| Kolom | Tipe Data | Constraint / Default | Keterangan |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Primary key |
| `mahasiswa_yudisium_id` | `foreignId` | FK -> `mahasiswa_yudisiums.id`, `cascadeOnDelete` | Referensi header yudisium |
| `peran` | `enum('pembimbing', 'penguji')` | Not Null | Peran (`pembimbing` atau `penguji`) |
| `urutan` | `unsignedTinyInteger` | Not Null | Urutan (`1`, `2`, `3`, dst.) |
| `tipe` | `enum('internal', 'external')` | Not Null | Internal (master `dosen`) atau External (input manual) |
| `dosen_id` | `foreignId` | Nullable, FK -> `dosen.id`, `nullOnDelete` | Terisi jika `tipe = 'internal'` |
| `nama_eksternal` | `string(255)` | Nullable | Wajib jika `tipe = 'external'` (nama pembimbing/penguji luar) |
| `gelar_eksternal` | `string(100)` | Nullable | Opsional jika `tipe = 'external'` (gelar akademik/profesi, misal `S.Kep., Ns.`) |
| `timestamps` | `created_at`, `updated_at` | Nullable | |

- **Index:** `index(['mahasiswa_yudisium_id', 'peran', 'urutan'], 'yudisium_dosen_role_order_idx')`

### 4.4. Penyesuaian Tabel `mahasiswa_yudisium_checklists` (Existing)
Menambahkan relasi ke pengajuan yudisium periode agar checklist berkas terikat dengan periode yudisium mahasiswa:

| Kolom Tambahan | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| `mahasiswa_yudisium_id` | `foreignId` | Nullable, FK -> `mahasiswa_yudisiums.id`, `cascadeOnDelete` | Mengaitkan berkas checklist ke pengajuan periode yudisium terkait |

- **Unique Index:** mengganti unique lama `['mahasiswa_id', 'yudisium_requirement_id']` menjadi `['mahasiswa_yudisium_id', 'yudisium_requirement_id']` (tetap backward-compatible untuk data existing via migrasi).

---

## 5. Rancangan Aturan Validasi

### 5.1. Validasi Master Syarat Yudisium (`YudisiumRequirementController`)
- `tahun_akademik_id`: `nullable | exists:tahun_akademik,id`
- `program_studi_id`: `nullable | exists:program_studi,id`
- `jenis_tugas_akhir`: `nullable | in:Skripsi,KTI,KIAN`
- Validasi file upload yang sudah ada (`is_upload_required`, `allowed_file_types`, `max_file_size`, `DISALLOWED_EXTENSIONS`) tetap dipertahankan.

### 5.2. Validasi Form Data Yudisium (`SaveMahasiswaYudisiumRequest`)
Dipakai seragam untuk pengajuan Mahasiswa dan input/edit oleh Admin:

| Field | Aturan Validasi | Perilaku / Catatan |
|---|---|---|
| `tahun_akademik_id` | `required \| integer \| exists:tahun_akademik,id` | Periode akademik yudisium wajib dipilih. |
| `jenis_tugas_akhir` | `required \| in:Skripsi,KTI,KIAN` | Default otomatis disesuaikan dengan `jenjang` prodi mahasiswa (D3 → `KTI`, S1/D4 → `Skripsi`, Profesi → `KIAN`), tetap bisa dipilih bila perlu. |
| `judul_id` | `required \| string \| min:10 \| max:1000` | Judul Bahasa Indonesia wajib diisi. |
| `judul_en` | `required \| string \| min:10 \| max:1000` | Judul Bahasa Inggris wajib diisi. |
| `pembimbing` | `required \| array \| min:1` | Minimal 1 pembimbing (dapat ditambah dinamis > 1/2). |
| `penguji` | `required \| array \| min:1` | Minimal 1 penguji (dapat ditambah dinamis > 1/2). |
| `*.tipe` | `required \| in:internal,external` | Wajib memilih `internal` atau `external`. |
| `*.dosen_id` | Wajib jika `tipe = 'internal'`, `exists:dosen,id` | Jika `tipe = 'external'`, diset `null`. |
| `*.nama_eksternal` | Wajib jika `tipe = 'external'`, `string \| min:2 \| max:255` | Jika `tipe = 'internal'`, diset `null`. |
| `*.gelar_eksternal` | `nullable \| string \| max:100` | Opsional untuk `external` (mengakomodasi pembimbing lahan praktik KTI/KIAN yang non-dosen / tanpa gelar akademik); jika `internal`, diset `null`. |

**Aturan Tambahan (`after()` Validation Hook):**
1. **Anti-duplikasi dalam peran yang sama:** Tidak boleh memilih `dosen_id` internal yang sama lebih dari satu kali pada array `pembimbing`, maupun lebih dari satu kali pada array `penguji`.
2. **Pembimbing & Penguji boleh sama:** Dosen internal yang dipilih di `pembimbing` **diperbolehkan** dipilih juga di `penguji`.
3. **Kunci jika sudah disetujui:** Pada endpoint Mahasiswa, perubahan ditolak jika status `mahasiswa_yudisiums` sudah `approved`.

### 5.3. Validasi Gate Checklist & Review Admin
1. **Gate Pengisian Form (`StudentYudisiumController@submitYudisium`):**
   - Mahasiswa **wajib** sudah menyimpan Data Yudisium (`mahasiswa_yudisiums`) untuk periode tersebut sebelum bisa upload/ajukan syarat checklist. Jika belum ada, backend menolak dengan pesan validasi agar mahasiswa mengisi form terlebih dahulu.
   - Syarat yang diupload harus cocok dengan filter aktif mahasiswa (`program_studi_id`, `tahun_akademik_id`, `jenis_tugas_akhir`).
2. **Validasi Admin Review (`YudisiumChecklistController`):**
   - `approveData`: menandai `mahasiswa_yudisiums.status = 'approved'`, mencatat `processed_by`, `processed_at`, dan `ActivityLog`.
   - `rejectData`: wajib mengisi `catatan` (`required | string | max:500`), menandai `status = 'rejected'`.
   - `approve` (checklist item): menolak jika `is_upload_required = true` tetapi `file_path` kosong.
   - `reject` (checklist item): wajib mengisi `catatan` (`required | string | max:500`).
3. **Status Keseluruhan (`overallStatus`):**
   - **`Memenuhi Syarat`** → `yudisium.status === 'approved'` **DAN** seluruh requirement yang berlaku berstatus `approved`.
   - **`Ada Syarat Ditolak`** → `yudisium.status === 'rejected'` **ATAU** ada minimal 1 checklist berstatus `rejected`.
   - **`Belum Memenuhi Syarat` / `Menunggu Validasi`** → kondisi selain di atas.

---

## 6. Rancangan Route & Endpoint

### 6.1. Portal Mahasiswa (Middleware `VerifyMahasiswaIdentity`)
| Method | URI | Controller Action | Fungsi |
|---|---|---|---|
| `GET` | `/yudisium/{mahasiswa}` | `StudentYudisiumController@yudisium` | Tampilkan form data yudisium + checklist (checklist terkunci jika data belum diisi). |
| `POST` | `/yudisium/{mahasiswa}/data` | `StudentYudisiumController@saveData` | Simpan/update periode, jenis T.A, judul ID/EN, pembimbing & penguji dinamis. |
| `POST` | `/yudisium/{mahasiswa}/submit` | `StudentYudisiumController@submitYudisium` | Upload/submit syarat checklist (wajib sudah punya `mahasiswa_yudisium_id`). |

### 6.2. Panel Admin
| Method | URI | Controller Action | Fungsi |
|---|---|---|---|
| `GET/POST/PUT/DELETE` | `/admin/yudisium/requirements` | `YudisiumRequirementController` | Tambah filter & input `tahun_akademik_id` dan `jenis_tugas_akhir`. |
| `GET` | `/admin/yudisium/submissions` | `YudisiumChecklistController@index` | Daftar peserta yudisium + filter Periode Akademik, Prodi, Status. |
| `POST` | `/admin/yudisium/submissions` | `YudisiumChecklistController@storeData` | Input data yudisium mahasiswa langsung dari Admin. |
| `GET` | `/admin/yudisium/submissions/{mahasiswa}` | `YudisiumChecklistController@show` | Detail data yudisium + daftar checklist berkas mahasiswa. |
| `PUT` | `/admin/yudisium/submissions/{yudisium}/data` | `YudisiumChecklistController@updateData` | Edit data yudisium mahasiswa oleh Admin. |
| `POST` | `/admin/yudisium/submissions/{yudisium}/data/approve` | `YudisiumChecklistController@approveData` | Setujui data yudisium. |
| `POST` | `/admin/yudisium/submissions/{yudisium}/data/reject` | `YudisiumChecklistController@rejectData` | Tolak data yudisium (wajib catatan). |
| `POST` | `/admin/yudisium/submissions/{checklist}/approve` | `YudisiumChecklistController@approve` | Setujui item syarat checklist (existing + guard file wajib). |
| `POST` | `/admin/yudisium/submissions/{checklist}/reject` | `YudisiumChecklistController@reject` | Tolak item syarat checklist (existing). |

---

## 7. Rancangan Antarmuka (UI / UX)

### 7.1. Komponen Reusable `YudisiumDosenListInput.vue`
Digunakan untuk input dinamis **Pembimbing** dan **Penguji**:
- Label urut otomatis (`Pembimbing 1`, `Pembimbing 2`, ... / `Penguji 1`, `Penguji 2`, ...).
- Tombol **`+ Tambah Pembimbing`** / **`+ Tambah Penguji`** untuk menambah baris tanpa batas tetap, serta tombol hapus per baris (minimal tersisa 1 baris).
- Setiap baris memiliki pilihan tipe **`Internal`** vs **`External`**:
  - **Internal:** Searchable Select / Combobox dari data `dosen` aplikasi (`nama_lengkap` + `NIDN`). Dosen yang sudah dipilih di baris lain pada peran yang sama ditandai agar tidak dobel, namun tetap boleh dipilih di peran berbeda (Pembimbing sekaligus Penguji).
  - **External:** Input **Nama** (wajib) dan **Gelar** (opsional, misal `S.Kep., Ns.` — mengakomodasi pembimbing lapangan praktik KTI/KIAN).

### 7.2. Master Syarat Yudisium ([Requirements.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Yudisium/Requirements.vue))
- Menambahkan field **Periode Akademik** (`Semua Periode` atau pilih dari `TahunAkademik`) dan **Jenis T.A** (`Semua Jenis`, `Skripsi`, `KTI`, `KIAN`) pada modal tambah/edit serta kolom & filter di tabel.

### 7.3. Portal Mahasiswa ([Landing/Yudisium.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Landing/Yudisium.vue))
- **Step 1 — Form Data Yudisium & Tugas Akhir:**
  - Select **Periode Akademik** (default ke `TahunAkademik` aktif).
  - Select **Jenis Karya Akhir** (`Skripsi`, `KTI`, `KIAN` — otomatis terpilih awal sesuai jenjang prodi mahasiswa).
  - Input **Judul Tugas Akhir (Bahasa Indonesia)** dan **Judul Tugas Akhir (Bahasa Inggris)**.
  - Komponen dinamis **Pembimbing** & **Penguji** (`YudisiumDosenListInput.vue`).
  - Banner status validasi (`Menunggu Validasi`, `Disetujui` [form terkunci], atau `Ditolak` beserta alasan).
- **Step 2 — Checklist Persyaratan Yudisium:**
  - Jika Step 1 **belum diisi**, bagian checklist menampilkan status **Terkunci** dengan instruksi untuk melengkapi dan menyimpan Form Data Yudisium terlebih dahulu.
  - Setelah Step 1 tersimpan, seluruh syarat yang sesuai Periode, Prodi, dan Jenis T.A mahasiswa aktif dan siap diunggah/diajukan.

### 7.4. Panel Admin ([Submissions.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Yudisium/Submissions.vue))
- Filter **Periode Akademik**, **Program Studi**, dan **Status**, plus tombol **`+ Input Data Yudisium`** untuk input langsung oleh Admin.
- Tabel menampilkan **Mahasiswa**, **Periode**, **Jenis & Judul TA**, **Status Data TA**, **Progress Berkas**, dan **Status Keseluruhan**.
- Modal **Review** memuat **Data Yudisium & Tugas Akhir** (periode, jenis, judul ID & EN, daftar pembimbing & penguji internal/eksternal, tombol **Edit**, **Setuju Data**, **Tolak Data**) di atas tabel **Checklist Syarat Dokumen**.

---

## 8. Rencana File Implementasi & Pengujian

1. **Database & Models:**
   - Migrasi perluasan `yudisium_requirements` (`tahun_akademik_id`, `jenis_tugas_akhir`)
   - Migrasi `mahasiswa_yudisiums` & `mahasiswa_yudisium_dosens`
   - Migrasi perluasan `mahasiswa_yudisium_checklists` (`mahasiswa_yudisium_id`)
   - Model `MahasiswaYudisium.php`, `MahasiswaYudisiumDosen.php`, serta update `YudisiumRequirement.php`, `MahasiswaYudisiumChecklist.php`, dan `Mahasiswa.php`
2. **Backend & Validasi:**
   - `app/Http/Requests/SaveMahasiswaYudisiumRequest.php`
   - Update `YudisiumRequirementController.php`, `StudentYudisiumController.php`, `YudisiumChecklistController.php`, dan `routes/web.php`
3. **Frontend (Vue 3 + TypeScript):**
   - `resources/js/components/yudisium/YudisiumDosenListInput.vue`
   - Update `Requirements.vue`, `Landing/Yudisium.vue`, dan `Admin/Yudisium/Submissions.vue`
4. **Automated Tests (Pest):**
   - `tests/Feature/YudisiumDataValidationTest.php`:
     - Uji filter syarat berdasarkan Periode, Prodi, dan Jenis T.A
     - Uji wajib mengisi form data yudisium sebelum upload berkas checklist (`422`/error)
     - Uji input dinamis pembimbing & penguji (internal & external `nama_eksternal` + `gelar_eksternal`)
     - Uji pembimbing boleh sama dengan penguji, tetapi ditolak jika dobel dalam peran yang sama
     - Uji alur approve/reject data yudisium dan perhitungan `overallStatus`
