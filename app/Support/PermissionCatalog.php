<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionCatalog
{
    /**
     * All application permissions grouped by module for Role Management UI.
     *
     * @return array<string, array<int, string>>
     */
    public static function groupedDefinitions(): array
    {
        return [
            'Dashboard' => [
                'view dashboard',
            ],
            'Mahasiswa' => [
                'view mahasiswa',
                'create mahasiswa',
                'edit mahasiswa',
                'delete mahasiswa',
                'export mahasiswa',
                'sync mahasiswa',
                'print krs',
                'print khs',
                'print transkrip',
                'print kartu ujian',
                'batch print kartu ujian',
            ],
            'Dosen' => [
                'view dosen',
                'create dosen',
                'edit dosen',
                'delete dosen',
                'sync dosen',
            ],
            'Akademik' => [
                'view prodi',
                'create prodi',
                'edit prodi',
                'delete prodi',
                'sync prodi',
                'view semester',
                'sync semester',
                'view kurikulum',
                'sync kurikulum',
                'view matakuliah',
                'create matakuliah',
                'edit matakuliah',
                'delete matakuliah',
                'sync matakuliah',
                'view kelas kuliah',
                'edit jadwal kelas kuliah',
                'delete kelas kuliah',
                'sync kelas kuliah',
                'view nilai',
                'sync nilai',
                'view aktivitas kuliah',
                'sync aktivitas kuliah',
            ],
            'Kalender Akademik' => [
                'view kalender',
                'create kalender',
                'edit kalender',
                'delete kalender',
            ],
            'Surat & Arsip' => [
                'view surat',
                'approve surat',
                'reject surat',
                'print surat',
                'delete surat',
                'view arsip surat',
                'create arsip surat',
                'edit arsip surat',
                'delete arsip surat',
                'download arsip surat',
            ],
            'Yudisium' => [
                'view yudisium',
                'create yudisium',
                'edit yudisium',
                'approve yudisium',
                'reject yudisium',
                'view yudisium requirements',
                'create yudisium requirements',
                'edit yudisium requirements',
                'delete yudisium requirements',
            ],
            'Template & Dokumen' => [
                'manage templates',
                'view dokumen template',
                'manage dokumen template',
            ],
            'Pejabat & Jabatan' => [
                'view pejabat',
                'create pejabat',
                'edit pejabat',
                'delete pejabat',
                'view jabatan',
                'create jabatan',
                'edit jabatan',
                'delete jabatan',
            ],
            'Administrasi' => [
                'manage users',
                'manage roles',
                'view activity logs',
            ],
            'Pengaturan Sistem' => [
                'view settings',
                'manage settings',
                'manage letter settings',
                'view neofeeder',
                'manage neofeeder',
            ],
        ];
    }

    /**
     * Flat list of all defined permission names.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_values(array_merge(...array_values(self::groupedDefinitions())));
    }

    /**
     * Default permissions assigned to staff_baak role.
     *
     * @return array<int, string>
     */
    public static function staffBaakDefaults(): array
    {
        return [
            'view dashboard',
            // Pejabat & Jabatan
            'view pejabat',
            'view jabatan',
            // Mahasiswa
            'view mahasiswa',
            'export mahasiswa',
            'print krs',
            'print khs',
            'print transkrip',
            'print kartu ujian',
            'batch print kartu ujian',
            // Surat & Arsip
            'view surat',
            'approve surat',
            'reject surat',
            'print surat',
            'view arsip surat',
            'create arsip surat',
            'edit arsip surat',
            'download arsip surat',
            // Yudisium
            'view yudisium',
            'create yudisium',
            'edit yudisium',
            'approve yudisium',
            'reject yudisium',
            'view yudisium requirements',
            'create yudisium requirements',
            'edit yudisium requirements',
            // Templates & Dokumen
            'manage templates',
            'view dokumen template',
            'manage dokumen template',
            // Dosen
            'view dosen',
            'sync dosen',
            // Akademik
            'view prodi',
            'sync prodi',
            'view semester',
            'sync semester',
            'view kurikulum',
            'sync kurikulum',
            'view matakuliah',
            'sync matakuliah',
            'view kelas kuliah',
            'edit jadwal kelas kuliah',
            'sync kelas kuliah',
            'view nilai',
            'sync nilai',
            'view aktivitas kuliah',
            'sync aktivitas kuliah',
            // Kalender
            'view kalender',
            // Settings (view only)
            'view settings',
        ];
    }

    /**
     * Idempotently sync all permissions and ensure admin/staff_baak roles have their defaults.
     */
    public static function sync(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::all() as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo(Permission::all());

        $staffRole = Role::firstOrCreate(['name' => 'staff_baak', 'guard_name' => 'web']);
        $staffRole->givePermissionTo(self::staffBaakDefaults());
    }
}
