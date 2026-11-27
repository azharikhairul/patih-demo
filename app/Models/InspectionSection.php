<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionSection extends Model
{
    use HasFactory;

    protected $table = 'inspection_sections';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'title',
        'desc',
        'order',
    ];

    /**
     * Relasi ke modul-modul dalam seksi pedoman ini.
     */
    public function modules(): HasMany
    {
        return $this->hasMany(InspectionModule::class, 'section_id', 'id')->orderBy('order');
    }
}
