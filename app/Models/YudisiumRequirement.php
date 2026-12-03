<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YudisiumRequirement extends Model
{
    use HasFactory;

    public const DEFAULT_ALLOWED_FILE_TYPES = ['pdf', 'jpg', 'jpeg', 'png'];
    public const DEFAULT_MAX_FILE_SIZE = 2048; // in KB (2 MB)
    public const DISALLOWED_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'exe', 'bat', 'cmd', 'com', 'msi', 'sh', 'bash',
        'js', 'mjs', 'vbs', 'vbe', 'wsf', 'hta', 'html', 'htm', 'svg',
    ];

    protected $table = 'yudisium_requirements';

    protected $fillable = [
        'program_studi_id',
        'nama_syarat',
        'deskripsi',
        'is_upload_required',
        'allowed_file_types',
        'max_file_size',
        'is_active',
    ];

    protected $casts = [
        'is_upload_required' => 'boolean',
        'allowed_file_types' => 'array',
        'max_file_size' => 'integer',
        'is_active' => 'boolean',
    ];

    public function programStudi()
    {
        return $this->belongsTo(ProgramStudi::class, 'program_studi_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Normalize an array of file extensions (lowercase, without leading dot, unique).
     *
     * @param  array<int, string>|null  $types
     * @return array<int, string>
     */
    public static function normalizeFileTypes(?array $types): array
    {
        if (empty($types)) {
            return [];
        }

        $normalized = array_map(function ($ext) {
            return strtolower(ltrim(trim((string) $ext), '.'));
        }, $types);

        $filtered = array_filter($normalized, fn ($ext) => $ext !== '');

        return array_values(array_unique($filtered));
    }

    /**
     * Get the effective allowed file extensions for this requirement.
     *
     * @return array<int, string>
     */
    public function getEffectiveAllowedFileTypes(): array
    {
        $types = self::normalizeFileTypes($this->allowed_file_types);

        return !empty($types) ? $types : self::DEFAULT_ALLOWED_FILE_TYPES;
    }

    /**
     * Get the effective max file size in kilobytes.
     */
    public function getEffectiveMaxFileSize(): int
    {
        return ($this->max_file_size && $this->max_file_size > 0)
            ? (int) $this->max_file_size
            : self::DEFAULT_MAX_FILE_SIZE;
    }

    /**
     * Get the HTML input accept attribute value (e.g., ".pdf,.jpg,.png").
     */
    public function getAcceptAttribute(): string
    {
        return implode(',', array_map(fn ($ext) => '.' . $ext, $this->getEffectiveAllowedFileTypes()));
    }

    /**
     * Get human-readable list of allowed file types (e.g., "PDF, JPG, PNG").
     */
    public function getFormattedAllowedFileTypes(): string
    {
        return strtoupper(implode(', ', $this->getEffectiveAllowedFileTypes()));
    }

    /**
     * Get human-readable max file size (e.g., "2 MB" or "500 KB").
     */
    public function getFormattedMaxFileSize(): string
    {
        $kb = $this->getEffectiveMaxFileSize();

        if ($kb >= 1024) {
            $mb = round($kb / 1024, 1);
            return (fmod($mb, 1.0) === 0.0 ? (int) $mb : $mb) . ' MB';
        }

        return $kb . ' KB';
    }
}
