<?php

use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\NeoFeederSettingsController;
use App\Http\Controllers\Admin\PejabatController;
use App\Http\Controllers\Admin\SuratController;
use App\Http\Controllers\Admin\ArsipSuratController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentPengajuanController;
use App\Http\Controllers\StudentYudisiumController;
use App\Http\Controllers\Admin\MahasiswaExportController;
use App\Http\Controllers\Admin\MahasiswaPrintController;
use App\Http\Controllers\Admin\BatchKartuUjianController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// Landing Pages (Public)
Route::get('/', [PortalController::class, 'index'])->name('landing.home');
Route::get('/profil', [PortalController::class, 'profile'])->name('landing.profile');
Route::get('/search', [PortalController::class, 'search'])->name('landing.search');
Route::get('/pengajuan/{mahasiswa}', [StudentPengajuanController::class, 'form'])->name('landing.form');
Route::post('/pengajuan/{mahasiswa}', [StudentPengajuanController::class, 'submit'])->name('landing.submit')->middleware('throttle:5,1');
Route::get('/status/{mahasiswa}', [StudentPengajuanController::class, 'status'])->name('landing.status');

// Download Dokumen Template (Public)
Route::get('/dokumen-template/{dokumen_template}/download', [PortalController::class, 'downloadDokumenTemplate'])->name('landing.dokumen-template.download');

// Identity Verification for Documents (Public)
Route::get('/dokumen/{mahasiswa}/verify', [StudentPortalController::class, 'showVerify'])->name('landing.verify');
Route::post('/dokumen/{mahasiswa}/verify', [StudentPortalController::class, 'processVerify'])->name('landing.verify.process')->middleware('throttle:5,1');

// Self-Service Documents (Public, Rate Limited + Identity Verified)
Route::middleware(['verify.mahasiswa'])->group(function () {
    Route::get('/dokumen/{mahasiswa}', [StudentDocumentController::class, 'dokumen'])->name('landing.dokumen');
    Route::post('/dokumen/{mahasiswa}/dosen-wali', [StudentDocumentController::class, 'updateDosenWali'])->name('landing.dosen_wali.update');
    Route::middleware('throttle:10,1')->group(function () {
        Route::get('/dokumen/{mahasiswa}/krs/{tahunAkademik}/print', [StudentDocumentController::class, 'printKrs'])->name('landing.krs.print');
        Route::get('/dokumen/{mahasiswa}/khs/{tahunAkademik}/print', [StudentDocumentController::class, 'printKhs'])->name('landing.khs.print');
        Route::get('/dokumen/{mahasiswa}/kartu-ujian/{tahunAkademik}/print', [StudentDocumentController::class, 'printKartuUjian'])->name('landing.kartu_ujian.print');
        Route::get('/dokumen/{mahasiswa}/transkrip/{jenis?}', [StudentDocumentController::class, 'printTranskrip'])->name('landing.transkrip.print');
    });

    // Yudisium (Student)
    Route::get('/yudisium/{mahasiswa}', [StudentYudisiumController::class, 'yudisium'])->name('landing.yudisium');
    Route::post('/yudisium/{mahasiswa}/data', [StudentYudisiumController::class, 'saveData'])->name('landing.yudisium.save-data');
    Route::post('/yudisium/{mahasiswa}/submit', [StudentYudisiumController::class, 'submitYudisium'])->name('landing.yudisium.submit');
});

// Kalender Akademik (Public)
Route::get('/kalender-akademik', [PortalController::class, 'kalender'])->name('landing.kalender');

// Sitemap (Public)
Route::get('/sitemap.xml', function () {
    $sitemap = \Spatie\Sitemap\Sitemap::create()
        ->add(\Spatie\Sitemap\Tags\Url::create('/')
            ->setChangeFrequency(\Spatie\Sitemap\Tags\Url::CHANGE_FREQUENCY_DAILY)
            ->setPriority(1.0))
        ->add(\Spatie\Sitemap\Tags\Url::create('/profil')
             ->setChangeFrequency(\Spatie\Sitemap\Tags\Url::CHANGE_FREQUENCY_WEEKLY)
             ->setPriority(0.8))
        ->add(\Spatie\Sitemap\Tags\Url::create('/kalender-akademik')
            ->setChangeFrequency(\Spatie\Sitemap\Tags\Url::CHANGE_FREQUENCY_WEEKLY)
            ->setPriority(0.8));

    return $sitemap->toResponse(request());
});

// Auth routes
Route::get('dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Admin Routes (Requires authentication + super-admin or at least one permission)
Route::middleware(['auth', 'verified', 'admin.access'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:view dashboard');

    // Pejabat & Jabatan
    Route::resource('pejabat', PejabatController::class)->middleware('permission:view pejabat|create pejabat|edit pejabat|delete pejabat');
    Route::resource('jabatan', \App\Http\Controllers\Admin\JabatanController::class)->except(['create', 'show', 'edit'])->middleware('permission:view jabatan|create jabatan|edit jabatan|delete jabatan');

    // Mahasiswa
    Route::get('mahasiswa', [MahasiswaController::class, 'index'])->name('mahasiswa.index')->middleware('permission:view mahasiswa');
    Route::get('mahasiswa/create', [MahasiswaController::class, 'create'])->name('mahasiswa.create')->middleware('permission:create mahasiswa');
    Route::post('mahasiswa', [MahasiswaController::class, 'store'])->name('mahasiswa.store')->middleware('permission:create mahasiswa');
    Route::get('mahasiswa/export', [MahasiswaExportController::class, 'export'])->name('mahasiswa.export')->middleware('permission:export mahasiswa');
    Route::get('mahasiswa/kartu-ujian/batch', [BatchKartuUjianController::class, 'index'])->name('mahasiswa.kartu_ujian.index')->middleware('permission:batch print kartu ujian');
    Route::get('mahasiswa/kartu-ujian/batch/print', [BatchKartuUjianController::class, 'print'])->name('mahasiswa.kartu_ujian.batch')->middleware('permission:batch print kartu ujian');
    Route::get('mahasiswa/{mahasiswa}', [MahasiswaController::class, 'show'])->name('mahasiswa.show')->middleware('permission:view mahasiswa');
    Route::get('mahasiswa/{mahasiswa}/edit', [MahasiswaController::class, 'edit'])->name('mahasiswa.edit')->middleware('permission:edit mahasiswa');
    Route::post('mahasiswa/{mahasiswa}/sync-krs', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncKrsMahasiswa'])->name('mahasiswa.sync.krs')->middleware('permission:sync mahasiswa');
    Route::patch('mahasiswa/{mahasiswa}', [MahasiswaController::class, 'update'])->name('mahasiswa.update')->middleware('permission:edit mahasiswa');
    Route::delete('mahasiswa/{mahasiswa}', [MahasiswaController::class, 'destroy'])->name('mahasiswa.destroy')->middleware('permission:delete mahasiswa');
    Route::get('mahasiswa/{mahasiswa}/krs/{tahunAkademik}/print', [MahasiswaPrintController::class, 'printKrs'])->name('mahasiswa.krs.print')->middleware('permission:print krs');
    Route::get('mahasiswa/{mahasiswa}/khs/{tahunAkademik}/print', [MahasiswaPrintController::class, 'printKhs'])->name('mahasiswa.khs.print')->middleware('permission:print khs');
    Route::get('mahasiswa/{mahasiswa}/kartu-ujian/{tahunAkademik}/print', [MahasiswaPrintController::class, 'printKartuUjian'])->name('mahasiswa.kartu_ujian.print')->middleware('permission:print kartu ujian');
    Route::get('mahasiswa/{mahasiswa}/transkrip/print', [MahasiswaPrintController::class, 'printTranskrip'])->name('mahasiswa.transkrip.print')->middleware('permission:print transkrip');

    // Dosen & Kelas Kuliah
    Route::resource('dosen', \App\Http\Controllers\Admin\DosenController::class)->except(['create', 'show', 'edit'])->middleware('permission:view dosen|create dosen|edit dosen|delete dosen');
    Route::post('kelas-kuliah/{kelasKuliah}/jadwal', [\App\Http\Controllers\Admin\KelasKuliahController::class, 'updateJadwal'])->name('kelas-kuliah.jadwal.update')->middleware('permission:edit jadwal kelas kuliah');
    Route::resource('kelas-kuliah', \App\Http\Controllers\Admin\KelasKuliahController::class)->only(['index', 'show', 'destroy'])->middleware('permission:view kelas kuliah|delete kelas kuliah');

    // Surat Pengajuan
    Route::get('surat', [SuratController::class, 'index'])->name('surat.index')->middleware('permission:view surat');
    Route::get('surat/{surat}', [SuratController::class, 'show'])->name('surat.show')->middleware('permission:view surat');
    Route::post('surat/{surat}/approve', [SuratController::class, 'approve'])->name('surat.approve')->middleware('permission:approve surat');
    Route::post('surat/{surat}/reject', [SuratController::class, 'reject'])->name('surat.reject')->middleware('permission:reject surat');
    Route::get('surat/{surat}/print', [SuratController::class, 'print'])->name('surat.print')->middleware('permission:print surat');
    Route::delete('surat/{surat}', [SuratController::class, 'destroy'])->name('surat.destroy')->middleware('permission:delete surat');
    Route::post('surat/bulk-approve', [SuratController::class, 'bulkApprove'])->name('surat.bulk-approve')->middleware('permission:approve surat');
    Route::post('surat/bulk-reject', [SuratController::class, 'bulkReject'])->name('surat.bulk-reject')->middleware('permission:reject surat');

    // Arsip Surat (Digitalisasi Surat Masuk & Keluar)
    Route::resource('arsip-surat', ArsipSuratController::class)->except(['create', 'edit'])->middleware('permission:view arsip surat|create arsip surat|edit arsip surat|delete arsip surat');
    Route::get('arsip-surat/{arsipSurat}/download', [ArsipSuratController::class, 'download'])->name('arsip-surat.download')->middleware('permission:download arsip surat|view arsip surat');

    // Yudisium
    Route::resource('yudisium/requirements', \App\Http\Controllers\Admin\YudisiumRequirementController::class)->except(['create', 'show', 'edit'])->middleware('permission:view yudisium requirements|create yudisium requirements|edit yudisium requirements|delete yudisium requirements');
    Route::get('yudisium/submissions', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'index'])->name('yudisium.submissions.index')->middleware('permission:view yudisium');
    Route::post('yudisium/submissions', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'storeData'])->name('yudisium.submissions.store')->middleware('permission:create yudisium');
    Route::get('yudisium/submissions/search-mahasiswa', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'searchMahasiswa'])->name('yudisium.submissions.search-mahasiswa')->middleware('permission:view yudisium|create yudisium');
    Route::get('yudisium/submissions/{mahasiswa}', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'show'])->name('yudisium.submissions.show')->middleware('permission:view yudisium');
    Route::put('yudisium/submissions/{yudisium}/data', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'updateData'])->name('yudisium.submissions.data.update')->middleware('permission:edit yudisium');
    Route::post('yudisium/submissions/{yudisium}/data/approve', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'approveData'])->name('yudisium.submissions.data.approve')->middleware('permission:approve yudisium');
    Route::post('yudisium/submissions/{yudisium}/data/reject', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'rejectData'])->name('yudisium.submissions.data.reject')->middleware('permission:reject yudisium');
    Route::post('yudisium/submissions/{checklist}/approve', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'approve'])->name('yudisium.submissions.approve')->middleware('permission:approve yudisium');
    Route::post('yudisium/submissions/{checklist}/reject', [\App\Http\Controllers\Admin\YudisiumChecklistController::class, 'reject'])->name('yudisium.submissions.reject')->middleware('permission:reject yudisium');

    // User, Role & Activity Logs Management
    Route::resource('user', UserController::class)->middleware('permission:manage users');
    Route::post('role/import-neo', [\App\Http\Controllers\Admin\RoleController::class, 'importNeo'])->name('role.import-neo')->middleware('permission:manage roles');
    Route::resource('role', \App\Http\Controllers\Admin\RoleController::class)->middleware('permission:manage roles');
    Route::get('logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->middleware('permission:view activity logs')->name('logs.index');

    // Dokumen Template Management
    Route::resource('dokumen-template', \App\Http\Controllers\Admin\DokumenTemplateController::class)->except(['create', 'show', 'edit'])->middleware('permission:view dokumen template|manage dokumen template');

    // Template Surat
    Route::middleware('permission:manage templates')->group(function () {
        Route::get('templates', [\App\Http\Controllers\Admin\TemplateDesignerController::class, 'index'])->name('templates.index');
        Route::post('templates/pdf-upload', [\App\Http\Controllers\Admin\TemplateDesignerController::class, 'uploadPdf'])->name('templates.upload-pdf');
        Route::delete('templates/{template}', [\App\Http\Controllers\Admin\TemplateDesignerController::class, 'destroy'])->name('templates.destroy');
    });

    // Academic Data (Mata Kuliah, Semester, Prodi)
    Route::prefix('akademik')->name('akademik.')->group(function () {
        Route::resource('matakuliah', \App\Http\Controllers\Admin\MataKuliahController::class)->except(['create', 'edit', 'show'])->middleware('permission:view matakuliah|create matakuliah|edit matakuliah|delete matakuliah');
        Route::resource('kurikulum', \App\Http\Controllers\Admin\KurikulumController::class)->only(['index', 'show'])->middleware('permission:view kurikulum');
        Route::get('semester', [SemesterController::class, 'semester'])->name('semester')->middleware('permission:view semester');
        Route::resource('prodi', \App\Http\Controllers\Admin\ProdiController::class)->except(['create', 'edit'])->middleware('permission:view prodi|create prodi|edit prodi|delete prodi');
        Route::get('aktivitas-kuliah', [\App\Http\Controllers\Admin\AktivitasKuliahController::class, 'index'])->name('aktivitas-kuliah')->middleware('permission:view aktivitas kuliah');
    });

    // Kalender Akademik
    Route::resource('kalender', \App\Http\Controllers\Admin\KalenderController::class)->except(['create', 'show', 'edit'])->middleware('permission:view kalender|create kalender|edit kalender|delete kalender');

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('neofeeder', [NeoFeederSettingsController::class, 'index'])->name('neofeeder')->middleware('permission:view neofeeder|manage neofeeder');
        Route::post('neofeeder', [NeoFeederSettingsController::class, 'update'])->name('neofeeder.update')->middleware('permission:manage neofeeder');
        Route::post('neofeeder/test', [NeoFeederSettingsController::class, 'testConnection'])->name('neofeeder.test')->middleware('permission:manage neofeeder');

        // Letter Settings
        Route::get('surat', [\App\Http\Controllers\Admin\LetterSettingsController::class, 'show'])->name('surat')->middleware('permission:manage letter settings');
        Route::post('surat', [\App\Http\Controllers\Admin\LetterSettingsController::class, 'update'])->name('surat.update')->middleware('permission:manage letter settings');

        // General Web Settings
        Route::get('general', [\App\Http\Controllers\Admin\GeneralSettingsController::class, 'index'])->name('general')->middleware('permission:view settings|manage settings');
        Route::post('general', [\App\Http\Controllers\Admin\GeneralSettingsController::class, 'update'])->name('general.update')->middleware('permission:manage settings');
    });

    // Sync routes (AJAX)
    Route::middleware('permission:manage neofeeder|sync prodi|sync semester|sync kurikulum|sync matakuliah|sync mahasiswa|sync dosen|sync nilai|sync kelas kuliah|sync aktivitas kuliah')->prefix('sync')->name('sync.')->group(function () {
        // Referensi (Sub-types via body)
        Route::post('referensi', [\App\Http\Controllers\Admin\ReferenceSyncController::class, 'syncReferensi'])->name('referensi');

        // Explicit Routes mapping to Specific Methods
        Route::post('prodi', [\App\Http\Controllers\Admin\ReferenceSyncController::class, 'syncProdi'])->name('prodi');
        Route::post('semester', [\App\Http\Controllers\Admin\ReferenceSyncController::class, 'syncSemester'])->name('semester');
        Route::post('kurikulum', [\App\Http\Controllers\Admin\CurriculumSyncController::class, 'syncKurikulum'])->name('kurikulum');
        Route::post('matakuliah', [\App\Http\Controllers\Admin\CurriculumSyncController::class, 'syncMataKuliah'])->name('matakuliah');
        Route::post('mahasiswa', [\App\Http\Controllers\Admin\StudentSyncController::class, 'syncMahasiswa'])->name('mahasiswa');
        Route::post('biodata', [\App\Http\Controllers\Admin\StudentSyncController::class, 'syncBiodata'])->name('biodata');
        Route::post('mahasiswa/detail', [\App\Http\Controllers\Admin\StudentSyncController::class, 'syncMahasiswaDetail'])->name('mahasiswa-detail');
        Route::post('mahasiswa-lulus-do', [\App\Http\Controllers\Admin\StudentSyncController::class, 'syncMahasiswaLulusDO'])->name('mahasiswa-lulus-do');

        Route::post('dosen', [\App\Http\Controllers\Admin\LecturerSyncController::class, 'syncDosen'])->name('dosen');
        Route::post('nilai', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncNilai'])->name('nilai');
        Route::post('krs', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncKrs'])->name('krs');
        Route::post('aktivitas', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncAktivitasKuliah'])->name('aktivitas');
        Route::post('kelas-kuliah', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncKelasKuliah'])->name('kelas-kuliah');
        Route::post('dosen-pengajar', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncDosenPengajar'])->name('dosen-pengajar');
        Route::post('ajar-dosen', [\App\Http\Controllers\Admin\LecturerSyncController::class, 'syncAjarDosen'])->name('ajar-dosen');

        Route::post('bimbingan-mahasiswa', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncBimbinganMahasiswa'])->name('bimbingan-mahasiswa');
        Route::post('uji-mahasiswa', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncUjiMahasiswa'])->name('uji-mahasiswa');
        Route::post('aktivitas-mahasiswa', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncAktivitasMahasiswa'])->name('aktivitas-mahasiswa');
        Route::post('anggota-aktivitas-mahasiswa', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncAnggotaAktivitasMahasiswa'])->name('anggota-aktivitas-mahasiswa');
        Route::post('konversi-kampus-merdeka', [\App\Http\Controllers\Admin\AcademicSyncController::class, 'syncKonversiKampusMerdeka'])->name('konversi-kampus-merdeka');
    });
});

require __DIR__ . '/settings.php';


