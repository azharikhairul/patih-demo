<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Status eksekusi background satu proses pemeriksaan dokumen.
 *
 * @property int $id
 * @property int $document_id
 * @property int $document_version_id
 * @property int|null $user_id
 * @property string $status
 * @property int $progress
 * @property string|null $current_stage
 * @property int $pages_processed
 * @property int $total_pages
 * @property int|null $findings_count
 * @property bool $cancel_requested
 * @property string|null $error_message
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $heartbeat_at
 */
class InspectionRun extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_WAITING_FOR_KEY = 'waiting_for_key';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    /** Status yang menandakan run masih aktif (belum final). */
    public const ACTIVE_STATUSES = [
        self::STATUS_QUEUED,
        self::STATUS_PROCESSING,
        self::STATUS_WAITING_FOR_KEY,
    ];

    protected $fillable = [
        'document_id',
        'document_version_id',
        'user_id',
        'status',
        'progress',
        'current_stage',
        'pages_processed',
        'total_pages',
        'findings_count',
        'cancel_requested',
        'error_message',
        'started_at',
        'completed_at',
        'heartbeat_at',
    ];

    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'pages_processed' => 'integer',
            'total_pages' => 'integer',
            'findings_count' => 'integer',
            'cancel_requested' => 'boolean',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'heartbeat_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        if ($this->cancel_requested || $this->status === self::STATUS_CANCELLED) {
            return false;
        }

        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isFinished(): bool
    {
        return !$this->isActive();
    }

    /**
     * Baca ulang flag cancel langsung dari DB (dipakai worker pada titik aman).
     */
    public function freshCancelRequested(): bool
    {
        $fresh = static::query()->whereKey($this->id)->select(['cancel_requested', 'status'])->first();
        if (!$fresh) {
            return false;
        }

        return (bool) $fresh->cancel_requested || $fresh->status === self::STATUS_CANCELLED;
    }

    /**
     * Pesan error yang aman untuk ditampilkan kepada pengguna (tanpa SQL/stack trace/API key).
     */
    public function getSanitizedErrorMessage(): ?string
    {
        if (empty($this->error_message)) {
            return null;
        }

        $msg = $this->error_message;

        if (str_contains($msg, 'SQLSTATE[22001]') || str_contains($msg, 'Data too long for column')) {
            return 'Gagal menyimpan hasil evaluasi: terdapat panjang atribut aturan yang melebihi batas sistem basis data.';
        }

        if (str_contains($msg, 'SQLSTATE') || str_contains($msg, 'Connection: mysql') || str_contains($msg, 'insert into')) {
            return 'Terjadi kesalahan sistem saat menyimpan hasil evaluasi ke basis data.';
        }

        // Masking key/token jika ada
        $msg = preg_replace('/(key|token|secret)[=:]\s*([a-zA-Z0-9_\-]+)/i', '$1=***', $msg);

        return $msg;
    }

    /**
     * Payload ringkas untuk endpoint polling status (Hanya membaca database).
     */
    public function toStatusPayload(): array
    {
        return [
            'inspection_id' => $this->id,
            'document_id' => $this->document_id,
            'document_version_id' => $this->document_version_id,
            'status' => $this->status,
            'progress' => (int) $this->progress,
            'current_stage' => $this->current_stage,
            'pages_processed' => (int) $this->pages_processed,
            'total_pages' => (int) $this->total_pages,
            'findings_count' => $this->findings_count,
            'cancel_requested' => (bool) $this->cancel_requested,
            'error_message' => $this->getSanitizedErrorMessage(),
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'is_active' => $this->isActive(),
        ];
    }
}
