<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterpretasiSkor extends Model
{
    protected $table = 'interpretasi_skor';

    protected $fillable = [
        'formulir_id', 'subskala', 'skor_min', 'skor_max',
        'status', 'kategori', 'interpretasi', 'tatalaksana',
    ];

    protected $casts = [
        'skor_min' => 'decimal:2',
        'skor_max' => 'decimal:2',
    ];

    public function formulir(): BelongsTo
    {
        return $this->belongsTo(Formulir::class, 'formulir_id');
    }
}
