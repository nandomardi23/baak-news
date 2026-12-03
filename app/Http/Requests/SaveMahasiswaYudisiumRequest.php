<?php

namespace App\Http\Requests;

use App\Models\MahasiswaYudisium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveMahasiswaYudisiumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'tahun_akademik_id' => ['required', 'integer', 'exists:tahun_akademik,id'],
            'jenis_tugas_akhir' => ['required', 'string', 'in:' . implode(',', MahasiswaYudisium::JENIS_TUGAS_AKHIR)],
            'judul_id' => ['required', 'string', 'min:10', 'max:1000'],
            'judul_en' => ['required', 'string', 'min:10', 'max:1000'],
            'pembimbing' => ['required', 'array', 'min:1'],
            'penguji' => ['required', 'array', 'min:1'],
        ];

        if ($this->routeIs('admin.yudisium.submissions.store')) {
            $rules['mahasiswa_id'] = ['required', 'integer', 'exists:mahasiswa,id'];
        }

        foreach (['pembimbing', 'penguji'] as $role) {
            $rules["{$role}.*.tipe"] = ['required', 'string', 'in:internal,external'];
            $rules["{$role}.*.dosen_id"] = ['nullable', 'integer', 'exists:dosen,id'];
            $rules["{$role}.*.nama_eksternal"] = ['nullable', 'string', 'max:255'];
            $rules["{$role}.*.gelar_eksternal"] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'mahasiswa_id.required' => 'Mahasiswa wajib dipilih.',
            'mahasiswa_id.exists' => 'Data mahasiswa tidak ditemukan.',
            'tahun_akademik_id.required' => 'Periode akademik yudisium wajib dipilih.',
            'tahun_akademik_id.exists' => 'Periode akademik tidak valid.',
            'jenis_tugas_akhir.required' => 'Jenis tugas akhir wajib dipilih.',
            'jenis_tugas_akhir.in' => 'Jenis tugas akhir harus berupa Skripsi, KTI, atau KIAN.',
            'judul_id.required' => 'Judul tugas akhir (Bahasa Indonesia) wajib diisi.',
            'judul_id.min' => 'Judul tugas akhir (Bahasa Indonesia) minimal 10 karakter.',
            'judul_en.required' => 'Judul tugas akhir (Bahasa Inggris) wajib diisi.',
            'judul_en.min' => 'Judul tugas akhir (Bahasa Inggris) minimal 10 karakter.',
            'pembimbing.required' => 'Minimal harus ada 1 pembimbing.',
            'pembimbing.min' => 'Minimal harus ada 1 pembimbing.',
            'penguji.required' => 'Minimal harus ada 1 penguji.',
            'penguji.min' => 'Minimal harus ada 1 penguji.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach (['pembimbing' => 'Pembimbing', 'penguji' => 'Penguji'] as $role => $label) {
                $items = $this->input($role, []);
                if (!is_array($items)) {
                    continue;
                }

                $seenDosenIds = [];

                foreach ($items as $index => $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $urutan = $index + 1;
                    $tipe = $item['tipe'] ?? null;

                    if ($tipe === 'internal') {
                        $dosenId = $item['dosen_id'] ?? null;
                        if (empty($dosenId)) {
                            $validator->errors()->add(
                                "{$role}.{$index}.dosen_id",
                                "Pilih dosen internal untuk {$label} {$urutan}."
                            );
                        } elseif (in_array((int) $dosenId, $seenDosenIds, true)) {
                            $validator->errors()->add(
                                "{$role}.{$index}.dosen_id",
                                "Dosen internal yang sama tidak boleh dipilih ganda pada daftar {$label}."
                            );
                        } else {
                            $seenDosenIds[] = (int) $dosenId;
                        }
                    } elseif ($tipe === 'external') {
                        $namaEksternal = trim((string) ($item['nama_eksternal'] ?? ''));
                        if (mb_strlen($namaEksternal) < 2) {
                            $validator->errors()->add(
                                "{$role}.{$index}.nama_eksternal",
                                "Nama {$label} eksternal ke-{$urutan} wajib diisi (minimal 2 karakter)."
                            );
                        }
                    }
                }
            }
        });
    }
}
