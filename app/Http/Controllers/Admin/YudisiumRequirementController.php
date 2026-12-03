<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProgramStudi;
use App\Models\YudisiumRequirement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class YudisiumRequirementController extends Controller
{
    use \App\Traits\HasDataTable;

    public function index(Request $request): Response
    {
        $query = YudisiumRequirement::query()->with('programStudi');
        $requirements = $this->applyDataTable($query, $request, ['nama_syarat', 'deskripsi', 'programStudi.nama_prodi'], 15);

        $requirements->through(function ($item) {
            return [
                'id' => $item->id,
                'nama_syarat' => $item->nama_syarat,
                'deskripsi' => $item->deskripsi,
                'is_upload_required' => $item->is_upload_required,
                'allowed_file_types' => $item->getEffectiveAllowedFileTypes(),
                'allowed_file_types_label' => $item->getFormattedAllowedFileTypes(),
                'max_file_size' => $item->getEffectiveMaxFileSize(),
                'max_file_size_label' => $item->getFormattedMaxFileSize(),
                'is_active' => $item->is_active,
                'program_studi_id' => $item->program_studi_id,
                'prodi' => $item->programStudi ? $item->programStudi->nama_prodi : 'Semua Prodi',
            ];
        });

        return Inertia::render('Admin/Yudisium/Requirements', [
            'requirements' => $requirements,
            'filters' => $request->only(['search', 'sort_field', 'sort_direction']),
            'prodiList' => ProgramStudi::orderBy('nama_prodi')->pluck('nama_prodi', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequirement($request);

        $requirement = YudisiumRequirement::create($validated);
        ActivityLog::log('created', "Menambahkan syarat yudisium: {$requirement->nama_syarat}");

        return redirect()->back()->with('success', 'Syarat Yudisium berhasil ditambahkan');
    }

    public function update(Request $request, YudisiumRequirement $requirement): RedirectResponse
    {
        $validated = $this->validateRequirement($request);

        $requirement->update($validated);
        ActivityLog::log('updated', "Mengubah syarat yudisium: {$requirement->nama_syarat}");

        return redirect()->back()->with('success', 'Syarat Yudisium berhasil diperbarui');
    }

    private function validateRequirement(Request $request): array
    {
        $validated = $request->validate([
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'nama_syarat' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'is_upload_required' => 'boolean',
            'allowed_file_types' => 'nullable|array',
            'allowed_file_types.*' => ['string', 'max:15', 'regex:/^\.?[a-zA-Z0-9]+$/'],
            'max_file_size' => 'nullable|integer|min:100|max:51200',
            'is_active' => 'boolean',
        ], [
            'allowed_file_types.*.regex' => 'Format ekstensi file hanya boleh berisi huruf dan angka (misal: pdf, jpg, docx).',
            'max_file_size.min' => 'Ukuran maksimal file minimal 100 KB.',
            'max_file_size.max' => 'Ukuran maksimal file tidak boleh lebih dari 50 MB (51200 KB).',
        ]);

        if ($request->has('allowed_file_types')) {
            $types = YudisiumRequirement::normalizeFileTypes($validated['allowed_file_types'] ?? []);

            $blocked = array_intersect($types, YudisiumRequirement::DISALLOWED_EXTENSIONS);
            if (!empty($blocked)) {
                throw ValidationException::withMessages([
                    'allowed_file_types' => 'Tipe file tidak diizinkan demi keamanan: ' . strtoupper(implode(', ', $blocked)),
                ]);
            }

            if (empty($types) && ($validated['is_upload_required'] ?? false)) {
                throw ValidationException::withMessages([
                    'allowed_file_types' => 'Pilih minimal satu tipe file yang diizinkan.',
                ]);
            }

            $validated['allowed_file_types'] = !empty($types) ? $types : YudisiumRequirement::DEFAULT_ALLOWED_FILE_TYPES;
        } else {
            $validated['allowed_file_types'] = YudisiumRequirement::DEFAULT_ALLOWED_FILE_TYPES;
        }

        $validated['max_file_size'] = !empty($validated['max_file_size'])
            ? (int) $validated['max_file_size']
            : YudisiumRequirement::DEFAULT_MAX_FILE_SIZE;

        return $validated;
    }

    public function destroy(YudisiumRequirement $requirement): RedirectResponse
    {
        try {
            $nama = $requirement->nama_syarat;
            $requirement->delete();
            ActivityLog::log('deleted', "Menghapus syarat yudisium: {$nama}");

            return redirect()->back()->with('success', 'Syarat Yudisium berhasil dihapus');
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->back()->with('error', 'Syarat tidak dapat dihapus karena sudah ada mahasiswa yang menggunakannya.');
        }
    }
}
