<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Screening extends Model
{
    // Bahasa yang ramah untuk warga (kata "normal/rujukan" tidak dipakai mentah).
    public const STATUS_LABEL = [
        'normal'          => 'Dalam batas normal',
        'perlu_perhatian' => 'Perlu perhatian dan pemantauan',
        'perlu_rujukan'   => 'Disarankan pemeriksaan lanjutan',
    ];

    protected $fillable = [
        'public_id', 'formulir_id',
        'nama_pengisi', 'alamat', 'tanggal_lahir', 'usia', 'peran_pengisi', 'no_hp',
        'nama_anak', 'tanggal_lahir_anak', 'usia_anak',
        'consent_at', 'submitted_at',
        'total_score', 'score_details', 'status', 'has_critical',
        'interpretasi', 'follow_up',
        'sheet_dikirim_at', 'sheet_galat',
    ];

    protected $casts = [
        'tanggal_lahir'      => 'date',
        'tanggal_lahir_anak' => 'date',
        'consent_at'         => 'datetime',
        'submitted_at'       => 'datetime',
        'total_score'        => 'decimal:2',
        'score_details'      => 'array',
        'has_critical'       => 'boolean',
        'sheet_dikirim_at'   => 'datetime',
    ];

    // Isi public_id (UUID) otomatis setiap kali screening baru dibuat.
    protected static function booted(): void
    {
        static::creating(function (Screening $screening) {
            if (empty($screening->public_id)) {
                $screening->public_id = (string) Str::uuid();
            }
        });
    }

    // URL halaman hasil memakai public_id, bukan id berurutan: /hasil/9f3c...
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    // Angka skor tanpa desimal yang tidak perlu: 12.0 menjadi "12", 12.5 menjadi "12,5".
    public static function formatSkor($x): string
    {
        return fmod((float) $x, 1) == 0
            ? (string) (int) $x
            : rtrim(rtrim(number_format((float) $x, 2, ',', '.'), '0'), ',');
    }

    public function peranLabel(): string
    {
        $daftar = config('puskesmas.peran_pengisi_anak') + [
            'ibu_hamil'    => 'Ibu hamil/nifas',
            'diri_sendiri' => 'Diri sendiri',
        ];

        return $daftar[$this->peran_pengisi] ?? $this->peran_pengisi;
    }

    // Ringkasan singkat skor untuk daftar petugas.
    public function ringkasSkor(): string
    {
        $hasil = collect($this->score_details['hasil'] ?? []);
        if ($hasil->isEmpty()) {
            return 'Skor ' . self::formatSkor($this->total_score);
        }

        $total = $hasil->first(fn ($h) => $h['subskala'] === null);
        if ($total) {
            return 'Skor ' . self::formatSkor($total['skor']);
        }

        // Formulir per kelompok (SRQ): tampilkan kelompok yang positif.
        $positif = $hasil->where('status', '!=', 'normal')->pluck('label');

        return $positif->isEmpty() ? 'Semua di bawah ambang batas' : 'Positif: ' . $positif->implode(', ');
    }

    // Hitung usia (tahun penuh) di server dari tanggal lahir.
    public static function hitungUsia(string|\DateTimeInterface $tanggalLahir): int
    {
        return Carbon::parse($tanggalLahir)->age;
    }

    public function formulir(): BelongsTo
    {
        return $this->belongsTo(Formulir::class, 'formulir_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(ScreeningAnswer::class, 'screening_id');
    }
}
