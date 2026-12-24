<?php

use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\RiwayatPendidikanMahasiswa;
use App\Models\User;
use App\Services\NeoFeederService;
use App\Services\Sync\StudentSyncService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $role = Role::findOrCreate('admin', 'web');
    foreach (['view mahasiswa', 'create mahasiswa', 'edit mahasiswa', 'manage neofeeder', 'sync mahasiswa'] as $perm) {
        Permission::findOrCreate($perm, 'web');
        $role->givePermissionTo($perm);
    }
});

it('syncs riwayat pendidikan from Neo Feeder API and updates mahasiswa jenis perkuliahan', function () {
    $reguler = Mahasiswa::factory()->create([
        'nim' => '2024010001',
        'id_registrasi_mahasiswa' => 'reg-uuid-1',
    ]);

    $rpl = Mahasiswa::factory()->create([
        'nim' => '2024010002',
        'id_registrasi_mahasiswa' => 'reg-uuid-2',
    ]);

    $mockNeoFeeder = Mockery::mock(NeoFeederService::class);
    $mockNeoFeeder->shouldReceive('getCountRiwayatPendidikanMahasiswa')
        ->once()
        ->andReturn(['data' => ['count' => 2]]);

    $mockNeoFeeder->shouldReceive('getRiwayatPendidikanMahasiswa')
        ->once()
        ->andReturn([
            'data' => [
                [
                    'id_registrasi_mahasiswa' => 'reg-uuid-1',
                    'id_mahasiswa' => $reguler->id_mahasiswa,
                    'nim' => '2024010001',
                    'nama_mahasiswa' => $reguler->nama,
                    'id_jenis_daftar' => '1',
                    'nama_jenis_daftar' => 'Peserta didik baru',
                    'id_jalur_daftar' => '12',
                    'nama_jalur_daftar' => 'Mandiri',
                    'id_periode_masuk' => '20241',
                    'tanggal_daftar' => '2024-09-01',
                    'sks_diakui' => 0,
                    'biaya_masuk' => 0,
                ],
                [
                    'id_registrasi_mahasiswa' => 'reg-uuid-2',
                    'id_mahasiswa' => $rpl->id_mahasiswa,
                    'nim' => '2024010002',
                    'nama_mahasiswa' => $rpl->nama,
                    'id_jenis_daftar' => '14',
                    'nama_jenis_daftar' => 'RPL Perolehan SKS',
                    'id_jalur_daftar' => '14',
                    'nama_jalur_daftar' => 'RPL',
                    'id_periode_masuk' => '20241',
                    'tanggal_daftar' => '2024-09-01',
                    'sks_diakui' => 54,
                    'biaya_masuk' => 0,
                ],
            ],
        ]);

    $service = new StudentSyncService($mockNeoFeeder);
    $result = $service->syncRiwayatPendidikan(0, 500);

    expect($result['synced'])->toBe(2);

    $reguler->refresh();
    $rpl->refresh();

    expect($reguler->id_jenis_daftar)->toBe('1');
    expect($reguler->nama_jenis_daftar)->toBe('Peserta didik baru');
    expect($reguler->jenis_perkuliahan_label)->toBe('Reguler');
    expect($reguler->effective_sks_diakui)->toBe(0);

    expect($rpl->id_jenis_daftar)->toBe('14');
    expect($rpl->nama_jenis_daftar)->toBe('RPL Perolehan SKS');
    expect($rpl->nama_jalur_daftar)->toBe('RPL');
    expect($rpl->jenis_perkuliahan_label)->toBe('RPL Perolehan SKS');
    expect($rpl->effective_sks_diakui)->toBe(54);
});

it('syncs single student detail from Neo Feeder API via controller endpoint', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024010099',
        'id_mahasiswa' => 'mhs-uuid-99',
        'id_registrasi_mahasiswa' => 'reg-uuid-99',
    ]);

    $mockNeoFeeder = Mockery::mock(NeoFeederService::class);
    $mockNeoFeeder->shouldReceive('getRiwayatPendidikanMahasiswa')
        ->once()
        ->with(10, 0, "id_registrasi_mahasiswa='reg-uuid-99'")
        ->andReturn([
            'data' => [
                [
                    'id_registrasi_mahasiswa' => 'reg-uuid-99',
                    'id_mahasiswa' => 'mhs-uuid-99',
                    'nim' => '2024010099',
                    'nama_mahasiswa' => $mahasiswa->nama,
                    'id_jenis_daftar' => '14',
                    'nama_jenis_daftar' => 'RPL Perolehan SKS',
                    'id_jalur_daftar' => '14',
                    'nama_jalur_daftar' => 'RPL',
                    'id_periode_masuk' => '20241',
                    'tanggal_daftar' => '2024-09-01',
                    'sks_diakui' => 36,
                    'biaya_masuk' => 0,
                ],
            ],
        ]);

    $mockNeoFeeder->shouldReceive('getBiodataMahasiswa')
        ->once()
        ->with('mhs-uuid-99', 10, 0)
        ->andReturn(['data' => []]);

    $this->app->instance(NeoFeederService::class, $mockNeoFeeder);

    $response = $this->actingAs($admin)
        ->postJson('/admin/sync/mahasiswa/detail', ['id' => $mahasiswa->id]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.riwayat_synced', true);

    $mahasiswa->refresh();
    expect($mahasiswa->nama_jenis_daftar)->toBe('RPL Perolehan SKS');
    expect($mahasiswa->sks_diakui)->toBe(36);
});

it('backfills jenis perkuliahan when syncing mahasiswa after riwayat pendidikan already exists', function () {
    $prodi = ProgramStudi::factory()->create(['id_prodi' => 'prodi-uuid-1']);

    RiwayatPendidikanMahasiswa::create([
        'id_registrasi_mahasiswa' => 'reg-uuid-77',
        'id_mahasiswa' => 'mhs-uuid-77',
        'nim' => '2024010077',
        'nama_mahasiswa' => 'Siti RPL',
        'id_jenis_daftar' => '14',
        'nama_jenis_daftar' => 'RPL Perolehan SKS',
        'id_jalur_daftar' => '14',
        'nama_jalur_daftar' => 'RPL',
        'id_periode_masuk' => '20241',
        'sks_diakui' => 42,
    ]);

    $mockNeoFeeder = Mockery::mock(NeoFeederService::class);
    $mockNeoFeeder->shouldReceive('getCountMahasiswa')->once()->andReturn(['data' => ['count' => 1]]);
    $mockNeoFeeder->shouldReceive('getMahasiswa')->once()->andReturn([
        'data' => [
            [
                'id_registrasi_mahasiswa' => 'reg-uuid-77',
                'id_mahasiswa' => 'mhs-uuid-77',
                'nim' => '2024010077',
                'nama_mahasiswa' => 'Siti RPL',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '01-01-1998',
                'id_periode' => '20241',
                'id_prodi' => 'prodi-uuid-1',
                'nama_status_mahasiswa' => 'Aktif',
            ],
        ],
    ]);

    $service = new StudentSyncService($mockNeoFeeder);
    $service->syncMahasiswa(0, 500);

    $mahasiswa = Mahasiswa::where('nim', '2024010077')->firstOrFail();
    expect($mahasiswa->nama_jenis_daftar)->toBe('RPL Perolehan SKS');
    expect($mahasiswa->sks_diakui)->toBe(42);
});

it('allows admin to create, update, and filter mahasiswa by jenis perkuliahan', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $prodi = ProgramStudi::factory()->create();

    $createRes = $this->actingAs($admin)->post('/admin/mahasiswa', [
        'nim' => '2024020001',
        'nama' => 'Budi RPL',
        'program_studi_id' => $prodi->id,
        'angkatan' => '2024',
        'status_mahasiswa' => 'A',
        'nama_jenis_daftar' => 'RPL Perolehan SKS',
        'sks_diakui' => 48,
    ]);
    $createRes->assertRedirect(route('admin.mahasiswa.index'));

    $budi = Mahasiswa::where('nim', '2024020001')->firstOrFail();
    expect($budi->id_jenis_daftar)->toBe('14');
    expect($budi->jenis_perkuliahan_label)->toBe('RPL Perolehan SKS');
    expect($budi->sks_diakui)->toBe(48);

    $reguler = Mahasiswa::factory()->create([
        'program_studi_id' => $prodi->id,
        'id_jenis_daftar' => '1',
        'nama_jenis_daftar' => 'Peserta didik baru',
        'sks_diakui' => 0,
    ]);

    // Filter by RPL Perolehan SKS
    $filterRpl = $this->actingAs($admin)->get('/admin/mahasiswa?jenis_daftar=' . urlencode('RPL Perolehan SKS'));
    $filterRpl->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/Mahasiswa/Index')
        ->has('mahasiswa.data', 1)
        ->where('mahasiswa.data.0.nim', '2024020001')
        ->where('mahasiswa.data.0.jenis_perkuliahan', 'RPL Perolehan SKS')
        ->where('mahasiswa.data.0.sks_diakui', 48)
    );

    // Filter by reguler
    $filterReguler = $this->actingAs($admin)->get('/admin/mahasiswa?jenis_daftar=reguler');
    $filterReguler->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/Mahasiswa/Index')
        ->has('mahasiswa.data', 1)
        ->where('mahasiswa.data.0.nim', $reguler->nim)
        ->where('mahasiswa.data.0.jenis_perkuliahan', 'Reguler')
    );

    // Update student from Reguler to RPL
    $this->actingAs($admin)->patch("/admin/mahasiswa/{$reguler->id}", [
        'nama_jenis_daftar' => 'RPL Transfer SKS',
        'sks_diakui' => 60,
    ])->assertRedirect();

    $reguler->refresh();
    expect($reguler->id_jenis_daftar)->toBe('15');
    expect($reguler->jenis_perkuliahan_label)->toBe('RPL Transfer SKS');
    expect($reguler->sks_diakui)->toBe(60);
});
