<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMahasiswaYudisiumRequest;
use App\Models\Mahasiswa;
use App\Models\MahasiswaYudisium;
use App\Models\MahasiswaYudisiumChecklist;
use App\Models\TahunAkademik;
use App\Models\YudisiumRequirement;
use App\Services\YudisiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mime\MimeTypes;

class StudentYudisiumController extends Controller
{
    public function __construct(private YudisiumService $yudisiumService) {}

    public function yudisium(Mahasiswa $mahasiswa): Response
    {
        $mahasiswa->loadMissing('programStudi');

        /** @var MahasiswaYudisium|null $yudisium */
        $yudisium = $mahasiswa->latestYudisium()
            ->with(['tahunAkademik', 'processedBy', 'dosens.dosen'])
            ->first();

        $requirements = $this->yudisiumService->getRequirementsForMahasiswa($mahasiswa, $yudisium);

        $checklists = $yudisium instanceof MahasiswaYudisium
            ? $yudisium->checklists()->get()->keyBy('yudisium_requirement_id')
            : $mahasiswa->yudisiumChecklists()->get()->keyBy('yudisium_requirement_id');

        $data = $requirements->map(fn ($req) => $this->transformRequirementData($req, $checklists->get($req->id)));
        $overallStatus = $this->yudisiumService->determineOverallStatus($yudisium, $data, false);

        $tahunAkademikList = $this->yudisiumService->getTahunAkademikOptions();
        $activePeriode = $tahunAkademikList->firstWhere('is_active', true) ?? $tahunAkademikList->first();

        return Inertia::render('Landing/Yudisium', [
            'mahasiswa' => [
                'id' => $mahasiswa->id,
                'nim' => $mahasiswa->nim,
                'nama' => $mahasiswa->nama,
                'prodi' => $mahasiswa->programStudi?->nama_prodi,
                'jenjang' => $mahasiswa->programStudi?->jenjang,
            ],
            'yudisium' => $this->yudisiumService->transformYudisium($yudisium),
            'defaultPeriodeId' => $activePeriode['id'] ?? null,
            'defaultJenisTa' => MahasiswaYudisium::inferJenisTugasAkhir($mahasiswa->programStudi?->jenjang),
            'tahunAkademikList' => $tahunAkademikList,
            'dosenList' => $this->yudisiumService->getDosenOptions(),
            'jenisTugasAkhirOptions' => MahasiswaYudisium::JENIS_TUGAS_AKHIR,
            'requirements' => $data,
            'overallStatus' => $overallStatus,
        ]);
    }

    public function saveData(SaveMahasiswaYudisiumRequest $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $this->yudisiumService->saveYudisiumData($mahasiswa, $request->validated(), false);

        return back()->with('success', 'Data yudisium & tugas akhir berhasil disimpan. Silakan lengkapi persyaratan checklist di bawah.');
    }

    private function transformRequirementData($req, $checklist): array
    {
        return [
            'id' => $req->id,
            'nama_syarat' => $req->nama_syarat,
            'deskripsi' => $req->deskripsi,
            'is_upload_required' => $req->is_upload_required,
            'allowed_file_types' => $req->getEffectiveAllowedFileTypes(),
            'accept_attr' => $req->getAcceptAttribute(),
            'allowed_file_types_label' => $req->getFormattedAllowedFileTypes(),
            'max_file_size_kb' => $req->getEffectiveMaxFileSize(),
            'max_file_size_label' => $req->getFormattedMaxFileSize(),
            'status' => $checklist ? $checklist->status : 'pending',
            'status_label' => $checklist ? $checklist->status_label : 'Belum Ada',
            'status_badge' => $checklist ? $checklist->status_badge : 'pending',
            'catatan' => $checklist ? $checklist->catatan : null,
            'file_url' => $checklist && $checklist->file_path ? asset('storage/' . $checklist->file_path) : null,
        ];
    }

    public function submitYudisium(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $mahasiswa->loadMissing('programStudi');
        /** @var MahasiswaYudisium|null $yudisium */
        $yudisium = $mahasiswa->latestYudisium()->first();

        $request->validate([
            'requirement_id' => 'required|exists:yudisium_requirements,id',
        ]);

        $tahunAkademikId = $yudisium?->tahun_akademik_id ?? TahunAkademik::current()?->id;
        $jenisTugasAkhir = $yudisium?->jenis_tugas_akhir
            ?? MahasiswaYudisium::inferJenisTugasAkhir($mahasiswa->programStudi?->jenjang);

        $requirement = YudisiumRequirement::active()
            ->forMahasiswa($mahasiswa, $tahunAkademikId, $jenisTugasAkhir)
            ->find($request->requirement_id);

        if (!$requirement) {
            return back()->withErrors([
                'requirement_id' => 'Syarat yudisium tidak valid atau tidak berlaku untuk periode, prodi, dan jenis T.A Anda.',
            ]);
        }

        if ($requirement->is_upload_required && !$request->hasFile('file')) {
            return back()->withErrors(['file' => 'File wajib diunggah untuk syarat ini.']);
        }

        if ($request->hasFile('file')) {
            $allowedTypes = $requirement->getEffectiveAllowedFileTypes();
            $maxSizeKb = $requirement->getEffectiveMaxFileSize();
            $allowedUpper = $requirement->getFormattedAllowedFileTypes();
            $maxSizeLabel = $requirement->getFormattedMaxFileSize();

            $typeError = "Format file untuk syarat \"{$requirement->nama_syarat}\" harus berupa: {$allowedUpper}.";

            $request->validate([
                'file' => $this->buildFileValidationRules($allowedTypes, $maxSizeKb),
            ], [
                'file.extensions' => $typeError,
                'file.mimes' => $typeError,
                'file.max' => "Ukuran file untuk syarat \"{$requirement->nama_syarat}\" maksimal {$maxSizeLabel}.",
            ]);
        }

        $existingChecklist = $yudisium instanceof MahasiswaYudisium
            ? $yudisium->checklists()->where('yudisium_requirement_id', $requirement->id)->first()
            : MahasiswaYudisiumChecklist::where('mahasiswa_id', $mahasiswa->id)
                ->whereNull('mahasiswa_yudisium_id')
                ->where('yudisium_requirement_id', $requirement->id)
                ->first();

        $filePath = $existingChecklist?->file_path;
        if ($request->hasFile('file')) {
            if ($existingChecklist?->file_path && Storage::disk('public')->exists($existingChecklist->file_path)) {
                Storage::disk('public')->delete($existingChecklist->file_path);
            }
            $filePath = $request->file('file')->store('yudisium', 'public');
        }

        MahasiswaYudisiumChecklist::updateOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'mahasiswa_yudisium_id' => $yudisium?->id,
                'yudisium_requirement_id' => $requirement->id,
            ],
            [
                'file_path' => $filePath,
                'status' => 'pending', // resets to pending if re-uploaded
                'catatan' => null,     // clear old notes
            ]
        );

        return back()->with('success', 'Persyaratan yudisium berhasil diunggah dan sedang menunggu validasi.');
    }

    /**
     * Build dynamic Laravel file validation rules from configured extensions and max KB.
     *
     * @param  array<int, string>  $allowedTypes
     * @return array<int, string>
     */
    private function buildFileValidationRules(array $allowedTypes, int $maxSizeKb): array
    {
        $extensions = $allowedTypes;
        if (in_array('jpg', $extensions, true) || in_array('jpeg', $extensions, true)) {
            $extensions = array_values(array_unique(array_merge($extensions, ['jpg', 'jpeg'])));
        }

        $rules = ['required', 'file', "max:{$maxSizeKb}", 'extensions:' . implode(',', $extensions)];

        $mimeDetector = new MimeTypes();
        $allKnownBySymfony = collect($extensions)->every(fn ($ext) => !empty($mimeDetector->getMimeTypes($ext)));

        if ($allKnownBySymfony) {
            $mimeExtensions = $extensions;
            // OOXML office formats are zip containers and CSV files are often detected as plain text
            if (array_intersect(['docx', 'xlsx', 'pptx'], $extensions)) {
                $mimeExtensions[] = 'zip';
            }
            if (in_array('csv', $extensions, true)) {
                $mimeExtensions[] = 'txt';
            }
            $rules[] = 'mimes:' . implode(',', array_unique($mimeExtensions));
        }

        return $rules;
    }
}
