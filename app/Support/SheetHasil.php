<?php

namespace App\Support;

use App\Models\Screening;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mengirim ringkasan satu hasil screening ke Google Sheet (lewat Google Apps Script).
 * Database tetap penyimpanan utama; kegagalan di sini TIDAK PERNAH mengganggu warga
 * dan bisa dikirim ulang dengan: php artisan sheet:kirim-ulang
 */
class SheetHasil
{
    // Urutan HARUS sama dengan KOLOM di sheet/apps-script-hasil.gs
    public const KOLOM = [
        'Waktu', 'Nama Pengisi', 'Usia', 'Peran', 'Alamat', 'No. HP', 'Nama Anak', 'Usia Anak',
        'Formulir', 'Skor Total', 'Skor per Kelompok', 'Status', 'Kategori', 'Interpretasi',
        'Tatalaksana', 'Pertanyaan Kritis', 'ID Hasil', 'Tautan Hasil',
    ];

    // Fitur aktif hanya kalau alamat dan kode rahasia sudah diisi di .env
    public static function aktif(): bool
    {
        return filled(config('puskesmas.sheet_hasil_url')) && filled(config('puskesmas.sheet_hasil_token'));
    }

    public function kirim(Screening $screening): bool
    {
        if (! self::aktif()) {
            return false;
        }

        try {
            $respons = Http::connectTimeout(5)->timeout(25)->asJson()->post(config('puskesmas.sheet_hasil_url'), [
                'token' => config('puskesmas.sheet_hasil_token'),
                'id'    => $screening->public_id,
                'baris' => self::susunBaris($this->data($screening)),
            ]);

            if ($respons->successful() && $respons->json('ok') === true) {
                $screening->forceFill(['sheet_dikirim_at' => now(), 'sheet_galat' => null])->save();

                return true;
            }

            $alasan = $respons->json('pesan')
                ?? ('HTTP ' . $respons->status() . ': ' . Str::limit(trim(strip_tags($respons->body())), 200));
        } catch (\Throwable $e) {
            $alasan = $e->getMessage();
        }

        Log::warning('Gagal mengirim hasil ke Google Sheet', ['screening' => $screening->id, 'alasan' => $alasan]);
        $screening->forceFill(['sheet_galat' => Str::limit($alasan, 500)])->save();

        return false;
    }

    // Susun data dari model menjadi larik biasa (mudah diuji terpisah dari database).
    public function data(Screening $s): array
    {
        $detail = $s->score_details ?? [];
        $hasil  = collect($detail['hasil'] ?? []);

        $peran = config('puskesmas.peran_pengisi_anak') + [
            'ibu_hamil'    => 'Ibu hamil/nifas',
            'diri_sendiri' => 'Diri sendiri',
        ];

        return [
            'waktu'          => $s->submitted_at->format('d/m/Y H:i'),
            'nama_pengisi'   => $s->nama_pengisi,
            'usia'           => $s->usia,
            'peran'          => $peran[$s->peran_pengisi] ?? $s->peran_pengisi,
            'alamat'         => $s->alamat,
            'no_hp'          => $s->no_hp,
            'nama_anak'      => $s->nama_anak,
            'usia_anak'      => $s->usia_anak,
            'formulir'       => $detail['formulir']['nama'] ?? '',
            // Skor total hanya relevan bila formulir memang punya aturan interpretasi untuk skor total.
            'skor_total'     => $hasil->contains(fn ($h) => $h['subskala'] === null) ? (float) $s->total_score : null,
            'skor_kelompok'  => collect($detail['per_subskala'] ?? [])
                ->map(fn ($nilai, $nama) => $nama . ': ' . self::angka((float) $nilai))->implode('; '),
            'status'         => Screening::STATUS_LABEL[$s->status] ?? '',
            'kategori'       => $hasil->map(fn ($h) => $h['label'] . ': ' . ($h['kategori'] ?: (Screening::STATUS_LABEL[$h['status']] ?? '')))->implode('; '),
            'interpretasi'   => (string) $s->interpretasi,
            'tatalaksana'    => (string) $s->follow_up,
            'kritis'         => $s->has_critical ? 'YA, soal no. ' . implode(', ', $detail['soal_kritis'] ?? []) : 'Tidak',
            'id'             => $s->public_id,
            'tautan'         => route('screening.hasil', $s),
        ];
    }

    /**
     * Mengubah data menjadi satu baris sesuai urutan KOLOM.
     * Murni (tanpa database/jaringan) supaya mudah diuji.
     */
    public static function susunBaris(array $d): array
    {
        return [
            $d['waktu'],
            $d['nama_pengisi'],
            $d['usia'],
            $d['peran'],
            $d['alamat'],
            (string) ($d['no_hp'] ?? ''),
            (string) ($d['nama_anak'] ?? ''),
            $d['usia_anak'] ?? '',
            $d['formulir'],
            $d['skor_total'] ?? '',
            $d['skor_kelompok'],
            $d['status'],
            $d['kategori'],
            $d['interpretasi'],
            $d['tatalaksana'],
            $d['kritis'],
            $d['id'],
            $d['tautan'],
        ];
    }

    private static function angka(float $x): string
    {
        return fmod($x, 1) == 0 ? (string) (int) $x : rtrim(rtrim(number_format($x, 2, '.', ''), '0'), '.');
    }
}
