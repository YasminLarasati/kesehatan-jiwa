<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertanyaan extends Model
{
    protected $table = 'pertanyaan';

    protected $fillable = [
        'formulir_id', 'sort_order', 'subskala',
        'pertanyaan_text', 'is_required', 'is_critical',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_critical' => 'boolean',
    ];

    public function formulir(): BelongsTo
    {
        return $this->belongsTo(Formulir::class, 'formulir_id');
    }

    public function pilihan(): HasMany
    {
        return $this->hasMany(PilihanJawaban::class, 'pertanyaan_id')->orderBy('sort_order');
    }
}
