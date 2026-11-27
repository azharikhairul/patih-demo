<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InspectionResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_version_id',
        'rule_code',
        'title',
        'category',
        'status',
        'confidence',
        'rule_detail',
        'halaman',
        'page_type',
        'ketentuan_standard',
        'temuan_sistem',
        'catatan_ai',
        'ai_provider',
        'evidence_type',
        'evidence_data',
        'is_verified',
        'catatan_petugas',
    ];

    protected $casts = [
        'evidence_data' => 'array',
        'confidence' => 'float',
        'is_verified' => 'boolean',
    ];

    public function documentVersion()
    {
        return $this->belongsTo(DocumentVersion::class);
    }

    public function setRuleDetailAttribute($value)
    {
        $this->attributes['rule_detail'] = $value ? \Illuminate\Support\Str::limit($value, 250, '...') : null;
    }
}
