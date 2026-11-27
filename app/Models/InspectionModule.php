<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionModule extends Model
{
    use HasFactory;

    protected $table = 'inspection_modules';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'section_id',
        'code',
        'title',
        'desc',
        'active',
        'order',
    ];

    protected $casts = [
        'active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Relasi ke seksi/bab pedoman.
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(InspectionSection::class, 'section_id', 'id');
    }

    /**
     * Relasi ke butir-butir aturan dalam modul ini.
     */
    public function rules(): HasMany
    {
        return $this->hasMany(InspectionRule::class, 'module_id', 'id')->orderBy('order');
    }
}
