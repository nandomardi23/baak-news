<?php

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MahasiswaYudisium;
use App\Models\MahasiswaYudisiumChecklist;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Models\YudisiumRequirement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Storage::fake('public');
});

function verifyStudentForYudisium($test, Mahasiswa $mahasiswa): void
{
    $test->post("/dokumen/{$mahasiswa->id}/verify", [
        'nim' => $mahasiswa->nim,
        'tanggal_lahir' => $mahasiswa->tanggal_lahir->format('Y-m-d'),
    ])->assertRedirect(route('landing.dokumen', $mahasiswa->id));
}

function createSampleDosen(string $nama, string $nidn): Dosen
{
    return Dosen::create([
        'id_dosen' => fake()->uuid(),
        'nidn' => $nidn,
        'nama' => $nama,
        'gelar_belakang' => 'M.Kom.',
        'id_status_aktif' => 1,
        'status_aktif' => 'Aktif',
    ]);
}

function createSamplePeriode(string $idSemester = '20252', string $nama = '2025/2026 Genap', bool $active = true): TahunAkademik
{
    return TahunAkademik::create([
        'id_semester' => $idSemester,
        'nama_semester' => $nama,
        'tahun' => (int) substr($idSemester, 0, 4),
        'semester' => str_ends_with($idSemester, '1') ? 'ganjil' : 'genap',
        'is_active' => $active,
    ]);
}

it('allows student checklist upload before yudisium data form is filled and links it when form is saved', function () {
    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024008001',
        'tanggal_lahir' => '2001-01-10',
    ]);

    $ta = createSamplePeriode();
    $dosen = createSampleDosen('Ahmad Fauzi', '0101010101');

    $req = YudisiumRequirement::create([
        'nama_syarat' => 'Bebas Perpustakaan',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf'],
        'max_file_size' => 2048,
        'is_active' => true,
    ]);

    verifyStudentForYudisium($this, $mahasiswa);

    $response = $this->post("/yudisium/{$mahasiswa->id}/submit", [
        'requirement_id' => $req->id,
        'file' => UploadedFile::fake()->create('bebas.pdf', 200, 'application/pdf'),
    ]);

    $response->assertSessionHasNoErrors();
    $checklist = MahasiswaYudisiumChecklist::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();
    expect($checklist->mahasiswa_yudisium_id)->toBeNull();

    $this->post("/yudisium/{$mahasiswa->id}/data", [
        'tahun_akademik_id' => $ta->id,
        'jenis_tugas_akhir' => 'Skripsi',
        'judul_id' => 'Implementasi Sistem Informasi Akademik Terpadu',
        'judul_en' => 'Implementation of Integrated Academic Information System',
        'pembimbing' => [
            ['tipe' => 'internal', 'dosen_id' => $dosen->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
        ],
        'penguji' => [
            ['tipe' => 'internal', 'dosen_id' => $dosen->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
        ],
    ])->assertSessionHasNoErrors();

    $yudisium = MahasiswaYudisium::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();
    expect($checklist->fresh()->mahasiswa_yudisium_id)->toBe($yudisium->id);
});

it('saves student yudisium data with multiple internal and external pembimbing and penguji allowing same lecturer across roles', function () {
    $prodi = ProgramStudi::create([
        'id_prodi' => fake()->uuid(),
        'kode_prodi' => 'KEP-D3',
        'nama_prodi' => 'D3 Keperawatan',
        'jenjang' => 'D3',
        'jenis_program' => 'reguler',
        'is_active' => true,
    ]);

    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024008002',
        'tanggal_lahir' => '2001-02-15',
        'program_studi_id' => $prodi->id,
    ]);

    $ta = createSamplePeriode();
    $dosen1 = createSampleDosen('Ahmad Fauzi', '0101010101');
    $dosen2 = createSampleDosen('Siti Aminah', '0202020202');

    verifyStudentForYudisium($this, $mahasiswa);

    $response = $this->post("/yudisium/{$mahasiswa->id}/data", [
        'tahun_akademik_id' => $ta->id,
        'jenis_tugas_akhir' => 'KTI',
        'judul_id' => 'Asuhan Keperawatan Pada Pasien Hipertensi di Ruang Melati',
        'judul_en' => 'Nursing Care for Hypertension Patients in Melati Ward',
        'pembimbing' => [
            ['tipe' => 'internal', 'dosen_id' => $dosen1->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
            ['tipe' => 'internal', 'dosen_id' => $dosen2->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
            ['tipe' => 'external', 'dosen_id' => null, 'nama_eksternal' => 'Ns. Rina Kartika', 'gelar_eksternal' => 'S.Kep.'],
        ],
        'penguji' => [
            // Same lecturer as Pembimbing 1 is allowed as Penguji
            ['tipe' => 'internal', 'dosen_id' => $dosen1->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
            ['tipe' => 'external', 'dosen_id' => null, 'nama_eksternal' => 'Dr. Hendra Wijaya', 'gelar_eksternal' => ''],
        ],
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $yudisium = MahasiswaYudisium::with('dosens')->where('mahasiswa_id', $mahasiswa->id)->firstOrFail();
    expect($yudisium->jenis_tugas_akhir)->toBe('KTI');
    expect($yudisium->status)->toBe('pending');
    expect($yudisium->pembimbing)->toHaveCount(3);
    expect($yudisium->penguji)->toHaveCount(2);
    expect($yudisium->pembimbing->last()->nama_eksternal)->toBe('Ns. Rina Kartika');
    expect($yudisium->pembimbing->last()->gelar_eksternal)->toBe('S.Kep.');
});

it('rejects duplicate internal lecturer within the same role and missing external name', function () {
    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024008003',
        'tanggal_lahir' => '2001-03-20',
    ]);

    $ta = createSamplePeriode();
    $dosen1 = createSampleDosen('Budi Raharjo', '0303030303');

    verifyStudentForYudisium($this, $mahasiswa);

    $response = $this->post("/yudisium/{$mahasiswa->id}/data", [
        'tahun_akademik_id' => $ta->id,
        'jenis_tugas_akhir' => 'Skripsi',
        'judul_id' => 'Sistem Informasi Pengelolaan Tugas Akhir Mahasiswa Berbasis Web',
        'judul_en' => 'Web-Based Student Final Project Management Information System',
        'pembimbing' => [
            ['tipe' => 'internal', 'dosen_id' => $dosen1->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
            ['tipe' => 'internal', 'dosen_id' => $dosen1->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
        ],
        'penguji' => [
            ['tipe' => 'external', 'dosen_id' => null, 'nama_eksternal' => '', 'gelar_eksternal' => 'M.Kom.'],
        ],
    ]);

    $response->assertSessionHasErrors([
        'pembimbing.1.dosen_id',
        'penguji.0.nama_eksternal',
    ]);
});

it('filters requirements by academic period and ta type and computes overall status properly', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $prodi = ProgramStudi::create([
        'id_prodi' => fake()->uuid(),
        'kode_prodi' => 'NERS',
        'nama_prodi' => 'Profesi Ners',
        'jenjang' => 'Profesi',
        'jenis_program' => 'reguler',
        'is_active' => true,
    ]);

    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024008004',
        'tanggal_lahir' => '2000-05-05',
        'program_studi_id' => $prodi->id,
    ]);

    $taAktif = createSamplePeriode('20252', '2025/2026 Genap', true);
    $taLain = createSamplePeriode('20251', '2025/2026 Ganjil', false);
    $dosen = createSampleDosen('Dewi Lestari', '0404040404');

    $reqKian = YudisiumRequirement::create([
        'tahun_akademik_id' => $taAktif->id,
        'jenis_tugas_akhir' => 'KIAN',
        'nama_syarat' => 'Naskah KIAN',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf'],
        'max_file_size' => 5120,
        'is_active' => true,
    ]);

    // Should NOT apply because it is for a different period & Skripsi
    YudisiumRequirement::create([
        'tahun_akademik_id' => $taLain->id,
        'jenis_tugas_akhir' => 'Skripsi',
        'nama_syarat' => 'Naskah Skripsi Lama',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf'],
        'max_file_size' => 2048,
        'is_active' => true,
    ]);

    // Admin inputs yudisium data directly
    $this->actingAs($admin)->post('/admin/yudisium/submissions', [
        'mahasiswa_id' => $mahasiswa->id,
        'tahun_akademik_id' => $taAktif->id,
        'jenis_tugas_akhir' => 'KIAN',
        'judul_id' => 'Penerapan Terapi Relaksasi Napas Dalam pada Pasien Nyeri Akut',
        'judul_en' => 'Application of Deep Breathing Relaxation Therapy in Acute Pain Patients',
        'pembimbing' => [
            ['tipe' => 'external', 'dosen_id' => null, 'nama_eksternal' => 'Ns. Agus Pratama', 'gelar_eksternal' => 'S.Kep.'],
        ],
        'penguji' => [
            ['tipe' => 'internal', 'dosen_id' => $dosen->id, 'nama_eksternal' => '', 'gelar_eksternal' => ''],
        ],
    ])->assertSessionHasNoErrors();

    $yudisium = MahasiswaYudisium::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();

    verifyStudentForYudisium($this, $mahasiswa);

    $this->get("/yudisium/{$mahasiswa->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('requirements', 1)
            ->where('requirements.0.id', $reqKian->id)
        );

    $this->post("/yudisium/{$mahasiswa->id}/submit", [
        'requirement_id' => $reqKian->id,
        'file' => UploadedFile::fake()->create('kian.pdf', 300, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $checklist = MahasiswaYudisiumChecklist::where('mahasiswa_yudisium_id', $yudisium->id)->firstOrFail();

    // Approve checklist only -> still Belum Memenuhi Syarat because yudisium data is still pending
    $this->actingAs($admin)->post("/admin/yudisium/submissions/{$checklist->id}/approve")
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->getJson("/admin/yudisium/submissions/{$mahasiswa->id}")
        ->assertOk()
        ->assertJsonPath('mahasiswa.overallStatus', 'Belum Memenuhi Syarat');

    // Approve yudisium data -> now Memenuhi Syarat
    $this->actingAs($admin)->post("/admin/yudisium/submissions/{$yudisium->id}/data/approve")
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->getJson("/admin/yudisium/submissions/{$mahasiswa->id}")
        ->assertOk()
        ->assertJsonPath('mahasiswa.overallStatus', 'Memenuhi Syarat');
});

it('requires rejection note when rejecting yudisium data and prevents approving checklist without required file', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024008005',
        'tanggal_lahir' => '2001-06-15',
    ]);
    $ta = createSamplePeriode();

    $yudisium = MahasiswaYudisium::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tahun_akademik_id' => $ta->id,
        'jenis_tugas_akhir' => 'Skripsi',
        'judul_id' => 'Analisis Kinerja Jaringan Komputer Menggunakan Metode QoS',
        'judul_en' => 'Computer Network Performance Analysis Using QoS Method',
        'status' => 'pending',
    ]);

    $req = YudisiumRequirement::create([
        'nama_syarat' => 'Scan Ijazah Terakhir',
        'is_upload_required' => true,
        'is_active' => true,
    ]);

    $checklistWithoutFile = MahasiswaYudisiumChecklist::create([
        'mahasiswa_id' => $mahasiswa->id,
        'mahasiswa_yudisium_id' => $yudisium->id,
        'yudisium_requirement_id' => $req->id,
        'status' => 'pending',
        'file_path' => null,
    ]);

    $this->actingAs($admin)
        ->postJson("/admin/yudisium/submissions/{$checklistWithoutFile->id}/approve")
        ->assertStatus(422);

    $this->actingAs($admin)
        ->postJson("/admin/yudisium/submissions/{$yudisium->id}/data/reject", ['catatan' => ''])
        ->assertStatus(422);

    $this->actingAs($admin)
        ->postJson("/admin/yudisium/submissions/{$yudisium->id}/data/reject", ['catatan' => 'Judul Inggris kurang tepat'])
        ->assertOk();

    expect($yudisium->fresh()->status)->toBe('rejected');
    expect($yudisium->fresh()->catatan)->toBe('Judul Inggris kurang tepat');
});
