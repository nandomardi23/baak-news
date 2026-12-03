<?php

use App\Models\Mahasiswa;
use App\Models\MahasiswaYudisium;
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

function verifyStudentSession($test, Mahasiswa $mahasiswa): void
{
    $test->post("/dokumen/{$mahasiswa->id}/verify", [
        'nim' => $mahasiswa->nim,
        'tanggal_lahir' => $mahasiswa->tanggal_lahir->format('Y-m-d'),
    ])->assertRedirect(route('landing.dokumen', $mahasiswa->id));
}

it('allows admin to create yudisium requirement with custom file types and max size', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post('/admin/yudisium/requirements', [
        'nama_syarat' => 'Draft Artikel Jurnal',
        'deskripsi' => 'Unggah dalam format Word atau PDF',
        'is_upload_required' => true,
        'allowed_file_types' => ['.DOC', 'docx', 'PDF'],
        'max_file_size' => 5120,
        'is_active' => true,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $requirement = YudisiumRequirement::where('nama_syarat', 'Draft Artikel Jurnal')->firstOrFail();
    expect($requirement->allowed_file_types)->toBe(['doc', 'docx', 'pdf']);
    expect($requirement->max_file_size)->toBe(5120);
});

it('allows admin to update yudisium requirement file types and max size', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $requirement = YudisiumRequirement::create([
        'nama_syarat' => 'Pas Foto Yudisium',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf'],
        'max_file_size' => 2048,
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)->put("/admin/yudisium/requirements/{$requirement->id}", [
        'nama_syarat' => 'Pas Foto Yudisium',
        'is_upload_required' => true,
        'allowed_file_types' => ['jpg', 'png'],
        'max_file_size' => 3072,
        'is_active' => true,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $requirement->refresh();
    expect($requirement->allowed_file_types)->toBe(['jpg', 'png']);
    expect($requirement->max_file_size)->toBe(3072);
});

it('rejects dangerous file extensions when configuring yudisium requirement', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post('/admin/yudisium/requirements', [
        'nama_syarat' => 'Syarat Berbahaya',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf', 'php', 'exe'],
        'max_file_size' => 2048,
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('allowed_file_types');
});

it('requires at least one allowed file type when upload is required', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->post('/admin/yudisium/requirements', [
        'nama_syarat' => 'Syarat Tanpa Tipe',
        'is_upload_required' => true,
        'allowed_file_types' => [],
        'max_file_size' => 2048,
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors('allowed_file_types');
});

it('passes configured file types and max size props to student yudisium page', function () {
    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024009001',
        'tanggal_lahir' => '2001-02-03',
    ]);

    YudisiumRequirement::create([
        'nama_syarat' => 'File Skripsi',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf', 'docx'],
        'max_file_size' => 5120,
        'is_active' => true,
    ]);

    verifyStudentSession($this, $mahasiswa);

    $response = $this->get("/yudisium/{$mahasiswa->id}");
    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Landing/Yudisium')
        ->where('requirements.0.allowed_file_types', ['pdf', 'docx'])
        ->where('requirements.0.accept_attr', '.pdf,.docx')
        ->where('requirements.0.allowed_file_types_label', 'PDF, DOCX')
        ->where('requirements.0.max_file_size_kb', 5120)
        ->where('requirements.0.max_file_size_label', '5 MB')
    );
});

it('validates student upload against configured file types and max size', function () {
    $mahasiswa = Mahasiswa::factory()->create([
        'nim' => '2024009002',
        'tanggal_lahir' => '2001-04-05',
    ]);

    $ta = TahunAkademik::create([
        'id_semester' => '20252',
        'nama_semester' => '2025/2026 Genap',
        'tahun' => 2025,
        'semester' => 'genap',
        'is_active' => true,
    ]);

    MahasiswaYudisium::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tahun_akademik_id' => $ta->id,
        'jenis_tugas_akhir' => 'Skripsi',
        'judul_id' => 'Implementasi Sistem Informasi Akademik Terpadu',
        'judul_en' => 'Implementation of Integrated Academic Information System',
        'status' => 'pending',
    ]);

    $pdfOnlyReq = YudisiumRequirement::create([
        'nama_syarat' => 'Transkrip Sementara',
        'is_upload_required' => true,
        'allowed_file_types' => ['pdf'],
        'max_file_size' => 1024, // 1 MB
        'is_active' => true,
    ]);

    $docxReq = YudisiumRequirement::create([
        'nama_syarat' => 'Draft Jurnal',
        'is_upload_required' => true,
        'allowed_file_types' => ['docx'],
        'max_file_size' => 5120, // 5 MB
        'is_active' => true,
    ]);

    verifyStudentSession($this, $mahasiswa);

    // Reject jpg when only pdf is allowed
    $wrongTypeResponse = $this->post("/yudisium/{$mahasiswa->id}/submit", [
        'requirement_id' => $pdfOnlyReq->id,
        'file' => UploadedFile::fake()->image('scan.jpg'),
    ]);
    $wrongTypeResponse->assertSessionHasErrors('file');

    // Reject pdf larger than 1024 KB
    $tooLargeResponse = $this->post("/yudisium/{$mahasiswa->id}/submit", [
        'requirement_id' => $pdfOnlyReq->id,
        'file' => UploadedFile::fake()->create('transkrip.pdf', 1500, 'application/pdf'),
    ]);
    $tooLargeResponse->assertSessionHasErrors('file');

    // Accept valid pdf within 1024 KB
    $validPdfResponse = $this->post("/yudisium/{$mahasiswa->id}/submit", [
        'requirement_id' => $pdfOnlyReq->id,
        'file' => UploadedFile::fake()->create('transkrip.pdf', 500, 'application/pdf'),
    ]);
    $validPdfResponse->assertSessionHasNoErrors();
    $validPdfResponse->assertSessionHas('success');

    // Accept docx up to 5 MB
    $validDocxResponse = $this->post("/yudisium/{$mahasiswa->id}/submit", [
        'requirement_id' => $docxReq->id,
        'file' => UploadedFile::fake()->create(
            'draft.docx',
            2500,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ),
    ]);
    $validDocxResponse->assertSessionHasNoErrors();
    $validDocxResponse->assertSessionHas('success');
});

it('falls back to default file types and size when requirement config is null', function () {
    $requirement = YudisiumRequirement::create([
        'nama_syarat' => 'Syarat Lama',
        'is_upload_required' => true,
        'allowed_file_types' => null,
        'max_file_size' => 2048,
        'is_active' => true,
    ]);

    expect($requirement->getEffectiveAllowedFileTypes())->toBe(['pdf', 'jpg', 'jpeg', 'png']);
    expect($requirement->getEffectiveMaxFileSize())->toBe(2048);
    expect($requirement->getAcceptAttribute())->toBe('.pdf,.jpg,.jpeg,.png');
});
