<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formulir extends Model
{
    // Laravel menebak nama tabel dalam bahasa Inggris ("formulirs"), jadi kita tentukan sendiri.
    protected $table = 'formulir';

    protected $fillable = [
        'kode_form', 'versi_form', 'nama_form', 'target',
        'usia_min', 'usia_max', 'subskala_total', 'petunjuk', 'pesan_kritis', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function pertanyaan(): HasMany
    {
        return $this->hasMany(Pertanyaan::class, 'formulir_id')->orderBy('sort_order');
    }

    public function interpretasi(): HasMany
    {
        return $this->hasMany(InterpretasiSkor::class, 'formulir_id');
    }

    public function screenings(): HasMany
    {
        return $this->hasMany(Screening::class, 'formulir_id');
    }

    public const PESAN_KRITIS_BAWAAN = 'Jawaban Anda menunjukkan hal yang perlu mendapat perhatian segera. '
        . 'Silakan segera hubungi petugas puskesmas atau tenaga kesehatan terdekat, dan jangan menghadapinya sendirian.';

    // Pesan bantuan segera; memakai pesan bawaan kalau kolom pesan_kritis di Sheet kosong.
    public function pesanKritis(): string
    {
        return $this->pesan_kritis ?: self::PESAN_KRITIS_BAWAAN;
    }

    // Subskala yang dijumlah menjadi skor total, misalnya ['E', 'C', 'H', 'P'] untuk SDQ.
    // Daftar kosong berarti semua pertanyaan dijumlah.
    public function daftarSubskalaTotal(): array
    {
        if (! $this->subskala_total) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->subskala_total))));
    }

    // Hanya versi yang aktif yang boleh tampil ke warga.
    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeTarget($query, string $target)
    {
        return $query->where('target', $target);
    }

    // Formulir yang rentang usianya mencakup usia tersebut.
    // usia_min / usia_max yang kosong (NULL) berarti tidak ada batas.
    public function scopeCocokUsia($query, int $usia)
    {
        return $query
            ->where(fn ($q) => $q->whereNull('usia_min')->orWhere('usia_min', '<=', $usia))
            ->where(fn ($q) => $q->whereNull('usia_max')->orWhere('usia_max', '>=', $usia));
    }
}
