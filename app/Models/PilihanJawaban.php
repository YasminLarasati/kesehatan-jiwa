<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilihanJawaban extends Model
{
    protected $table = 'pilihan_jawaban';

    protected $fillable = ['pertanyaan_id', 'sort_order', 'label', 'points'];

    protected $casts = [
        'points' => 'decimal:2',
    ];

    // Poin tidak boleh ikut terkirim ke browser warga (misalnya lewat JSON).
    protected $hidden = ['points'];

    public function pertanyaan(): BelongsTo
    {
        return $this->belongsTo(Pertanyaan::class, 'pertanyaan_id');
    }
}
