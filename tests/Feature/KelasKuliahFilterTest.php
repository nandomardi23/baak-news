<?php

use App\Models\KelasKuliah;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $role = Role::findOrCreate('admin', 'web');
    Permission::findOrCreate('view kelas kuliah', 'web');
    $role->givePermissionTo('view kelas kuliah');
});

it('defaults kelas kuliah listing to the active semester and sorts cleanly', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $prodi = ProgramStudi::factory()->create();

    $oldSemester = TahunAkademik::create([
        'id_semester' => '20241',
        'nama_semester' => '2024/2025 Ganjil',
        'tahun' => 2024,
        'semester' => 'ganjil',
        'is_active' => false,
    ]);

    $activeSemester = TahunAkademik::create([
        'id_semester' => '20261',
        'nama_semester' => '2026/2027 Ganjil',
        'tahun' => 2026,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    KelasKuliah::create([
        'id_kelas_kuliah' => 'kls-old-1',
        'program_studi_id' => $prodi->id,
        'tahun_akademik_id' => $oldSemester->id,
        'id_semester' => '20241',
        'nama_kelas_kuliah' => 'A',
        'kode_mata_kuliah' => 'MK001',
        'nama_mata_kuliah' => 'Anatomi',
        'sks' => 2,
    ]);

    KelasKuliah::create([
        'id_kelas_kuliah' => 'kls-active-z',
        'program_studi_id' => $prodi->id,
        'tahun_akademik_id' => $activeSemester->id,
        'id_semester' => '20261',
        'nama_kelas_kuliah' => 'B',
        'kode_mata_kuliah' => 'MK200',
        'nama_mata_kuliah' => 'Skripsi',
        'sks' => 4,
    ]);

    KelasKuliah::create([
        'id_kelas_kuliah' => 'kls-active-a',
        'program_studi_id' => $prodi->id,
        'tahun_akademik_id' => $activeSemester->id,
        'id_semester' => '20261',
        'nama_kelas_kuliah' => 'A',
        'kode_mata_kuliah' => 'MK100',
        'nama_mata_kuliah' => 'Biomedik',
        'sks' => 3,
    ]);

    // Default load: only active semester classes, sorted by nama_mata_kuliah ASC
    $defaultRes = $this->actingAs($admin)->get('/admin/kelas-kuliah');
    $defaultRes->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/KelasKuliah/Index')
        ->where('filters.semester', (string) $activeSemester->id)
        ->has('kelasKuliah.data', 2)
        ->where('kelasKuliah.data.0.nama_mata_kuliah', 'Biomedik')
        ->where('kelasKuliah.data.1.nama_mata_kuliah', 'Skripsi')
    );

    // Explicitly viewing all semesters: shows all 3, sorted by id_semester DESC
    $allRes = $this->actingAs($admin)->get('/admin/kelas-kuliah?semester=all');
    $allRes->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/KelasKuliah/Index')
        ->where('filters.semester', 'all')
        ->has('kelasKuliah.data', 3)
        ->where('kelasKuliah.data.2.id_kelas_kuliah', 'kls-old-1')
    );

    // Explicitly viewing old semester
    $oldRes = $this->actingAs($admin)->get("/admin/kelas-kuliah?semester={$oldSemester->id}");
    $oldRes->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/KelasKuliah/Index')
        ->has('kelasKuliah.data', 1)
        ->where('kelasKuliah.data.0.id_kelas_kuliah', 'kls-old-1')
    );
});
