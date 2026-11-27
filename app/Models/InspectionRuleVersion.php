<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class InspectionRuleVersion extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'inspection_rule_versions';

    protected $fillable = [
        'inspection_rule_id',
        'version',
        'rule_code',
        'title',
        'description',
        'instruction',
        'instruction_data',
        'source',
        'source_reference',
        'inspection_type',
        'scope',
        'category',
        'severity',
        'status',
        'is_active',
        'snapshot',
        'change_reason',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'instruction_data' => 'array',
        'is_active' => 'boolean',
        'version' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Perlindungan integritas: Riwayat versi aturan bersifat *immutable* (tidak boleh dimodifikasi).
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('InspectionRuleVersion snapshots bersifat immutable dan tidak boleh dimodifikasi setelah dibuat.');
        });
    }

    /**
     * Dapatkan jenis halaman yang berlaku dari snapshot atau aturan induk.
     */
    public function getApplicablePageTypesAttribute(): array
    {
        return (array) ($this->snapshot['applicable_page_types'] ?? ($this->rule?->applicable_page_types ?? []));
    }

    /**
     * Relasi ke aturan induk.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(InspectionRule::class, 'inspection_rule_id', 'id');
    }

    /**
     * Relasi ke pengguna/admin yang membuat versi ini.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Scope untuk mengambil riwayat berdasarkan aturan.
     */
    public function scopeForRule($query, int $ruleId)
    {
        return $query->where('inspection_rule_id', $ruleId)->orderBy('version', 'desc');
    }

    /**
     * Dapatkan format instruksi terstruktur dari snapshot versi ini.
     */
    public function getStructuredInstruction(): array
    {
        $data = $this->instruction_data ?: [];

        return [
            'what_to_check' => $data['what_to_check'] ?? $this->title,
            'criteria' => $data['criteria'] ?? $this->description,
            'target_scope' => $data['target_scope'] ?? $this->scope,
            'condition_compliant' => $data['condition_compliant'] ?? 'Memenuhi ketentuan yang ditetapkan.',
            'condition_non_compliant' => $data['condition_non_compliant'] ?? 'Tidak memenuhi ketentuan standar.',
            'condition_verification' => $data['condition_verification'] ?? 'Memerlukan verifikasi manual oleh petugas pemeriksa.',
            'evidence_required' => $data['evidence_required'] ?? 'Kutipan teks atau tangkapan visual terkait.',
            'recommendation_template' => $data['recommendation_template'] ?? 'Lakukan perbaikan sesuai standar yang ditentukan.',
            'visual_aspects' => $data['visual_aspects'] ?? null,
            'text_aspects' => $data['text_aspects'] ?? null,
        ];
    }

    /**
     * Kompilasi instruksi AI untuk snapshot versi aturan ini.
     */
    public function compileInstructionPrompt(): string
    {
        $lines = [];
        $lines[] = "Tugas: Periksa kepatuhan aturan '{$this->title}' [{$this->rule_code}] (Versi {$this->version}).";

        if (!empty($this->description)) {
            $lines[] = "Deskripsi: " . trim($this->description);
        }

        $sourceLabel = match ($this->source) {
            InspectionRule::SOURCE_PEDOMAN_BPS => 'Pedoman BPS',
            InspectionRule::SOURCE_ARAHAN_PUSAT => 'Arahan Kantor Pusat',
            InspectionRule::SOURCE_INTERNAL_PROVINSI => 'Ketentuan Internal BPS Provinsi',
            InspectionRule::SOURCE_LAINNYA => 'Lainnya',
            default => $this->source ?: 'Pedoman BPS',
        };
        $lines[] = "Sumber Aturan: {$sourceLabel}" . (!empty($this->source_reference) ? " (Referensi: {$this->source_reference})" : "");
        $lines[] = "Jenis Pemeriksaan: " . ($this->inspection_type ?: InspectionRule::TYPE_TEXT);
        $lines[] = "Ruang Lingkup: " . ($this->scope ?: 'document');
        $lines[] = "Tingkat Kepentingan: " . ($this->severity ?: InspectionRule::SEVERITY_WARNING);

        if (!empty($this->instruction)) {
            $lines[] = "Instruksi Pemeriksaan:\n" . trim($this->instruction);
        }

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
}
