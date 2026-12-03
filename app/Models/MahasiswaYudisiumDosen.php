<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahasiswaYudisiumDosen extends Model
{
    use HasFactory;

    protected $table = 'mahasiswa_yudisium_dosens';

    protected $fillable = [
        'mahasiswa_yudisium_id',
        'peran',
        'urutan',
        'tipe',
        'dosen_id',
        'nama_eksternal',
        'gelar_eksternal',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function yudisium(): BelongsTo
    {
        return $this->belongsTo(MahasiswaYudisium::class, 'mahasiswa_yudisium_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->tipe === 'internal') {
            return $this->dosen?->nama_lengkap ?? '-';
        }

        $nama = trim((string) $this->nama_eksternal);
        $gelar = trim((string) $this->gelar_eksternal);

        if ($nama === '') {
            return '-';
        }

        return $gelar !== '' ? "{$nama}, {$gelar}" : $nama;
    }
}
