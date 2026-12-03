<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MahasiswaYudisium;
use App\Models\MahasiswaYudisiumChecklist;
use App\Models\TahunAkademik;
use App\Models\YudisiumRequirement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YudisiumService
{
    /**
     * Save or update a student's Yudisium submission along with dynamic supervisors and examiners.
     */
    public function saveYudisiumData(
        Mahasiswa $mahasiswa,
        array $validated,
        bool $isAdmin = false,
        ?MahasiswaYudisium $existing = null
    ): MahasiswaYudisium {
        return DB::transaction(function () use ($mahasiswa, $validated, $isAdmin, $existing) {
            if ($existing) {
                $duplicate = MahasiswaYudisium::where('mahasiswa_id', $mahasiswa->id)
                    ->where('tahun_akademik_id', $validated['tahun_akademik_id'])
                    ->where('id', '!=', $existing->id)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'tahun_akademik_id' => 'Mahasiswa sudah memiliki pengajuan yudisium pada periode akademik ini.',
                    ]);
                }

                $yudisium = $existing;
            } else {
                $yudisium = MahasiswaYudisium::where('mahasiswa_id', $mahasiswa->id)
                    ->where('tahun_akademik_id', $validated['tahun_akademik_id'])
                    ->first();
            }

            if (!$isAdmin && $yudisium && $yudisium->status === 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Data yudisium yang sudah disetujui tidak dapat diubah. Hubungi admin jika ada perbaikan.',
                ]);
            }

            $payload = [
                'mahasiswa_id' => $mahasiswa->id,
                'tahun_akademik_id' => $validated['tahun_akademik_id'],
                'jenis_tugas_akhir' => $validated['jenis_tugas_akhir'],
                'judul_id' => trim($validated['judul_id']),
                'judul_en' => trim($validated['judul_en']),
            ];

            if (!$isAdmin) {
                $payload['status'] = 'pending';
                $payload['catatan'] = null;
                $payload['processed_by'] = null;
                $payload['processed_at'] = null;
            } elseif (!$yudisium) {
                $payload['status'] = 'pending';
            }

            if ($yudisium) {
                $yudisium->update($payload);
            } else {
                $yudisium = MahasiswaYudisium::create($payload);
            }

            // Link any legacy checklists uploaded without mahasiswa_yudisium_id for this student
            MahasiswaYudisiumChecklist::where('mahasiswa_id', $mahasiswa->id)
                ->whereNull('mahasiswa_yudisium_id')
                ->update(['mahasiswa_yudisium_id' => $yudisium->id]);

            $yudisium->dosens()->delete();

            $rows = [];
            foreach (['pembimbing', 'penguji'] as $role) {
                foreach (array_values($validated[$role]) as $index => $item) {
                    $isInternal = ($item['tipe'] ?? '') === 'internal';
                    $gelar = trim((string) ($item['gelar_eksternal'] ?? ''));

                    $rows[] = [
                        'peran' => $role,
                        'urutan' => $index + 1,
                        'tipe' => $item['tipe'],
                        'dosen_id' => $isInternal ? (int) $item['dosen_id'] : null,
                        'nama_eksternal' => $isInternal ? null : trim((string) $item['nama_eksternal']),
                        'gelar_eksternal' => $isInternal ? null : ($gelar !== '' ? $gelar : null),
                    ];
                }
            }

            $yudisium->dosens()->createMany($rows);

            return $yudisium->fresh(['tahunAkademik', 'processedBy', 'dosens.dosen']);
        });
    }

    /**
     * Fetch active requirements applicable to a student's prodi, academic period, and TA type.
     */
    public function getRequirementsForMahasiswa(Mahasiswa $mahasiswa, ?MahasiswaYudisium $yudisium = null): Collection
    {
        $mahasiswa->loadMissing('programStudi');

        $tahunAkademikId = $yudisium?->tahun_akademik_id ?? TahunAkademik::current()?->id;
        $jenisTugasAkhir = $yudisium?->jenis_tugas_akhir
            ?? MahasiswaYudisium::inferJenisTugasAkhir($mahasiswa->programStudi?->jenjang);

        return YudisiumRequirement::active()
            ->forMahasiswa($mahasiswa, $tahunAkademikId, $jenisTugasAkhir)
            ->get();
    }

    /**
     * Transform a MahasiswaYudisium model with its supervisors & examiners for API/Inertia responses.
     */
    public function transformYudisium(?MahasiswaYudisium $yudisium): ?array
    {
        if (!$yudisium) {
            return null;
        }

        $yudisium->loadMissing(['tahunAkademik', 'processedBy', 'dosens.dosen']);

        $mapDosen = fn ($d) => [
            'id' => $d->id,
            'peran' => $d->peran,
            'urutan' => $d->urutan,
            'tipe' => $d->tipe,
            'dosen_id' => $d->dosen_id,
            'nama_eksternal' => $d->nama_eksternal,
            'gelar_eksternal' => $d->gelar_eksternal,
            'display_name' => $d->display_name,
            'nidn' => $d->dosen?->nidn,
        ];

        return [
            'id' => $yudisium->id,
            'mahasiswa_id' => $yudisium->mahasiswa_id,
            'tahun_akademik_id' => $yudisium->tahun_akademik_id,
            'periode_label' => $yudisium->tahunAkademik?->nama_semester,
            'jenis_tugas_akhir' => $yudisium->jenis_tugas_akhir,
            'judul_id' => $yudisium->judul_id,
            'judul_en' => $yudisium->judul_en,
            'status' => $yudisium->status,
            'status_label' => $yudisium->status_label,
            'status_badge' => $yudisium->status_badge,
            'catatan' => $yudisium->catatan,
            'processed_by' => $yudisium->processedBy?->name,
            'processed_at' => $yudisium->processed_at?->format('d M Y H:i'),
            'pembimbing' => $yudisium->dosens->where('peran', 'pembimbing')->values()->map($mapDosen)->all(),
            'penguji' => $yudisium->dosens->where('peran', 'penguji')->values()->map($mapDosen)->all(),
        ];
    }

    /**
     * Determine combined overall status across Yudisium data and checklist requirements.
     */
    public function determineOverallStatus(?MahasiswaYudisium $yudisium, Collection $requirementStatuses, bool $requireAtLeastOneRequirement = false): string
    {
        if (!$yudisium) {
            return 'Belum Memenuhi Syarat';
        }

        $anyRejected = $yudisium->status === 'rejected'
            || $requirementStatuses->contains('status', 'rejected');

        if ($anyRejected) {
            return 'Ada Syarat Ditolak';
        }

        $totalRequirements = $requirementStatuses->count();
        $allRequirementsApproved = $requireAtLeastOneRequirement
            ? ($totalRequirements > 0 && $requirementStatuses->every(fn ($item) => $item['status'] === 'approved'))
            : $requirementStatuses->every(fn ($item) => $item['status'] === 'approved');

        if ($yudisium->status === 'approved' && $allRequirementsApproved) {
            return 'Memenuhi Syarat';
        }

        return 'Belum Memenuhi Syarat';
    }

    /**
     * Get Tahun Akademik options (filtered from 2015 up to next year).
     */
    public function getTahunAkademikOptions(): Collection
    {
        $maxYear = (int) date('Y') + 1;

        return TahunAkademik::where('tahun', '>=', 2015)
            ->where('tahun', '<=', $maxYear)
            ->orderBy('id_semester', 'desc')
            ->get(['id', 'id_semester', 'nama_semester', 'is_active'])
            ->map(fn ($ta) => [
                'id' => $ta->id,
                'id_semester' => $ta->id_semester,
                'nama_semester' => $ta->nama_semester,
                'is_active' => (bool) $ta->is_active,
            ]);
    }

    /**
     * Get active Dosen list for searchable internal lecturer dropdowns.
     */
    public function getDosenOptions(): Collection
    {
        return Dosen::active()
            ->orderBy('nama')
            ->get(['id', 'nidn', 'nama', 'gelar_depan', 'gelar_belakang'])
            ->map(fn ($d) => [
                'id' => $d->id,
                'nidn' => $d->nidn,
                'nama_lengkap' => $d->nama_lengkap,
            ]);
    }
}
