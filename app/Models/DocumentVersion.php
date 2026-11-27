<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $document_id
 * @property int $versi
 * @property string $nama_file
 * @property string $path_file
 * @property int $file_size
 * @property string $mime_type
 * @property string|null $file_hash
 * @property int|null $jumlah_halaman
 * @property string|null $keterangan
 * @property string $status
 * @property string $preprocessing_status
 * @property int $preprocessing_progress
 * @property string|null $preprocessing_stage
 * @property string|null $preprocessing_error
 * @property \Illuminate\Support\Carbon|null $preprocessing_started_at
 * @property \Illuminate\Support\Carbon|null $preprocessing_completed_at
 * @property string|null $processor_version
 * @property string|null $structure_version
 * @property bool $cancel_requested
 * @property string|null $catatan_reviewer
 * @property int $uploaded_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class DocumentVersion extends Model
{
    use HasFactory;

    public const PREPROCESS_PENDING = 'pending';
    public const PREPROCESS_PROCESSING = 'processing';
    public const PREPROCESS_READY = 'ready';
    public const PREPROCESS_FAILED = 'failed';
    public const PREPROCESS_CANCELLED = 'cancelled';

    protected $fillable = [
        'document_id',
        'versi',
        'nama_file',
        'path_file',
        'file_size',
        'mime_type',
        'file_hash',
        'jumlah_halaman',
        'keterangan',
        'status',
        'catatan_reviewer',
        'uploaded_by',
        'reviewed_by',
        'preprocessing_status',
        'preprocessing_progress',
        'preprocessing_stage',
        'preprocessing_error',
        'preprocessing_started_at',
        'preprocessing_completed_at',
        'processor_version',
        'structure_version',
        'cancel_requested',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'file_size' => 'integer',
            'jumlah_halaman' => 'integer',
            'preprocessing_progress' => 'integer',
            'preprocessing_started_at' => 'datetime',
            'preprocessing_completed_at' => 'datetime',
            'cancel_requested' => 'boolean',
        ];
    }

    /**
     * Apakah dokumen sudah selesai melalui tahap preprocessing dan siap diinspeksi.
     */
    public function isPreprocessed(): bool
    {
        return $this->preprocessing_status === self::PREPROCESS_READY;
    }

    /**
     * Apakah dokumen saat ini sedang dalam proses background preprocessing.
     */
    public function isPreprocessing(): bool
    {
        return $this->preprocessing_status === self::PREPROCESS_PROCESSING;
    }

    /**
     * Apakah dokumen diizinkan untuk memulai pemeriksaan kepatuhan (Inspection Job).
     */
    public function canInspect(): bool
    {
        return $this->preprocessing_status === self::PREPROCESS_READY;
    }

    /**
     * Dokumen induk.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * User yang mengupload versi ini.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * User / Petugas yang memeriksa versi dokumen ini.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Riwayat proses pemeriksaan (inspection runs) untuk versi ini.
     */
    public function inspectionRuns(): HasMany
    {
        return $this->hasMany(InspectionRun::class, 'document_version_id');
    }

    /**
     * Dapatkan nama reviewer pemeriksa versi ini (dengan fallback ke InspectionRun).
     */
    public function getReviewerNameAttribute(): ?string
    {
        if ($this->relationLoaded('reviewer') && $this->reviewer) {
            return $this->reviewer->name;
        }

        if ($this->reviewed_by && $this->reviewer) {
            return $this->reviewer->name;
        }

        if ($this->relationLoaded('inspectionRuns')) {
            $run = $this->inspectionRuns->whereNotNull('user_id')->sortByDesc('id')->first();
            if ($run && $run->relationLoaded('user') && $run->user) {
                return $run->user->name;
            }
        }

        return null;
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
     * Label status readable.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu_pemeriksaan' => 'Menunggu Pemeriksaan',
            'sedang_diperiksa' => 'Sedang Diperiksa',
            'perlu_perbaikan' => 'Perlu Perbaikan',
            'selesai' => 'Selesai',
            default => $this->status,
        };
    }

    /**
     * Hasil pemeriksaan untuk versi ini.
     */
    public function inspectionResults(): HasMany
    {
        return $this->hasMany(InspectionResult::class);
    }
}
