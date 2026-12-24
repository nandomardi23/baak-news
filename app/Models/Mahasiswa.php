<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property Carbon|null $tanggal_lahir
 */
class Mahasiswa extends Model
{
    use HasFactory;

    public const JENIS_DAFTAR_OPTIONS = [
        '1' => 'Peserta didik baru',
        '2' => 'Pindahan',
        '14' => 'RPL Perolehan SKS',
        '15' => 'RPL Transfer SKS',
        '16' => 'Alih Jenjang',
    ];

    protected $table = 'mahasiswa';

    protected $fillable = [
        'id_mahasiswa',
        'nim',
        'nama',
        'nama_mahasiswa', // Added for consistency with sync service
        'tempat_lahir',
        'id_agama',
        'nama_agama',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'jalan',
        'dusun',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'kota_kabupaten',
        'provinsi',
        'kode_pos',
        'id_wilayah',
        'nama_wilayah',
        'id_jenis_tinggal',
        'nama_jenis_tinggal',
        'id_alat_transportasi',
        'nama_alat_transportasi',
        'telepon',
        'no_hp',
        'handphone',
        'email',
        'nik',
        'nisn',
        'npwp',
        'kewarganegaraan',
        'nik_ayah',
        'nama_ayah',
        'tanggal_lahir_ayah',
        'id_pendidikan_ayah',
        'nama_pendidikan_ayah',
        'id_pekerjaan_ayah',
        'nama_pekerjaan_ayah',
        'id_penghasilan_ayah',
        'nama_penghasilan_ayah',
        'nik_ibu',
        'nama_ibu',
        'tanggal_lahir_ibu',
        'id_pendidikan_ibu',
        'nama_pendidikan_ibu',
        'id_pekerjaan_ibu',
        'nama_pekerjaan_ibu',
        'id_penghasilan_ibu',
        'nama_penghasilan_ibu',
        'nama_wali',
        'tanggal_lahir_wali',
        'id_pendidikan_wali',
        'nama_pendidikan_wali',
        'id_pekerjaan_wali',
        'nama_pekerjaan_wali',
        'id_penghasilan_wali',
        'nama_penghasilan_wali',
        'id_kebutuhan_khusus_mahasiswa',
        'nama_kebutuhan_khusus_mahasiswa',
        'id_kebutuhan_khusus_ayah',
        'nama_kebutuhan_khusus_ayah',
        'id_kebutuhan_khusus_ibu',
        'nama_kebutuhan_khusus_ibu',
        'program_studi_id',
        'id_prodi',
        'angkatan',
        'id_periode',
        'id_jenis_daftar',
        'nama_jenis_daftar',
        'nama_jalur_daftar',
        'status_mahasiswa',
        'id_status_mahasiswa',
        'nama_status_mahasiswa',
        'id_registrasi_mahasiswa',
        'keterangan_keluar',
        'tanggal_keluar',
        'id_periode_keluar',
        'nomor_sk_yudisium',
        'tanggal_sk_yudisium',
        'nomor_ijazah',
        'ipk',
        'ips',
        'sks_tempuh',
        'sks_total',
        'sks_diakui',
        'dosen_wali_id',
        'alamat_ortu',
        'rt_ortu',
        'rw_ortu',
        'kelurahan_ortu',
        'kecamatan_ortu',
        'kota_kabupaten_ortu',
        'provinsi_ortu',
        'pekerjaan_ayah',
        'pekerjaan_ibu',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'ipk' => 'decimal:2',
        'sks_tempuh' => 'integer',
        'sks_diakui' => 'integer',
    ];

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_wali_id');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function suratPengajuan(): HasMany
    {
        return $this->hasMany(SuratPengajuan::class, 'mahasiswa_id');
    }

    public function yudisiumChecklists(): HasMany
    {
        return $this->hasMany(MahasiswaYudisiumChecklist::class, 'mahasiswa_id');
    }

    public function yudisiums(): HasMany
    {
        return $this->hasMany(MahasiswaYudisium::class, 'mahasiswa_id');
    }

    public function latestYudisium(): HasOne
    {
        return $this->hasOne(MahasiswaYudisium::class, 'mahasiswa_id')->latestOfMany('id');
    }

    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class, 'mahasiswa_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'mahasiswa_id');
    }

    public function aktivitasKuliah(): HasMany
    {
        return $this->hasMany(AktivitasKuliah::class, 'id_registrasi_mahasiswa', 'id_registrasi_mahasiswa');
    }

    public function riwayatPendidikan(): HasOne
    {
        return $this->hasOne(RiwayatPendidikanMahasiswa::class, 'id_registrasi_mahasiswa', 'id_registrasi_mahasiswa');
    }

    /**
     * Human-readable enrollment / study category (e.g. "Reguler", "RPL Perolehan SKS", "Pindahan").
     */
    public function getJenisPerkuliahanLabelAttribute(): ?string
    {
        $nama = $this->nama_jenis_daftar;
        $id = $this->id_jenis_daftar;

        if (empty($nama) && $this->relationLoaded('riwayatPendidikan')) {
            $nama = $this->riwayatPendidikan?->nama_jenis_daftar;
            $id = $id ?? $this->riwayatPendidikan?->id_jenis_daftar;
        }

        if (empty($nama)) {
            return $id === '1' ? 'Reguler' : ($id ? (self::JENIS_DAFTAR_OPTIONS[$id] ?? null) : null);
        }

        if (strtolower(trim($nama)) === 'peserta didik baru') {
            return 'Reguler';
        }

        return $nama;
    }

    public function getEffectiveSksDiakuiAttribute(): int
    {
        if ($this->sks_diakui !== null) {
            return (int) $this->sks_diakui;
        }

        if ($this->relationLoaded('riwayatPendidikan')) {
            return (int) ($this->riwayatPendidikan?->sks_diakui ?? 0);
        }

        return 0;
    }

    /**
     * Helper to format text to title case reliably
     */
    private function formatTitleCase(?string $str): string
    {
        if (!$str) return '';
        return ucwords(strtolower(trim($str)));
    }

    /**
     * Get formatted alamat lengkap
     */
    public function getAlamatLengkapAttribute(): string
    {
        $parts = [];
        if ($this->alamat)
            $parts[] = $this->alamat; // Preserve original casing for street addresses, form already title cases
        if ($this->rt && $this->rw)
            $parts[] = "RT {$this->rt} RW {$this->rw}";
        if ($this->kelurahan)
            $parts[] = "Kel. " . $this->formatTitleCase($this->kelurahan);
        if ($this->kecamatan)
            $parts[] = "Kec. " . $this->formatTitleCase($this->kecamatan);
        if ($this->kota_kabupaten)
            $parts[] = $this->formatTitleCase($this->kota_kabupaten);
        if ($this->provinsi)
            $parts[] = "Prov. " . $this->formatTitleCase($this->provinsi);
        if ($this->kode_pos)
            $parts[] = $this->kode_pos;
        return implode(', ', array_filter($parts));
    }

    /**
     * Get formatted alamat ortu lengkap
     */
    public function getAlamatOrtuLengkapAttribute(): string
    {
        $parts = [];
        if ($this->alamat_ortu)
            $parts[] = $this->alamat_ortu;
        if ($this->rt_ortu && $this->rw_ortu)
            $parts[] = "RT {$this->rt_ortu} RW {$this->rw_ortu}";
        if ($this->kelurahan_ortu)
            $parts[] = "Kel. " . $this->formatTitleCase($this->kelurahan_ortu);
        if ($this->kecamatan_ortu)
            $parts[] = "Kec. " . $this->formatTitleCase($this->kecamatan_ortu);
        if ($this->kota_kabupaten_ortu)
            $parts[] = $this->formatTitleCase($this->kota_kabupaten_ortu);
        if ($this->provinsi_ortu)
            $parts[] = "Prov. " . $this->formatTitleCase($this->provinsi_ortu);
        return implode(', ', array_filter($parts));
    }

    /**
     * Get tempat tanggal lahir
     */
    public function getTtlAttribute(): string
    {
        if ($this->tempat_lahir && $this->tanggal_lahir) {
            $months = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];
            $monthName = $months[$this->tanggal_lahir->format('n')] ?? $this->tanggal_lahir->format('F');
            return $this->tempat_lahir . ', ' . $this->tanggal_lahir->format('d') . ' ' . $monthName . ' ' . $this->tanggal_lahir->format('Y');
        }
        return '-';
    }

    public function scopeActive($query)
    {
        // Include all statuses that are allowed to request letters/documents
        // A=Aktif, L/1/3=Lulus, C/2=Cuti, N/6=Non-Aktif, U=Menunggu Ujian
        return $query->whereIn('status_mahasiswa', [
            'Aktif',
            'A',
            'aktif',
            'L',
            '1',
            '3',
            'lulus',
            'C',
            '2',
            'cuti',
            'N',
            '6',
            'non-aktif',
            'U',
            'menunggu ujian'
        ]);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nama', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%");
        });
    }

    /**
     * Get human readable status
     */
    public function getStatusTextAttribute(): string
    {
        $status = strtoupper((string) $this->status_mahasiswa);

        // Map of standard PDDIKTI codes (both letters and numbers and full words)
        $map = [
            'A' => 'Aktif',
            'AKTIF' => 'Aktif',
            'C' => 'Cuti',
            'CUTI' => 'Cuti',
            'D' => 'Drop Out',
            'K' => 'Keluar',
            'L' => 'Lulus',
            'LULUS' => 'Lulus',
            'N' => 'Non-Aktif',
            'NON-AKTIF' => 'Non-Aktif',
            'NON AKTIF' => 'Non-Aktif',
            'G' => 'Sedang Double Degree',
            'U' => 'Menunggu Ujian',
            '1' => 'Lulus',
            '2' => 'Cuti',
            '3' => 'Lulus',
            '4' => 'Drop Out',
            '5' => 'Keluar',
            '6' => 'Non-Aktif',
            '7' => 'Sedang Double Degree',
            'M' => 'Meninggal Dunia',
        ];

        return $map[$status] ?? ucfirst(strtolower($status));
    }
}
