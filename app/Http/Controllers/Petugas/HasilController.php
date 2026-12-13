<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Formulir;
use App\Models\Screening;
use App\Support\CsvAman;
use App\Support\SheetHasil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HasilController extends Controller
{
    public function index(Request $request)
    {
        $daftar = $this->terapkanFilter(Screening::query(), $request)
            ->latest('submitted_at')->latest('id')
            ->paginate(20)->withQueryString();

        $ringkasan = [
            'total'         => Screening::count(),
            'hari_ini'      => Screening::where('submitted_at', '>=', now()->startOfDay())->count(),
            'rujukan'       => Screening::where('status', 'perlu_rujukan')->count(),
            'kritis'        => Screening::where('has_critical', true)->count(),
            'belum_terkirim' => Screening::whereNull('sheet_dikirim_at')->count(),
        ];

        return $this->tampil('petugas.daftar', [
            'daftar'     => $daftar,
            'ringkasan'  => $ringkasan,
            'daftarForm' => Formulir::orderBy('kode_form')->get()->unique('kode_form')->values(),
            'periode'    => self::PERIODE,
        ]);
    }

    public function show(Screening $screening)
    {
        $jawaban = $screening->jawaban()
            ->with(['pertanyaan', 'pilihan'])
            ->get()
            ->sortBy(fn ($j) => $j->pertanyaan->sort_order)
            ->values();

        return $this->tampil('petugas.detail', [
            'screening' => $screening,
            'detail'    => $screening->score_details ?? [],
            'jawaban'   => $jawaban,
        ]);
    }

    // Ekspor CSV mengikuti filter yang sedang dipakai di daftar.
    public function ekspor(Request $request)
    {
        Log::info('Ekspor hasil screening', ['petugas' => $request->user()->email, 'filter' => $request->query()]);

        $nama = 'hasil-screening-' . now()->format('Y-m-d_His') . '.csv';
        $pengirim = new SheetHasil();

        return response()->streamDownload(function () use ($request, $pengirim) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca huruf dengan benar (UTF-8)
            fputcsv($out, SheetHasil::KOLOM, ',', '"', '\\');

            $this->terapkanFilter(Screening::query(), $request)->lazyByIdDesc(200)->each(function ($s) use ($out, $pengirim) {
                fputcsv($out, array_map([CsvAman::class, 'bersih'], SheetHasil::susunBaris($pengirim->data($s))), ',', '"', '\\');
            });

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function kirimUlang(Screening $screening)
    {
        if (! SheetHasil::aktif()) {
            return back()->with('galat', 'Pengiriman ke Spreadsheet belum diatur di file .env.');
        }

        $berhasil = (new SheetHasil())->kirim($screening);

        return $berhasil
            ? back()->with('berhasil', 'Berhasil dikirim ke Spreadsheet.')
            : back()->with('galat', 'Gagal mengirim: ' . ($screening->fresh()->sheet_galat ?? 'tidak diketahui'));
    }

    // ------------------------------------------------------------------

    public const PERIODE = [
        'hari_ini'   => 'Hari ini',
        '7_hari'     => '7 hari terakhir',
        '30_hari'    => '30 hari terakhir',
        'bulan_ini'  => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
    ];

    private function terapkanFilter($query, Request $request)
    {
        if ($cari = trim((string) $request->query('q'))) {
            $like = '%' . addcslashes($cari, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('nama_pengisi', 'like', $like)->orWhere('nama_anak', 'like', $like));
        }

        if ($kode = $request->query('formulir')) {
            $query->whereHas('formulir', fn ($f) => $f->where('kode_form', $kode));
        }

        if (array_key_exists((string) $request->query('status'), Screening::STATUS_LABEL)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->boolean('kritis')) {
            $query->where('has_critical', true);
        }

        if ($request->boolean('belum_terkirim')) {
            $query->whereNull('sheet_dikirim_at');
        }

        switch ($request->query('periode')) {
            case 'hari_ini':
                $query->where('submitted_at', '>=', now()->startOfDay());
                break;
            case '7_hari':
                $query->where('submitted_at', '>=', now()->subDays(6)->startOfDay());
                break;
            case '30_hari':
                $query->where('submitted_at', '>=', now()->subDays(29)->startOfDay());
                break;
            case 'bulan_ini':
                $query->where('submitted_at', '>=', now()->startOfMonth());
                break;
            case 'bulan_lalu':
                $query->whereBetween('submitted_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()]);
                break;
        }

        return $query;
    }

    // Halaman petugas memuat data kesehatan: jangan disimpan di cache browser dan jangan diindeks.
    private function tampil(string $view, array $data)
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
