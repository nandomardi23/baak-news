<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMahasiswaYudisiumRequest;
use App\Models\ActivityLog;
use App\Models\Mahasiswa;
use App\Models\MahasiswaYudisium;
use App\Models\MahasiswaYudisiumChecklist;
use App\Models\ProgramStudi;
use App\Services\YudisiumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class YudisiumChecklistController extends Controller
{
    use \App\Traits\HasDataTable;

    public function __construct(private YudisiumService $yudisiumService) {}

    public function index(Request $request): Response
    {
        $query = $this->buildIndexQuery($request);

        $mahasiswa = $this->applyDataTable(
            $query,
            $request,
            ['nama', 'nim', 'yudisiums.judul_id', 'yudisiums.judul_en'],
            20
        );

        $selectedPeriodeId = $request->filled('tahun_akademik_id') && $request->tahun_akademik_id !== 'all'
            ? (int) $request->tahun_akademik_id
            : null;

        $mahasiswa->through(fn ($mhs) => $this->transformIndexData($mhs, $selectedPeriodeId));

        return Inertia::render('Admin/Yudisium/Submissions', [
            'mahasiswa' => $mahasiswa,
            'filters' => $request->only([
                'search',
                'sort_field',
                'sort_direction',
                'tahun_akademik_id',
                'program_studi_id',
                'status',
            ]),
            'tahunAkademikList' => $this->yudisiumService->getTahunAkademikOptions(),
            'prodiList' => ProgramStudi::orderBy('nama_prodi')->pluck('nama_prodi', 'id'),
            'dosenList' => $this->yudisiumService->getDosenOptions(),
            'jenisTugasAkhirOptions' => MahasiswaYudisium::JENIS_TUGAS_AKHIR,
        ]);
    }

    public function searchMahasiswa(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        $results = Mahasiswa::with(['programStudi', 'riwayatPendidikan'])
            ->when($q !== '', fn ($query) => $query->search($q))
            ->orderBy('nama')
            ->take(20)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'nim' => $m->nim,
                'nama' => $m->nama,
                'prodi' => $m->programStudi?->nama_prodi,
                'jenjang' => $m->programStudi?->jenjang,
                'jenis_perkuliahan' => $m->jenis_perkuliahan_label,
                'default_jenis_ta' => MahasiswaYudisium::inferJenisTugasAkhir($m->programStudi?->jenjang),
            ]);

        return response()->json(['data' => $results]);
    }

    public function show(Request $request, Mahasiswa $mahasiswa): JsonResponse
    {
        $mahasiswa->loadMissing(['programStudi', 'riwayatPendidikan']);

        $yudisiumQuery = $mahasiswa->yudisiums()
            ->with(['tahunAkademik', 'processedBy', 'dosens.dosen']);

        if ($request->filled('tahun_akademik_id') && $request->tahun_akademik_id !== 'all') {
            $yudisiumQuery->where('tahun_akademik_id', $request->tahun_akademik_id);
        }

        $yudisium = $yudisiumQuery->latest('id')->first();

        $requirements = $this->yudisiumService->getRequirementsForMahasiswa($mahasiswa, $yudisium);

        $checklists = $yudisium
            ? $yudisium->checklists()->with('processedBy')->get()->keyBy('yudisium_requirement_id')
            : $mahasiswa->yudisiumChecklists()->with('processedBy')->get()->keyBy('yudisium_requirement_id');

        $data = $requirements->map(fn ($req) => $this->transformRequirementData($req, $checklists->get($req->id)));

        $totalRequirements = $requirements->count();
        $approvedCount = $data->where('status', 'approved')->count();

        return response()->json([
            'mahasiswa' => $this->transformMahasiswaStats($mahasiswa, $yudisium, $totalRequirements, $approvedCount, $data),
            'yudisium' => $this->yudisiumService->transformYudisium($yudisium),
            'requirements' => $data,
        ]);
    }

    public function storeData(SaveMahasiswaYudisiumRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $mahasiswa = Mahasiswa::findOrFail($validated['mahasiswa_id']);

        $yudisium = $this->yudisiumService->saveYudisiumData($mahasiswa, $validated, true);
        ActivityLog::log('created', "Menginputkan data yudisium untuk {$mahasiswa->nama} ({$yudisium->jenis_tugas_akhir})", $yudisium);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data yudisium berhasil disimpan.',
                'yudisium' => $this->yudisiumService->transformYudisium($yudisium),
            ]);
        }

        return back()->with('success', 'Data yudisium berhasil disimpan.');
    }

    public function updateData(SaveMahasiswaYudisiumRequest $request, MahasiswaYudisium $yudisium): RedirectResponse|JsonResponse
    {
        $updated = $this->yudisiumService->saveYudisiumData($yudisium->mahasiswa, $request->validated(), true, $yudisium);
        ActivityLog::log('updated', "Mengubah data yudisium untuk {$yudisium->mahasiswa->nama}", $updated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data yudisium berhasil diperbarui.',
                'yudisium' => $this->yudisiumService->transformYudisium($updated),
            ]);
        }

        return back()->with('success', 'Data yudisium berhasil diperbarui.');
    }

    public function approveData(Request $request, MahasiswaYudisium $yudisium): RedirectResponse|JsonResponse
    {
        $yudisium->update([
            'status' => 'approved',
            'catatan' => null,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        ActivityLog::log('approved', "Menyetujui data yudisium ({$yudisium->jenis_tugas_akhir}) untuk {$yudisium->mahasiswa->nama}", $yudisium);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data yudisium berhasil disetujui.',
                'yudisium' => $this->yudisiumService->transformYudisium($yudisium->fresh()),
            ]);
        }

        return back()->with('success', 'Data yudisium berhasil disetujui.');
    }

    public function rejectData(Request $request, MahasiswaYudisium $yudisium): RedirectResponse|JsonResponse
    {
        $request->validate([
            'catatan' => 'required|string|max:500',
        ]);

        $yudisium->update([
            'status' => 'rejected',
            'catatan' => $request->catatan,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        ActivityLog::log('rejected', "Menolak data yudisium ({$yudisium->jenis_tugas_akhir}) untuk {$yudisium->mahasiswa->nama}", $yudisium);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data yudisium ditolak.',
                'yudisium' => $this->yudisiumService->transformYudisium($yudisium->fresh()),
            ]);
        }

        return back()->with('success', 'Data yudisium ditolak.');
    }

    private function buildIndexQuery(Request $request)
    {
        $query = Mahasiswa::with([
            'programStudi',
            'riwayatPendidikan',
            'yudisiumChecklists',
            'yudisiums' => fn ($q) => $q->with(['tahunAkademik', 'dosens.dosen'])->latest('id'),
        ])->where(function ($q) {
            $q->whereHas('yudisiums')
                ->orWhereHas('yudisiumChecklists');
        });

        if ($request->filled('tahun_akademik_id') && $request->tahun_akademik_id !== 'all') {
            $periodeId = $request->tahun_akademik_id;
            $query->whereHas('yudisiums', fn ($q) => $q->where('tahun_akademik_id', $periodeId));
        }

        if ($request->filled('program_studi_id') && $request->program_studi_id !== 'all') {
            $query->where('program_studi_id', $request->program_studi_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $status = $request->status;
            $query->whereHas('yudisiums', fn ($q) => $q->where('status', $status));
        }

        return $query->orderByDesc('updated_at');
    }

    private function transformIndexData(Mahasiswa $mhs, ?int $selectedPeriodeId = null): array
    {
        $yudisium = $selectedPeriodeId
            ? $mhs->yudisiums->firstWhere('tahun_akademik_id', $selectedPeriodeId)
            : $mhs->yudisiums->first();

        $requirements = $this->yudisiumService->getRequirementsForMahasiswa($mhs, $yudisium);
        $totalRequirements = $requirements->count();
        $reqIds = $requirements->pluck('id')->all();

        $checklists = $yudisium
            ? $mhs->yudisiumChecklists->where('mahasiswa_yudisium_id', $yudisium->id)
            : $mhs->yudisiumChecklists;

        $relevantChecklists = $checklists->whereIn('yudisium_requirement_id', $reqIds);
        $approvedCount = $relevantChecklists->where('status', 'approved')->count();

        $progress = $totalRequirements > 0
            ? round(($approvedCount / $totalRequirements) * 100)
            : 0;

        $anyRejected = ($yudisium?->status === 'rejected') || $relevantChecklists->contains('status', 'rejected');
        $overallStatus = 'Menunggu Validasi';
        if ($anyRejected) {
            $overallStatus = 'Ada Syarat Ditolak';
        } elseif ($yudisium?->status === 'approved' && $approvedCount === $totalRequirements && $totalRequirements > 0) {
            $overallStatus = 'Memenuhi Syarat';
        }

        $lastUpdatedAt = collect([$yudisium?->updated_at, $checklists->max('updated_at')])
            ->filter()
            ->max();

        return [
            'id' => $mhs->id,
            'nim' => $mhs->nim,
            'nama' => $mhs->nama,
            'prodi' => $mhs->programStudi?->nama_prodi,
            'jenis_perkuliahan' => $mhs->jenis_perkuliahan_label,
            'sks_diakui' => $mhs->effective_sks_diakui,
            'periode' => $yudisium?->tahunAkademik?->nama_semester,
            'jenis_tugas_akhir' => $yudisium?->jenis_tugas_akhir,
            'judul_id' => $yudisium?->judul_id,
            'data_status' => $yudisium?->status ?? 'belum_ada',
            'data_status_label' => $yudisium?->status_label ?? 'Belum Diisi',
            'data_status_badge' => $yudisium?->status_badge ?? 'secondary',
            'progress' => $progress,
            'approved_count' => $approvedCount,
            'total_requirements' => $totalRequirements,
            'status_keseluruhan' => $overallStatus,
            'last_updated' => $lastUpdatedAt?->format('d M Y H:i'),
        ];
    }

    private function transformRequirementData($req, $checklist): array
    {
        return [
            'checklist_id' => $checklist?->id,
            'requirement_id' => $req->id,
            'nama_syarat' => $req->nama_syarat,
            'deskripsi' => $req->deskripsi,
            'is_upload_required' => $req->is_upload_required,
            'allowed_file_types_label' => $req->getFormattedAllowedFileTypes(),
            'max_file_size_label' => $req->getFormattedMaxFileSize(),
            'status' => $checklist ? $checklist->status : 'belum_ada',
            'status_label' => $checklist ? $checklist->status_label : 'Belum Ada',
            'status_badge' => $checklist ? $checklist->status_badge : 'belum_ada',
            'catatan' => $checklist ? $checklist->catatan : null,
            'file_url' => $checklist && $checklist->file_path ? asset('storage/' . $checklist->file_path) : null,
            'processed_by' => $checklist?->processedBy?->name,
            'processed_at' => $checklist?->processed_at?->format('d M Y H:i'),
            'updated_at' => $checklist?->updated_at?->format('d M Y H:i'),
        ];
    }

    private function transformMahasiswaStats(
        Mahasiswa $mahasiswa,
        ?MahasiswaYudisium $yudisium,
        int $totalRequirements,
        int $approvedCount,
        \Illuminate\Support\Collection $data
    ): array {
        $progress = $totalRequirements > 0 ? round(($approvedCount / $totalRequirements) * 100) : 0;

        $overallStatus = $this->yudisiumService->determineOverallStatus($yudisium, $data, true);

        return [
            'id' => $mahasiswa->id,
            'nim' => $mahasiswa->nim,
            'nama' => $mahasiswa->nama,
            'prodi' => $mahasiswa->programStudi?->nama_prodi,
            'jenjang' => $mahasiswa->programStudi?->jenjang,
            'jenis_perkuliahan' => $mahasiswa->jenis_perkuliahan_label,
            'sks_diakui' => $mahasiswa->effective_sks_diakui,
            'progress' => $progress,
            'approved_count' => $approvedCount,
            'total_requirements' => $totalRequirements,
            'overallStatus' => $overallStatus,
        ];
    }

    public function approve(Request $request, MahasiswaYudisiumChecklist $checklist): RedirectResponse|JsonResponse
    {
        $checklist->loadMissing('requirement', 'mahasiswa');

        if ($checklist->requirement?->is_upload_required && empty($checklist->file_path)) {
            $message = 'Syarat ini mewajibkan upload berkas. Tidak dapat disetujui sebelum file diunggah.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }
            return back()->withErrors(['checklist' => $message]);
        }

        $checklist->update([
            'status' => 'approved',
            'catatan' => null,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        ActivityLog::log('approved', "Menyetujui syarat yudisium '{$checklist->requirement->nama_syarat}' untuk {$checklist->mahasiswa->nama}", $checklist);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Syarat berhasil disetujui']);
        }

        return back()->with('success', 'Syarat berhasil disetujui');
    }

    public function reject(Request $request, MahasiswaYudisiumChecklist $checklist): RedirectResponse|JsonResponse
    {
        $request->validate([
            'catatan' => 'required|string|max:500',
        ]);

        $checklist->loadMissing('requirement', 'mahasiswa');

        $checklist->update([
            'status' => 'rejected',
            'catatan' => $request->catatan,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        ActivityLog::log('rejected', "Menolak syarat yudisium '{$checklist->requirement->nama_syarat}' untuk {$checklist->mahasiswa->nama}", $checklist);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Syarat ditolak']);
        }

        return back()->with('success', 'Syarat ditolak');
    }
}
