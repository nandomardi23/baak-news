<?php

namespace App\Services\Sync;

use App\Models\Mahasiswa;
use App\Models\MahasiswaLulusDO;
use App\Models\RiwayatPendidikanMahasiswa;
use App\Services\Sync\Mappers\StudentDataMapper;

class StudentSyncService extends BaseSyncService
{
    public function syncMahasiswa(int $offset = 0, int $limit = 500, ?string $syncSince = null): array
    {
        $totalAll = 0;
        try {
            $countResponse = $this->neoFeeder->getCountMahasiswa();
            if ($countResponse && isset($countResponse['data'])) {
                $totalAll = $this->extractCount($countResponse['data']);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("SyncMahasiswa: GetCount failed. Error: " . $e->getMessage());
        }

        $filter = $this->getFilter('', $syncSince);
        $response = $this->neoFeeder->getMahasiswa($limit, $offset, $filter);

        if (!$response) {
            throw new \Exception('Gagal menghubungi Neo Feeder API');
        }

        $data = $response['data'] ?? [];
        $batchCount = count($data);
        $synced = 0;
        $errors = [];

        if (!empty($data)) {
            $records = StudentDataMapper::mapMahasiswa($data);

            $updateColumns = [
                'id_mahasiswa',
                'nim',
                'nama',
                'jenis_kelamin',
                'tanggal_lahir',
                'angkatan',
                'id_prodi',
                'program_studi_id',
                'status_mahasiswa',
                'updated_at'
            ];

            try {
                $this->batchUpsert(Mahasiswa::class, $records, ['id_registrasi_mahasiswa'], $updateColumns);
                $synced = count($records);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("SyncMahasiswa: Batch upsert failed, falling back to one-by-one. Error: " . $e->getMessage());
                foreach ($records as $record) {
                    try {
                        Mahasiswa::upsert([$record], ['id_registrasi_mahasiswa'], $updateColumns);
                        $synced++;
                    } catch (\Exception $inner) {
                        $errors[] = "Mahasiswa {$record['nim']} ({$record['nama']}): " . $inner->getMessage();
                        \Illuminate\Support\Facades\Log::warning("SyncMahasiswa: Failed to upsert NIM {$record['nim']}: " . $inner->getMessage());
                    }
                }
            }

            // Populate jenis daftar & SKS diakui from existing riwayat_pendidikan_mahasiswa if already synced
            $regIds = collect($records)->pluck('id_registrasi_mahasiswa')->filter()->values()->all();
            if (!empty($regIds)) {
                $riwayatRows = RiwayatPendidikanMahasiswa::whereIn('id_registrasi_mahasiswa', $regIds)->get()->toArray();
                $this->applyRiwayatPendidikanToMahasiswa($riwayatRows);
            }
        }

        return $this->buildPaginatedResult($batchCount, $synced, $errors, $totalAll, $offset, $limit);
    }

    public function syncBiodata(int $offset = 0, int $limit = 500, ?string $syncSince = null): array
    {
        $totalAll = 0;
        try {
            $countResponse = $this->neoFeeder->getCountBiodataMahasiswa();
            if ($countResponse && isset($countResponse['data'])) {
                $totalAll = $this->extractCount($countResponse['data']);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("SyncBiodata: GetCount failed. Error: " . $e->getMessage());
        }

        $filter = $this->getFilter('', $syncSince);
        $response = $this->neoFeeder->getBiodataMahasiswa(null, $limit, $offset, $filter);

        if (!$response) {
            throw new \Exception('Gagal menghubungi Neo Feeder API');
        }

        $data = $response['data'] ?? [];
        $batchCount = count($data);
        $synced = 0;
        $errors = [];

        $idMahasiswas = collect($data)->pluck('id_mahasiswa')->filter()->toArray();
        $nims = collect($data)->pluck('nim')->filter()->toArray();

        $mahasiswaById = Mahasiswa::whereIn('id_mahasiswa', $idMahasiswas)->get()->keyBy('id_mahasiswa');
        $mahasiswaByNim = Mahasiswa::whereIn('nim', $nims)->get()->keyBy('nim');

        foreach ($data as $bio) {
            try {
                // Find student by ID Mahasiswa
                $mahasiswa = $mahasiswaById->get($bio['id_mahasiswa']);

                if (!$mahasiswa && isset($bio['nim'])) {
                    // Start looking by NIM if ID not found (fallback)
                    $mahasiswa = $mahasiswaByNim->get($bio['nim']);
                }

                if ($mahasiswa) {
                    $this->updateMahasiswaBiodata($mahasiswa, $bio);
                    $synced++;
                }
            } catch (\Exception $e) {
                $errors[] = "Biodata {$bio['nama_mahasiswa']}: " . $e->getMessage();
            }
        }

        return $this->buildPaginatedResult($batchCount, $synced, $errors, $totalAll, $offset, $limit);
    }

    public function syncMahasiswaLulusDO(int $offset = 0, int $limit = 500, ?string $syncSince = null): array
    {
        $totalAll = 0;
        try {
            $countResponse = $this->neoFeeder->getCountMahasiswaLulusDO();
            if ($countResponse && isset($countResponse['data'])) {
                $totalAll = $this->extractCount($countResponse['data']);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("SyncLulusDO: GetCount failed. Error: " . $e->getMessage());
        }

        $filter = $this->getFilter('', $syncSince);
        $response = $this->neoFeeder->getMahasiswaLulusDO($limit, $offset, $filter);
        if (!$response) {
            throw new \Exception('Gagal menghubungi Neo Feeder API');
        }

        $data = $response['data'] ?? [];
        $batchCount = count($data);
        $synced = 0;
        $errors = [];

        if (!empty($data)) {
            $records = StudentDataMapper::mapMahasiswaLulusDO($data);

            $this->batchUpsert(MahasiswaLulusDO::class, $records, ['id_registrasi_mahasiswa'], [
                'id_mahasiswa',
                'nim',
                'nama_mahasiswa',
                'id_jenis_keluar',
                'nama_jenis_keluar',
                'tanggal_keluar',
                'id_periode_keluar',
                'keterangan_keluar',
                'nomor_sk_yudisium',
                'tanggal_sk_yudisium',
                'ipk',
                'nomor_ijazah',
                'jalur_skripsi',
                'judul_skripsi',
                'bulan_awal_bimbingan',
                'bulan_akhir_bimbingan',
                'updated_at'
            ]);
            $synced = count($records);
        }

        return $this->buildPaginatedResult($batchCount, $synced, $errors, $totalAll, $offset, $limit);
    }

    public function syncRiwayatPendidikan(int $offset = 0, int $limit = 500, ?string $syncSince = null): array
    {
        $totalAll = 0;
        try {
            $countResponse = $this->neoFeeder->getCountRiwayatPendidikanMahasiswa();
            if ($countResponse && isset($countResponse['data'])) {
                $totalAll = $this->extractCount($countResponse['data']);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("SyncRiwayatPendidikan: GetCount failed. Error: " . $e->getMessage());
        }

        $filter = $this->getFilter('', $syncSince);
        $response = $this->neoFeeder->getRiwayatPendidikanMahasiswa($limit, $offset, $filter);
        if (!$response) {
            throw new \Exception('Gagal menghubungi Neo Feeder API');
        }

        $data = $response['data'] ?? [];
        $batchCount = count($data);
        $synced = 0;
        $errors = [];

        if (!empty($data)) {
            $records = StudentDataMapper::mapRiwayatPendidikan($data);

            $this->batchUpsert(RiwayatPendidikanMahasiswa::class, $records, ['id_registrasi_mahasiswa'], [
                'id_mahasiswa',
                'nim',
                'nama_mahasiswa',
                'id_jenis_daftar',
                'nama_jenis_daftar',
                'id_jalur_daftar',
                'nama_jalur_daftar',
                'id_periode_masuk',
                'tanggal_daftar',
                'id_perguruan_tinggi_asal',
                'nama_perguruan_tinggi_asal',
                'id_prodi_asal',
                'nama_prodi_asal',
                'sks_diakui',
                'biaya_masuk',
                'updated_at'
            ]);

            $this->applyRiwayatPendidikanToMahasiswa($records);
            $synced = count($records);
        }

        return $this->buildPaginatedResult($batchCount, $synced, $errors, $totalAll, $offset, $limit);
    }

    /**
     * Sync biodata & riwayat pendidikan (jenis daftar / RPL / SKS diakui) for a single student.
     */
    public function syncSingleStudentDetail(Mahasiswa $mahasiswa): array
    {
        $riwayatSynced = false;
        $biodataSynced = false;

        $filter = !empty($mahasiswa->id_registrasi_mahasiswa)
            ? "id_registrasi_mahasiswa='{$mahasiswa->id_registrasi_mahasiswa}'"
            : "nim='{$mahasiswa->nim}'";

        $riwayatRes = $this->neoFeeder->getRiwayatPendidikanMahasiswa(10, 0, $filter);
        $riwayatData = $riwayatRes['data'] ?? [];

        if (!empty($riwayatData)) {
            $records = StudentDataMapper::mapRiwayatPendidikan($riwayatData);
            $this->batchUpsert(RiwayatPendidikanMahasiswa::class, $records, ['id_registrasi_mahasiswa'], [
                'id_mahasiswa',
                'nim',
                'nama_mahasiswa',
                'id_jenis_daftar',
                'nama_jenis_daftar',
                'id_jalur_daftar',
                'nama_jalur_daftar',
                'id_periode_masuk',
                'tanggal_daftar',
                'id_perguruan_tinggi_asal',
                'nama_perguruan_tinggi_asal',
                'id_prodi_asal',
                'nama_prodi_asal',
                'sks_diakui',
                'biaya_masuk',
                'updated_at',
            ]);
            $this->applyRiwayatPendidikanToMahasiswa($records);
            $riwayatSynced = true;
        }

        if (!empty($mahasiswa->id_mahasiswa)) {
            $bioRes = $this->neoFeeder->getBiodataMahasiswa($mahasiswa->id_mahasiswa, 10, 0);
            $bioData = $bioRes['data'] ?? [];
            if (!empty($bioData[0])) {
                $this->updateMahasiswaBiodata($mahasiswa->fresh() ?? $mahasiswa, $bioData[0]);
                $biodataSynced = true;
            }
        }

        return [
            'riwayat_synced' => $riwayatSynced,
            'biodata_synced' => $biodataSynced,
        ];
    }

    /**
     * Propagate jenis pendaftaran, jalur daftar, and SKS diakui onto mahasiswa rows in batch.
     *
     * @param  array<int, array<string, mixed>>  $records
     */
    private function applyRiwayatPendidikanToMahasiswa(array $records): void
    {
        if (empty($records)) {
            return;
        }

        $regIds = collect($records)->pluck('id_registrasi_mahasiswa')->filter()->unique()->values()->all();
        $nims = collect($records)->pluck('nim')->filter()->unique()->values()->all();

        $byRegId = !empty($regIds)
            ? Mahasiswa::whereIn('id_registrasi_mahasiswa', $regIds)->get()->keyBy('id_registrasi_mahasiswa')
            : collect();
        $byNim = !empty($nims)
            ? Mahasiswa::whereIn('nim', $nims)->get()->keyBy('nim')
            : collect();

        foreach ($records as $record) {
            $mahasiswa = null;
            if (!empty($record['id_registrasi_mahasiswa'])) {
                $mahasiswa = $byRegId->get($record['id_registrasi_mahasiswa']);
            }
            if (!$mahasiswa && !empty($record['nim'])) {
                $mahasiswa = $byNim->get($record['nim']);
            }

            if (!$mahasiswa) {
                continue;
            }

            $mahasiswa->update([
                'id_jenis_daftar' => $record['id_jenis_daftar'] ?? $mahasiswa->id_jenis_daftar,
                'nama_jenis_daftar' => $record['nama_jenis_daftar'] ?? $mahasiswa->nama_jenis_daftar,
                'nama_jalur_daftar' => $record['nama_jalur_daftar'] ?? $mahasiswa->nama_jalur_daftar,
                'sks_diakui' => isset($record['sks_diakui']) ? (int) $record['sks_diakui'] : $mahasiswa->sks_diakui,
            ]);
        }
    }
    public function getCountMahasiswa(): int
    {
        try {
            $response = $this->neoFeeder->getCountMahasiswa();
            return $this->extractCount($response['data'] ?? []);
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getCountBiodata(): int
    {
        try {
            $response = $this->neoFeeder->getCountBiodataMahasiswa();
            return $this->extractCount($response['data'] ?? []);
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getCountMahasiswaLulusDO(): int
    {
        try {
            $response = $this->neoFeeder->getCountMahasiswaLulusDO();
            return $this->extractCount($response['data'] ?? []);
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getCountRiwayatPendidikan(): int
    {
        try {
            $response = $this->neoFeeder->getCountRiwayatPendidikanMahasiswa();
            return $this->extractCount($response['data'] ?? []);
        } catch (\Exception $e) {
            return 0;
        }
    }



    private function updateMahasiswaBiodata(Mahasiswa $mahasiswa, array $bio): void
    {
        $mahasiswa->tempat_lahir = $bio['tempat_lahir'] ?? null;
        $mahasiswa->id_agama = $bio['id_agama'] ?? null;
        $mahasiswa->nama_agama = $bio['nama_agama'] ?? null;
        $mahasiswa->nik = $bio['nik'] ?? null;
        $mahasiswa->nisn = $bio['nisn'] ?? null;
        $mahasiswa->npwp = $bio['npwp'] ?? null;
        $mahasiswa->kewarganegaraan = $bio['kewarganegaraan'] ?? null;
        $mahasiswa->jalan = $bio['jalan'] ?? null;
        $mahasiswa->dusun = $bio['dusun'] ?? null;
        $mahasiswa->rt = $bio['rt'] ?? null;
        $mahasiswa->rw = $bio['rw'] ?? null;
        $mahasiswa->kelurahan = $bio['kelurahan'] ?? null;
        $mahasiswa->kode_pos = $bio['kode_pos'] ?? null;
        $mahasiswa->id_wilayah = $bio['id_wilayah'] ?? null;
        $mahasiswa->nama_wilayah = $bio['nama_wilayah'] ?? null;
        $mahasiswa->id_jenis_tinggal = $bio['id_jenis_tinggal'] ?? null;
        $mahasiswa->nama_jenis_tinggal = $bio['nama_jenis_tinggal'] ?? null;
        $mahasiswa->id_alat_transportasi = $bio['id_alat_transportasi'] ?? null;
        $mahasiswa->nama_alat_transportasi = $bio['nama_alat_transportasi'] ?? null;
        $mahasiswa->telepon = $bio['telepon'] ?? null;
        $mahasiswa->handphone = $bio['handphone'] ?? null;
        $mahasiswa->email = $bio['email'] ?? null;
        
        $mahasiswa->nik_ayah = $bio['nik_ayah'] ?? null;
        $mahasiswa->nama_ayah = $bio['nama_ayah'] ?? null;
        $mahasiswa->tanggal_lahir_ayah = $this->parseDate($bio['tanggal_lahir_ayah'] ?? null);
        $mahasiswa->id_pendidikan_ayah = $bio['id_pendidikan_ayah'] ?? null;
        $mahasiswa->nama_pendidikan_ayah = $bio['nama_pendidikan_ayah'] ?? null;
        $mahasiswa->id_pekerjaan_ayah = $bio['id_pekerjaan_ayah'] ?? null;
        $mahasiswa->nama_pekerjaan_ayah = $bio['nama_pekerjaan_ayah'] ?? null;
        $mahasiswa->id_penghasilan_ayah = $bio['id_penghasilan_ayah'] ?? null;
        $mahasiswa->nama_penghasilan_ayah = $bio['nama_penghasilan_ayah'] ?? null;
        
        $mahasiswa->nik_ibu = $bio['nik_ibu'] ?? null;
        $mahasiswa->nama_ibu = $bio['nama_ibu_kandung'] ?? null;
        $mahasiswa->tanggal_lahir_ibu = $this->parseDate($bio['tanggal_lahir_ibu'] ?? null);
        $mahasiswa->id_pendidikan_ibu = $bio['id_pendidikan_ibu'] ?? null;
        $mahasiswa->nama_pendidikan_ibu = $bio['nama_pendidikan_ibu'] ?? null;
        $mahasiswa->id_pekerjaan_ibu = $bio['id_pekerjaan_ibu'] ?? null;
        $mahasiswa->nama_pekerjaan_ibu = $bio['nama_pekerjaan_ibu'] ?? null;
        $mahasiswa->id_penghasilan_ibu = $bio['id_penghasilan_ibu'] ?? null;
        $mahasiswa->nama_penghasilan_ibu = $bio['nama_penghasilan_ibu'] ?? null;
        
        $mahasiswa->nama_wali = $bio['nama_wali'] ?? null;
        $mahasiswa->tanggal_lahir_wali = $this->parseDate($bio['tanggal_lahir_wali'] ?? null);
        $mahasiswa->id_pendidikan_wali = $bio['id_pendidikan_wali'] ?? null;
        $mahasiswa->nama_pendidikan_wali = $bio['nama_pendidikan_wali'] ?? null;
        $mahasiswa->id_pekerjaan_wali = $bio['id_pekerjaan_wali'] ?? null;
        $mahasiswa->nama_pekerjaan_wali = $bio['nama_pekerjaan_wali'] ?? null;
        $mahasiswa->id_penghasilan_wali = $bio['id_penghasilan_wali'] ?? null;
        $mahasiswa->nama_penghasilan_wali = $bio['nama_penghasilan_wali'] ?? null;
        
        $mahasiswa->id_kebutuhan_khusus_mahasiswa = $bio['id_kebutuhan_khusus_mahasiswa'] ?? null;
        $mahasiswa->nama_kebutuhan_khusus_mahasiswa = $bio['nama_kebutuhan_khusus_mahasiswa'] ?? null;
        $mahasiswa->id_kebutuhan_khusus_ayah = $bio['id_kebutuhan_khusus_ayah'] ?? null;
        $mahasiswa->nama_kebutuhan_khusus_ayah = $bio['nama_kebutuhan_khusus_ayah'] ?? null;
        $mahasiswa->id_kebutuhan_khusus_ibu = $bio['id_kebutuhan_khusus_ibu'] ?? null;
        $mahasiswa->nama_kebutuhan_khusus_ibu = $bio['nama_kebutuhan_khusus_ibu'] ?? null;
        
        $mahasiswa->save();
    }


}