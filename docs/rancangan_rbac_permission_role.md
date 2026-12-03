# Rancangan Pembaruan Manajemen Role & Permission (RBAC)

**Status:** Draft untuk Review  
**Tanggal:** 2026-12-03  
**Ruang Lingkup:** [RolePermissionSeeder.php](file:///c:/Users/Nando/Documents/belajar/baak-news/database/seeders/RolePermissionSeeder.php), [RoleController.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Controllers/Admin/RoleController.php), [routes/web.php](file:///c:/Users/Nando/Documents/belajar/baak-news/routes/web.php), [HandleInertiaRequests.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Middleware/HandleInertiaRequests.php), dan [AppSidebar.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/components/AppSidebar.vue).

---

## 1. Latar Belakang & Temuan Utama

Saat ini aplikasi sudah menggunakan package `spatie/laravel-permission` dan memiliki halaman **Manajemen Role** ([Admin/Role/Index.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Role/Index.vue), [Admin/Role/Form.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Role/Form.vue)), tetapi ditemukan **3 masalah utama**:

1. **Banyak fitur baru belum memiliki permission** di [RolePermissionSeeder.php](file:///c:/Users/Nando/Documents/belajar/baak-news/database/seeders/RolePermissionSeeder.php) (seperti Yudisium, Arsip Surat, Template Dokumen, Master Jabatan, Kurikulum, Batch Kartu Ujian, dan aksi CRUD manual pada Mahasiswa/Dosen/Prodi/Mata Kuliah).
2. **Centang permission di Role belum benar-benar membatasi akses:**
   - [routes/web.php](file:///c:/Users/Nando/Documents/belajar/baak-news/routes/web.php#L78) masih mengunci prefix `/admin` dengan `role:admin|staff_baak` secara hardcode, sehingga role baru (misal `Kaprodi`, `Staff Yudisium`, atau role hasil *Import Neo Roles*) **selalu ditolak 403**.
   - Sebagian route (`templates`, `settings`, `logs`, `user`) mengunci `role:admin`, sedangkan route lainnya tidak memakai middleware `permission:...`.
   - [HandleInertiaRequests.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Middleware/HandleInertiaRequests.php#L45-L47) belum membagikan `roles` dan `permissions` ke frontend, sehingga [AppSidebar.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/components/AppSidebar.vue) masih menampilkan seluruh menu ke semua user.
3. **Pengelompokan permission di [RoleController.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Controllers/Admin/RoleController.php#L144-L151) masih mengambil kata terakhir**, sehingga permission multi-kata terpecah ke grup yang kurang tepat (misalnya `view kelas kuliah` dan `view aktivitas kuliah` sama-sama masuk grup `Kuliah`, atau `print kartu ujian` masuk grup `Ujian`).

---

## 2. Daftar Permission yang Belum Ada (Per Modul)

### 2.1. Modul / Menu yang Belum Punya Permission Sama Sekali

| Modul / Menu | Route Terkait | Usulan Permission |
|---|---|---|
| **Checklist & Data Yudisium** | `/admin/yudisium/submissions*` | `view yudisium`, `create yudisium`, `edit yudisium`, `approve yudisium`, `reject yudisium` |
| **Master Syarat Yudisium** | `/admin/yudisium/requirements*` | `view yudisium requirements`, `create yudisium requirements`, `edit yudisium requirements`, `delete yudisium requirements` |
| **Arsip Surat** | `/admin/arsip-surat*` | `view arsip surat`, `create arsip surat`, `edit arsip surat`, `delete arsip surat`, `download arsip surat` |
| **Template Dokumen** | `/admin/dokumen-template*` | `view dokumen template`, `manage dokumen template` |
| **Master Jabatan** | `/admin/jabatan*` | `view jabatan`, `create jabatan`, `edit jabatan`, `delete jabatan` |
| **Kurikulum** | `/admin/akademik/kurikulum*` | `view kurikulum`, `sync kurikulum` |
| **Batch Kartu Ujian** | `/admin/mahasiswa/kartu-ujian/batch*` | `batch print kartu ujian` |
| **Pengaturan Surat** | `/admin/settings/surat*` | `manage letter settings` *(dipisah dari `manage settings` umum bila perlu)* |

### 2.2. Aksi CRUD Manual, Export & Sync yang Belum Tercakup

| Modul | Permission Existing | Usulan Permission Tambahan |
|---|---|---|
| **Mahasiswa** | `view mahasiswa`, `sync mahasiswa`, `print krs/khs/transkrip/kartu ujian` | `create mahasiswa`, `edit mahasiswa`, `delete mahasiswa`, `export mahasiswa` |
| **Dosen** | `view dosen`, `sync dosen` | `create dosen`, `edit dosen`, `delete dosen` |
| **Program Studi** | `view prodi`, `sync prodi` | `create prodi`, `edit prodi`, `delete prodi` |
| **Mata Kuliah** | `view matakuliah`, `sync matakuliah` | `create matakuliah`, `edit matakuliah`, `delete matakuliah` |
| **Kelas Kuliah** | `view kelas kuliah`, `sync kelas kuliah` | `edit jadwal kelas kuliah`, `delete kelas kuliah` |
| **Sync Neo Feeder Lanjutan** | `sync ...` per entitas utama | Dapat menggunakan `manage neofeeder` atau permission spesifik untuk entitas lanjutan (`bimbingan`, `uji`, `aktivitas`, `konversi`, `biodata`, `lulus-do`, `ajar-dosen`, `dosen-pengajar`) |

---

## 3. Rancangan Perbaikan Arsitektur RBAC

```mermaid
flowchart LR
    U[User Login] --> R[Role Spatie]
    R --> P[Permissions]
    P --> MW[Route Middleware: permission / admin access]
    P --> IN[HandleInertiaRequests: share auth.permissions]
    IN --> SB[AppSidebar.vue: filter menu otomatis]
    IN --> UI[Vue Pages: tampil/sembunyikan tombol aksi]
```

### 3.1. Grouping Permission di `RoleController`
Mengganti logika `end($parts)` di `RoleController::getGroupedPermissions()` dengan mapping grup eksplisit berdasarkan modul agar tampilan checkbox di [Admin/Role/Form.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/pages/Admin/Role/Form.vue) rapi dan sesuai struktur menu:
- `Dashboard`
- `Mahasiswa` (termasuk cetak KRS/KHS/Transkrip/Kartu Ujian & Batch Kartu Ujian)
- `Dosen`
- `Akademik` (Prodi, Semester, Kurikulum, Mata Kuliah, Kelas Kuliah, Nilai, Aktivitas Kuliah)
- `Kalender Akademik`
- `Surat & Arsip` (Pengajuan Surat & Arsip Surat)
- `Yudisium` (Checklist Yudisium & Master Syarat Yudisium)
- `Template & Dokumen` (Template Designer & Template Dokumen)
- `Pejabat & Jabatan`
- `Administrasi` (User Management, Manajemen Role, Log Aktivitas)
- `Pengaturan Sistem` (Pengaturan Umum, Pengaturan Surat, Sync Neo Feeder)

### 3.2. Sinkronisasi Permission Aman di Production
- Memperbarui [RolePermissionSeeder.php](file:///c:/Users/Nando/Documents/belajar/baak-news/database/seeders/RolePermissionSeeder.php) dengan seluruh permission baru dan memberikan semuanya ke role `admin` (serta subset yang sesuai ke `staff_baak`).
- Menambahkan migration atau Artisan command idempotent (memakai `Permission::firstOrCreate`) agar saat deploy ke server production, permission baru otomatis masuk tanpa perlu `migrate:fresh`.

### 3.3. Penegakan Permission di `routes/web.php`
1. Mengganti gate prefix `/admin` dari `role:admin|staff_baak` menjadi pengecekan akses admin yang fleksibel (misal middleware custom `admin.access` yang mengizinkan role `admin` **atau** user yang memiliki minimal 1 permission backend), sehingga role baru yang dibuat di Manajemen Role bisa langsung login ke `/admin`.
2. Menerapkan middleware `permission:...` pada setiap route/resource di dalam `/admin` (dengan role `admin` tetap memiliki bypass penuh atau semua permission).

### 3.4. Filter Menu Sidebar & Tombol Aksi di Frontend
1. Di [HandleInertiaRequests.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Middleware/HandleInertiaRequests.php), membagikan:
   - `auth.roles`: daftar nama role user
   - `auth.permissions`: daftar nama permission user (via `$user->getAllPermissions()->pluck('name')`)
2. Membuat composable `resources/js/composables/usePermission.ts` (`can(permission)`, `hasRole(role)`).
3. Di [AppSidebar.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/components/AppSidebar.vue), menambahkan properti `permission?: string` pada setiap item menu dan menyaring `navGroups` sehingga menu dan grup yang tidak memiliki izin otomatis tersembunyi.

---

## 4. Rencana File yang Akan Dibuat / Diubah

1. **Backend:**
   - [RolePermissionSeeder.php](file:///c:/Users/Nando/Documents/belajar/baak-news/database/seeders/RolePermissionSeeder.php)
   - Migration sinkronisasi permission baru
   - [RoleController.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Controllers/Admin/RoleController.php) (perbaikan grouping permission)
   - Middleware akses admin & pendaftaran di `bootstrap/app.php`
   - [routes/web.php](file:///c:/Users/Nando/Documents/belajar/baak-news/routes/web.php) (penambahan middleware `permission:...` per fitur)
   - [HandleInertiaRequests.php](file:///c:/Users/Nando/Documents/belajar/baak-news/app/Http/Middleware/HandleInertiaRequests.php)
2. **Frontend:**
   - `resources/js/composables/usePermission.ts`
   - [AppSidebar.vue](file:///c:/Users/Nando/Documents/belajar/baak-news/resources/js/components/AppSidebar.vue)
3. **Tests (Pest):**
   - `tests/Feature/RolePermissionAccessTest.php` (uji role baru dengan permission terbatas bisa mengakses fitur yang diizinkan dan mendapat `403` pada fitur yang tidak dicentang).

---

## 5. Poin Konfirmasi Sebelum Implementasi

1. **Role `admin`:** Apakah role `admin` tetap dibuat **super-admin** (selalu punya akses ke semua fitur tanpa perlu centang manual), sedangkan role lain (`staff_baak`, `Kaprodi`, role baru) sepenuhnya mengikuti permission yang dicentang?
2. **Akses untuk `staff_baak`:** Untuk fitur baru (**Yudisium**, **Arsip Surat**, **Template Dokumen**, **Master Jabatan**, **Kurikulum**), apakah `staff_baak` langsung diberi akses default di seeder, atau hanya `view` saja?
3. **Pemisahan Pengaturan Surat:** Apakah `/admin/settings/surat` ingin dipisah permission-nya (`manage letter settings`) atau tetap digabung ke `manage settings`?
