<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MahasiswaYudisium extends Model
{
    use HasFactory;

    public const JENIS_TUGAS_AKHIR = ['Skripsi', 'KTI', 'KIAN'];

    protected $table = 'mahasiswa_yudisiums';

    protected $fillable = [
        'mahasiswa_id',
        'tahun_akademik_id',
        'jenis_tugas_akhir',
        'judul_id',
        'judul_en',
        'status',
        'catatan',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class, 'tahun_akademik_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function dosens(): HasMany
    {
        return $this->hasMany(MahasiswaYudisiumDosen::class, 'mahasiswa_yudisium_id')->orderBy('urutan');
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(MahasiswaYudisiumDosen::class, 'mahasiswa_yudisium_id')
            ->where('peran', 'pembimbing')
            ->orderBy('urutan');
    }

    public function penguji(): HasMany
    {
        return $this->hasMany(MahasiswaYudisiumDosen::class, 'mahasiswa_yudisium_id')
            ->where('peran', 'penguji')
            ->orderBy('urutan');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(MahasiswaYudisiumChecklist::class, 'mahasiswa_yudisium_id');
    }

    public static function inferJenisTugasAkhir(?string $jenjang): string
    {
        return match (strtoupper(trim((string) $jenjang))) {
            'D3' => 'KTI',
            'PROFESI' => 'KIAN',
            default => 'Skripsi',
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Validasi',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => 'Tidak Diketahui',
        };
    }
}
