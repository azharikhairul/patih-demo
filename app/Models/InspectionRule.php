<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class InspectionRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inspection_rules';

    // Konstanta Sumber Aturan (Provenance)
    public const SOURCE_PEDOMAN_BPS = 'pedoman_bps';
    public const SOURCE_ARAHAN_PUSAT = 'arahan_pusat';
    public const SOURCE_INTERNAL_PROVINSI = 'internal_provinsi';
    public const SOURCE_LAINNYA = 'lainnya';

    public const VALID_SOURCES = [
        self::SOURCE_PEDOMAN_BPS,
        self::SOURCE_ARAHAN_PUSAT,
        self::SOURCE_INTERNAL_PROVINSI,
        self::SOURCE_LAINNYA,
    ];

    // Konstanta Tipe Pemeriksaan AI (Hanya Teks dan Visual)
    public const TYPE_TEXT = 'text';
    public const TYPE_VISUAL = 'visual';

    public const VALID_INSPECTION_TYPES = [
        self::TYPE_TEXT,
        self::TYPE_VISUAL,
    ];

    // Konstanta Tingkat Kepentingan / Severity
    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_ERROR = 'error';
    public const SEVERITY_CRITICAL = 'critical';

    public const VALID_SEVERITIES = [
        self::SEVERITY_INFO,
        self::SEVERITY_WARNING,
        self::SEVERITY_ERROR,
        self::SEVERITY_CRITICAL,
    ];

    // Konstanta Siklus Status Aturan
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public const VALID_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'rule_code',
        'module_id',
        'title',
        'description',
        'category',
        'rule_detail',
        'ketentuan_standard',
        'instruction',
        'instruction_data',
        'source',
        'source_reference',
        'inspection_type',
        'evidence_type',
        'evaluation_domain',
        'evaluation_mode',
        'evaluation_type',
        'scope',
        'severity',
        'applicable_page_types',
        'applicable_objects',
        'active',
        'status',
        'version',
        'has_evaluator',
        'is_custom',
        'created_by',
        'updated_by',
        'order',
    ];

    protected $attributes = [
        'category' => 'Format & Redaksi',
        'evidence_type' => 'general',
        'evaluation_domain' => 'general',
        'evaluation_mode' => 'text',
        'evaluation_type' => 'structure',
        'scope' => 'document',
        'severity' => self::SEVERITY_WARNING,
        'status' => self::STATUS_PUBLISHED,
        'version' => 1,
        'is_custom' => true,
        'active' => true,
        'has_evaluator' => false,
        'order' => 1,
    ];

    protected $casts = [
        'active' => 'boolean',
        'has_evaluator' => 'boolean',
        'is_custom' => 'boolean',
        'applicable_page_types' => 'array',
        'applicable_objects' => 'array',
        'instruction_data' => 'array',
        'version' => 'integer',
        'order' => 'integer',
    ];

    /**
     * Booted model: Otomatis rekam versi 1 ketika aturan baru dibuat.
     */
    protected static function booted(): void
    {
        static::created(function (InspectionRule $rule) {
            if (!$rule->versions()->where('version', $rule->version)->exists()) {
                $rule->recordSnapshot('Pembuatan aturan awal (Versi ' . $rule->version . ')', $rule->created_by);
            }
        });
    }

    /**
     * Relasi ke modul pemeriksaan (opsional untuk aturan custom).
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(InspectionModule::class, 'module_id', 'id');
    }

    /**
     * Relasi ke seluruh riwayat versi aturan.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(InspectionRuleVersion::class, 'inspection_rule_id', 'id')->orderBy('version', 'desc');
    }

    /**
     * Relasi ke versi aturan terbaru.
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(InspectionRuleVersion::class, 'inspection_rule_id', 'id')->latestOfMany('version');
    }

    /**
     * Relasi ke pengguna yang membuat aturan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke pengguna yang terakhir memperbarui aturan.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    /**
     * Rekam snapshot versi saat ini ke tabel histori inspection_rule_versions.
     */
    public function recordSnapshot(?string $changeReason = null, ?int $userId = null): InspectionRuleVersion
    {
        $snapshot = $this->fresh()?->toArray() ?? $this->toArray();

        return InspectionRuleVersion::create([
            'inspection_rule_id' => $this->id,
            'version' => $this->version ?? 1,
            'rule_code' => $this->rule_code,
            'title' => $this->title,
            'description' => $this->description ?? $this->rule_detail,
            'instruction' => $this->instruction ?? $this->ketentuan_standard,
            'instruction_data' => $this->instruction_data,
            'source' => $this->source ?? self::SOURCE_PEDOMAN_BPS,
            'source_reference' => $this->source_reference,
            'inspection_type' => $this->inspection_type ?? self::TYPE_TEXT,
            'scope' => $this->scope ?? 'document',
            'category' => $this->category,
            'severity' => $this->severity ?? self::SEVERITY_WARNING,
            'status' => $this->status ?? self::STATUS_PUBLISHED,
            'is_active' => (bool) $this->active,
            'snapshot' => $snapshot,
            'change_reason' => $changeReason ?: "Pembaruan versi {$this->version}",
            'created_by' => $userId ?? $this->updated_by ?? $this->created_by,
            'created_at' => now(),
        ]);
    }

    /**
     * Simpan pembaruan aturan dengan menaikkan nomor versi dan menyimpan histori snapshot baru.
     */
    public function saveNewVersion(array $attributes, ?string $changeReason = null, ?int $userId = null): InspectionRuleVersion
    {
        $newVersion = ($this->version ?? 1) + 1;

        $attributes['version'] = $newVersion;
        $attributes['updated_by'] = $userId;

        // Sinkronkan inspection_type dengan evaluation_mode jika salah satu diisi
        if (isset($attributes['inspection_type']) && !isset($attributes['evaluation_mode'])) {
            $attributes['evaluation_mode'] = match ($attributes['inspection_type']) {
                self::TYPE_VISUAL => 'vision',
                default => 'text',
            };
        }

        $this->fill($attributes);
        $this->save();

        return $this->recordSnapshot($changeReason ?: "Revisi aturan menjadi Versi {$newVersion}", $userId);
    }

    /**
     * Dapatkan format instruksi terstruktur lengkap dengan default fallback yang aman.
     */
    public function getStructuredInstruction(): array
    {
        $data = $this->instruction_data ?: [];

        return [
            'what_to_check' => $data['what_to_check'] ?? $this->title,
            'criteria' => $data['criteria'] ?? ($this->ketentuan_standard ?: $this->rule_detail),
            'target_scope' => $data['target_scope'] ?? $this->scope,
            'condition_compliant' => $data['condition_compliant'] ?? 'Memenuhi ketentuan yang ditetapkan.',
            'condition_non_compliant' => $data['condition_non_compliant'] ?? 'Tidak memenuhi ketentuan standar.',
            'condition_verification' => $data['condition_verification'] ?? 'Memerlukan verifikasi manual oleh petugas pemeriksa.',
            'evidence_required' => $data['evidence_required'] ?? ($this->evidence_type ?: 'Kutipan teks atau tangkapan visual terkait.'),
            'recommendation_template' => $data['recommendation_template'] ?? 'Lakukan perbaikan sesuai standar yang ditentukan.',
            'visual_aspects' => $data['visual_aspects'] ?? null,
            'text_aspects' => $data['text_aspects'] ?? null,
        ];
    }

    /**
     * Kompilasi instruksi terstruktur dan bebas menjadi narasi prompt AI yang komprehensif.
     */
    public function compileInstructionPrompt(): string
    {
        $lines = [];
        $lines[] = "Tugas: Periksa kepatuhan aturan '{$this->title}' [{$this->rule_code}].";

        if (!empty($this->description)) {
            $lines[] = "Deskripsi: " . trim($this->description);
        }

        $sourceLabel = match ($this->source) {
            self::SOURCE_PEDOMAN_BPS => 'Pedoman BPS',
            self::SOURCE_ARAHAN_PUSAT => 'Arahan Kantor Pusat',
            self::SOURCE_INTERNAL_PROVINSI => 'Ketentuan Internal BPS Provinsi',
            self::SOURCE_LAINNYA => 'Lainnya',
            default => $this->source ?: 'Pedoman BPS',
        };
        $lines[] = "Sumber Aturan: {$sourceLabel}" . (!empty($this->source_reference) ? " (Referensi: {$this->source_reference})" : "");
        $lines[] = "Jenis Pemeriksaan: " . ($this->inspection_type ?: self::TYPE_TEXT);
        $lines[] = "Ruang Lingkup: " . ($this->scope ?: 'document');
        $lines[] = "Tingkat Kepentingan: " . ($this->severity ?: self::SEVERITY_WARNING);

        // Jika terdapat instruksi bebas admin
        if (!empty($this->instruction)) {
            $lines[] = "Instruksi Pemeriksaan:\n" . trim($this->instruction);
        }

        // Kriteria terstruktur (digunakan jika ada kriteria spesifik atau jika instruksi bebas belum diisi)
        $hasCustomCriteria = !empty($this->instruction_data['criteria'])
            || !empty($this->instruction_data['condition_compliant'])
            || !empty($this->instruction_data['condition_non_compliant'])
            || !empty($this->instruction_data['what_to_check']);

        if ($hasCustomCriteria || empty($this->instruction)) {
            $s = $this->getStructuredInstruction();
            $lines[] = "Kriteria Penilaian: {$s['criteria']}";
            $lines[] = "Sasaran Dokumen: {$s['target_scope']}";
            $lines[] = "Kondisi Sesuai: {$s['condition_compliant']}";
            $lines[] = "Kondisi Tidak Sesuai: {$s['condition_non_compliant']}";
            $lines[] = "Kondisi Verifikasi: {$s['condition_verification']}";
            $lines[] = "Bukti Diperlukan: {$s['evidence_required']}";
            $lines[] = "Rekomendasi Perbaikan: {$s['recommendation_template']}";

            if (!empty($s['visual_aspects'])) {
                $lines[] = "Aspek Visual: {$s['visual_aspects']}";
            }
            if (!empty($s['text_aspects'])) {
                $lines[] = "Aspek Teks: {$s['text_aspects']}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Arsipkan aturan (nonaktifkan, ubah status menjadi archived, dan soft-delete).
     */
    public function archive(?string $reason = null, ?int $userId = null): bool
    {
        $this->update([
            'status' => self::STATUS_ARCHIVED,
            'active' => false,
            'updated_by' => $userId,
        ]);

        $this->recordSnapshot($reason ?: 'Aturan diarsipkan oleh admin', $userId);
        $this->delete();

        return true;
    }

    /**
     * Selesaikan binding rute untuk parameter {rule} berdasarkan ID atau rule_code,
     * termasuk aturan yang telah diarsipkan / soft-deleted.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->withTrashed()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->orWhere('rule_code', $value)
            ->first() ?? abort(404, "Aturan pemeriksaan [{$value}] tidak ditemukan.");
    }
}
