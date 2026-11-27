<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $doc_code
 * @property string $judul
 * @property string|null $keterangan
 * @property string $nama_file
 * @property string $path_file
 * @property int $file_size
 * @property string $mime_type
 * @property int|null $jumlah_halaman
 * @property int $versi
 * @property string $status
 * @property int $uploaded_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'doc_code',
        'judul',
        'keterangan',
        'nama_file',
        'path_file',
        'file_size',
        'mime_type',
        'jumlah_halaman',
        'versi',
        'status',
        'uploaded_by',
    ];

    /**
     * Status yang tersedia untuk dokumen.
     */
    public const STATUS_MENUNGGU = 'menunggu_pemeriksaan';

    public const STATUS_DIPERIKSA = 'sedang_diperiksa';

    public const STATUS_PERBAIKAN = 'perlu_perbaikan';

    public const STATUS_SELESAI = 'selesai';

    /**
     * User yang mengupload dokumen ini.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Semua versi dokumen ini.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('versi');
    }

    /**
     * Versi terbaru/aktif.
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class)->latestOfMany('versi');
    }

    /**
     * Generate kode dokumen unik.
     */
    public static function generateDocCode(): string
    {
        $year = now()->year;
        $lastDoc = static::whereYear('created_at', $year)
            ->orderByDesc('id')
            ->first();

        $nextNumber = $lastDoc
            ? ((int) substr($lastDoc->doc_code, -3)) + 1
            : 1;

        return sprintf('DOC-%d-%03d', $year, $nextNumber);
    }

    /**
     * Format ukuran file menjadi human-readable.
     */
    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / (1024 * 1024), 1).' MB';
    }

    /**
     * Label status yang readable untuk frontend.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu Pemeriksaan',
            self::STATUS_DIPERIKSA => 'Sedang Diperiksa',
            self::STATUS_PERBAIKAN => 'Perlu Perbaikan',
            self::STATUS_SELESAI => 'Selesai',
            default => $this->status,
        };
    }
}
