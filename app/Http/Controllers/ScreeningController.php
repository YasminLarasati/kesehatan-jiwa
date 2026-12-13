<?php

namespace App\Http\Controllers;

use App\Models\Formulir;
use App\Models\Screening;
use App\Models\ScreeningAnswer;
use App\Support\PenilaianScreening;
use App\Support\SheetHasil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ScreeningController extends Controller
{
    // Tujuan screening yang diizinkan (selain ini ditolak dengan halaman 404).
    public const TUJUAN = ['ibu_hamil', 'dewasa', 'anak'];

    // Jumlah pertanyaan per halaman. Ubah angka ini kalau ingin 6 atau 7.
    public const PER_HALAMAN = 5;

    // Data antar-halaman disimpan di session, dan baru masuk database saat formulir dikirim.
    //   screening.tujuan      -> ibu_hamil | dewasa | anak
    //   screening.pengisi     -> biodata pengisi
    //   screening.anak        -> biodata anak (hanya jalur anak)
    //   screening.formulir_id -> formulir yang sedang diisi
    //   screening.jawaban     -> [pertanyaan_id => pilihan_jawaban_id]

    public function mulai(string $tujuan)
    {
        abort_unless(in_array($tujuan, self::TUJUAN, true), 404);

        // Kalau tujuan berubah, buang data lama agar tidak tercampur.
        if (session('screening.tujuan') !== $tujuan) {
            session()->forget([
                'screening.pengisi', 'screening.anak',
                'screening.formulir_id', 'screening.jawaban',
            ]);
        }

        session(['screening.tujuan' => $tujuan]);

        return redirect()->route('screening.biodata');
    }

    // ---------------------------------------------------------------
    // Biodata pengisi
    // ---------------------------------------------------------------

    public function biodata()
    {
        $tujuan = session('screening.tujuan');
        if (! $tujuan) {
            return redirect()->route('screening.tujuan');
        }

        $data = session('screening.pengisi', []);

        return view('warga.biodata', compact('tujuan', 'data'));
    }

    public function simpanBiodata(Request $request)
    {
        $tujuan = session('screening.tujuan');
        if (! $tujuan) {
            return redirect()->route('screening.tujuan');
        }

        $aturan = [
            'nama_pengisi'  => ['required', 'string', 'max:150'],
            'alamat'        => ['required', 'string', 'max:500'],
            'tanggal_lahir' => $this->aturanTanggal(),
            'no_hp'         => ['nullable', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'consent'       => ['accepted'],
        ];

        // Dropdown peran hanya dipakai di jalur anak.
        if ($tujuan === 'anak') {
            $aturan['peran'] = ['required', Rule::in(array_keys(config('puskesmas.peran_pengisi_anak')))];
        }

        $data = $request->validate($aturan, $this->pesan());

        // Usia dihitung di server, bukan dipercaya dari browser.
        $data['tanggal_lahir'] = $this->keIso($data['tanggal_lahir']);
        $usia = Screening::hitungUsia($data['tanggal_lahir']);

        if ($tujuan === 'dewasa' && $usia < 18) {
            return back()->withInput()->withErrors([
                'tanggal_lahir' => 'Pilihan "Saya sendiri (dewasa)" untuk usia 18 tahun ke atas. '
                    . 'Jika screening ini untuk anak, silakan kembali dan pilih "Anak yang saya dampingi".',
            ]);
        }

        // Peran terisi otomatis untuk jalur selain anak.
        $peran = match ($tujuan) {
            'ibu_hamil' => 'ibu_hamil',
            'dewasa'    => 'diri_sendiri',
            default     => $data['peran'],
        };

        session(['screening.pengisi' => [
            'nama_pengisi'  => $data['nama_pengisi'],
            'alamat'        => $data['alamat'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'usia'          => $usia,
            'peran_pengisi' => $peran,
            'no_hp'         => $data['no_hp'] ?? null,
            'consent_at'    => now()->toDateTimeString(),
        ]]);

        return $tujuan === 'anak'
            ? redirect()->route('screening.anak')
            : redirect()->route('screening.formulir');
    }

    // ---------------------------------------------------------------
    // Biodata anak (jalur anak saja)
    // ---------------------------------------------------------------

    public function anak()
    {
        if ($redirect = $this->cekJalurAnak()) {
            return $redirect;
        }

        $data = session('screening.anak', []);

        // Daftar formulir anak yang aktif (SDQ 1, SDQ 2) beserta rentang usianya,
        // dipakai untuk menampilkan formulir yang cocok saat tanggal lahir diisi.
        $formulirAnak = Formulir::aktif()->target('anak')
            ->orderBy('usia_min')
            ->get()
            ->map(fn ($f) => ['nama' => $f->nama_form, 'min' => $f->usia_min, 'max' => $f->usia_max])
            ->values()
            ->all();

        return view('warga.anak', compact('data', 'formulirAnak'));
    }

    public function simpanAnak(Request $request)
    {
        if ($redirect = $this->cekJalurAnak()) {
            return $redirect;
        }

        $data = $request->validate([
            'nama_anak'          => ['required', 'string', 'max:150'],
            'tanggal_lahir_anak' => $this->aturanTanggal(),
        ], $this->pesan());

        $data['tanggal_lahir_anak'] = $this->keIso($data['tanggal_lahir_anak']);
        $usia = Screening::hitungUsia($data['tanggal_lahir_anak']);

        if ($usia < 4 || $usia > 18) {
            return back()->withInput()->withErrors([
                'tanggal_lahir_anak' => 'Formulir ini tersedia untuk anak usia 4 sampai 18 tahun. '
                    . 'Usia anak berdasarkan tanggal lahir tersebut adalah ' . $usia . ' tahun.',
            ]);
        }

        session(['screening.anak' => [
            'nama_anak'          => $data['nama_anak'],
            'tanggal_lahir_anak' => $data['tanggal_lahir_anak'],
            'usia_anak'          => $usia,
        ]]);

        return redirect()->route('screening.formulir');
    }

    // ---------------------------------------------------------------
    // Memilih formulir, lalu masuk ke halaman pertanyaan 1
    // ---------------------------------------------------------------

    public function formulir()
    {
        if ($redirect = $this->cekBiodata()) {
            return $redirect;
        }

        $tujuan  = session('screening.tujuan');
        $pengisi = session('screening.pengisi');
        $anak    = session('screening.anak');

        $usiaAcuan = $tujuan === 'anak' ? $anak['usia_anak'] : $pengisi['usia'];
        $formulir  = $this->cariFormulir($tujuan, $usiaAcuan);

        if (! $formulir || $formulir->pertanyaan()->doesntExist()) {
            return view('warga.formulir-tidak-tersedia');
        }

        // Kalau formulirnya berbeda dari sebelumnya (misalnya usia anak diubah), jawaban lama dibuang.
        if (session('screening.formulir_id') !== $formulir->id) {
            session()->forget('screening.jawaban');
        }
        session(['screening.formulir_id' => $formulir->id]);

        return redirect()->route('screening.pertanyaan', 1);
    }

    // ---------------------------------------------------------------
    // Pertanyaan bertahap
    // ---------------------------------------------------------------

    public function pertanyaan(int $halaman)
    {
        if ($redirect = $this->cekBiodata()) {
            return $redirect;
        }

        $formulir = $this->formulirAktif();
        if (! $formulir) {
            return redirect()->route('screening.formulir');
        }

        $semua        = $formulir->pertanyaan;
        $totalHalaman = (int) ceil($semua->count() / self::PER_HALAMAN);
        abort_unless($halaman >= 1 && $halaman <= $totalHalaman, 404);

        $pertanyaanHalaman = $semua->forPage($halaman, self::PER_HALAMAN);
        $jawaban           = session('screening.jawaban', []);
        $terjawab          = $semua->filter(fn ($p) => isset($jawaban[$p->id]))->count();

        return view('warga.pertanyaan', [
            'formulir'          => $formulir,
            'pertanyaanHalaman' => $pertanyaanHalaman,
            'halaman'           => $halaman,
            'totalHalaman'      => $totalHalaman,
            'totalPertanyaan'   => $semua->count(),
            'terjawab'          => $terjawab,
            'jawaban'           => $jawaban,
            'pengisi'           => session('screening.pengisi'),
            'anak'              => session('screening.anak'),
        ]);
    }

    public function simpanPertanyaan(Request $request, int $halaman)
    {
        if ($redirect = $this->cekBiodata()) {
            return $redirect;
        }

        $formulir = $this->formulirAktif();
        if (! $formulir) {
            return redirect()->route('screening.formulir');
        }

        $semua        = $formulir->pertanyaan;
        $totalHalaman = (int) ceil($semua->count() / self::PER_HALAMAN);
        abort_unless($halaman >= 1 && $halaman <= $totalHalaman, 404);

        $aksi    = $request->input('aksi') === 'kembali' ? 'kembali' : 'lanjut';
        $jawaban = session('screening.jawaban', []);
        $galat   = [];

        foreach ($semua->forPage($halaman, self::PER_HALAMAN) as $p) {
            $dipilih = (int) $request->input("jawaban.{$p->id}");

            // Pilihan hanya diterima kalau memang milik pertanyaan ini.
            if ($dipilih && $p->pilihan->contains('id', $dipilih)) {
                $jawaban[$p->id] = $dipilih;
            }

            if ($aksi === 'lanjut' && $p->is_required && ! isset($jawaban[$p->id])) {
                $galat["jawaban.{$p->id}"] = 'Pertanyaan ini belum dijawab.';
            }
        }

        // Jawaban yang sudah terisi tetap disimpan walaupun ada yang belum dijawab.
        session(['screening.jawaban' => $jawaban]);

        if ($galat) {
            return back()->withErrors($galat);
        }

        if ($aksi === 'kembali') {
            if ($halaman > 1) {
                return redirect()->route('screening.pertanyaan', $halaman - 1);
            }

            return session('screening.tujuan') === 'anak'
                ? redirect()->route('screening.anak')
                : redirect()->route('screening.biodata');
        }

        return $halaman < $totalHalaman
            ? redirect()->route('screening.pertanyaan', $halaman + 1)
            : $this->kirim($formulir);
    }

    // ---------------------------------------------------------------
    // Kirim: hitung skor, simpan ke database, lalu tampilkan hasil
    // ---------------------------------------------------------------

    private function kirim(Formulir $formulir)
    {
        $formulir->load('interpretasi');
        $pengisi = session('screening.pengisi');
        $anak    = session('screening.tujuan') === 'anak' ? session('screening.anak') : null;

        $nilai = (new PenilaianScreening())->hitung([
            'subskala_total' => $formulir->daftarSubskalaTotal(),
            'pertanyaan'     => $formulir->pertanyaan->map(fn ($p) => [
                'id'       => $p->id,
                'no'       => $p->sort_order,
                'subskala' => $p->subskala,
                'kritis'   => $p->is_critical,
                'wajib'    => $p->is_required,
                'pilihan'  => $p->pilihan->map(fn ($o) => ['id' => $o->id, 'poin' => (float) $o->points])->all(),
            ])->all(),
            'interpretasi'   => $formulir->interpretasi->map(fn ($i) => [
                'subskala'     => $i->subskala,
                'skor_min'     => (float) $i->skor_min,
                'skor_max'     => (float) $i->skor_max,
                'status'       => $i->status,
                'kategori'     => $i->kategori,
                'interpretasi' => $i->interpretasi,
                'tatalaksana'  => $i->tatalaksana,
            ])->all(),
        ], session('screening.jawaban', []));

        // Masih ada pertanyaan wajib yang kosong: kembali ke halaman pertama yang belum lengkap.
        if ($nilai['belum_dijawab']) {
            $halaman = intdiv(min($nilai['belum_dijawab']) - 1, self::PER_HALAMAN) + 1;

            return redirect()
                ->route('screening.pertanyaan', $halaman)
                ->with('peringatan', 'Masih ada pertanyaan yang belum dijawab. Mohon dilengkapi dulu.');
        }

        // Hasil disimpan lengkap (snapshot), sehingga tidak berubah walau aturan interpretasi diedit kelak.
        $detail = [
            'formulir'       => [
                'kode'  => $formulir->kode_form,
                'versi' => $formulir->versi_form,
                'nama'  => $formulir->nama_form,
            ],
            'subskala_total' => $formulir->daftarSubskalaTotal(),
            'per_subskala'   => $nilai['per_subskala'],
            'hasil'          => $nilai['hasil'],
            'soal_kritis'    => $nilai['soal_kritis'],
            'pesan_kritis'   => $nilai['ada_kritis'] ? $formulir->pesanKritis() : null,
        ];

        $screening = DB::transaction(function () use ($formulir, $pengisi, $anak, $nilai, $detail) {
            $s = Screening::create([
                'formulir_id'        => $formulir->id,
                'nama_pengisi'       => $pengisi['nama_pengisi'],
                'alamat'             => $pengisi['alamat'],
                'tanggal_lahir'      => $pengisi['tanggal_lahir'],
                'usia'               => $pengisi['usia'],
                'peran_pengisi'      => $pengisi['peran_pengisi'],
                'no_hp'              => $pengisi['no_hp'],
                'nama_anak'          => $anak['nama_anak'] ?? null,
                'tanggal_lahir_anak' => $anak['tanggal_lahir_anak'] ?? null,
                'usia_anak'          => $anak['usia_anak'] ?? null,
                'consent_at'         => $pengisi['consent_at'],
                'submitted_at'       => now(),
                'total_score'        => $nilai['total'],
                'score_details'      => $detail,
                'status'             => $nilai['status'],
                'has_critical'       => $nilai['ada_kritis'],
                'interpretasi'       => $nilai['teks_interpretasi'] ?: null,
                'follow_up'          => $nilai['teks_tatalaksana'] ?: null,
            ]);

            foreach ($nilai['jawaban'] as $pertanyaanId => $j) {
                ScreeningAnswer::create([
                    'screening_id'       => $s->id,
                    'pertanyaan_id'      => $pertanyaanId,
                    'pilihan_jawaban_id' => $j['pilihan_id'],
                    'points_awarded'     => $j['poin'],
                ]);
            }

            return $s;
        });

        // Data sementara dibersihkan; refresh atau tombol Kembali tidak akan menyimpan dua kali.
        session()->forget([
            'screening.tujuan', 'screening.pengisi', 'screening.anak',
            'screening.formulir_id', 'screening.jawaban',
        ]);

        // Kirim ke Google Sheet SETELAH halaman hasil dikirim ke warga, jadi warga tidak menunggu.
        // Bila gagal, hasil tetap aman di database dan bisa dikirim ulang (php artisan sheet:kirim-ulang).
        if (SheetHasil::aktif()) {
            app()->terminating(fn () => (new SheetHasil())->kirim($screening));
        }

        return redirect()->route('screening.hasil', $screening);
    }

    // Halaman hasil. Dibuka lewat public_id (UUID), bukan nomor berurutan.
    public function hasil(Screening $screening)
    {
        return response()
            ->view('warga.hasil', [
                'screening' => $screening,
                'detail'    => $screening->score_details ?? [],
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    // ---------------------------------------------------------------
    // Pembantu
    // ---------------------------------------------------------------

    // Pilih formulir aktif yang sesuai tujuan dan usia (SDQ 1 / SDQ 2 / SRQ / Ibu Hamil).
    private function cariFormulir(string $tujuan, int $usia): ?Formulir
    {
        $query = Formulir::aktif()->target($tujuan);

        // Ibu hamil/nifas tidak dibedakan menurut usia.
        if ($tujuan !== 'ibu_hamil') {
            $query->cocokUsia($usia);
        }

        return $query->first();
    }

    // Formulir yang sedang diisi (dari session), lengkap dengan pertanyaan dan pilihannya.
    private function formulirAktif(): ?Formulir
    {
        $id = session('screening.formulir_id');

        return $id ? Formulir::with('pertanyaan.pilihan')->find($id) : null;
    }

    // Pastikan tujuan dan biodata sudah terisi.
    private function cekBiodata()
    {
        if (! session('screening.tujuan')) {
            return redirect()->route('screening.tujuan');
        }
        if (! session('screening.pengisi')) {
            return redirect()->route('screening.biodata');
        }
        if (session('screening.tujuan') === 'anak' && ! session('screening.anak')) {
            return redirect()->route('screening.anak');
        }

        return null;
    }

    // Pastikan pengguna berada di jalur anak dan biodata pengisi sudah terisi.
    private function cekJalurAnak()
    {
        if (session('screening.tujuan') !== 'anak') {
            return redirect()->route('screening.tujuan');
        }
        if (! session('screening.pengisi')) {
            return redirect()->route('screening.biodata');
        }

        return null;
    }

    // Tanggal diketik warga sebagai hari/bulan/tahun (dd/mm/yyyy), contoh 15/03/1995.
    // Format ketat: tanggal yang tidak ada di kalender (31/02/2000) ditolak.
    private function aturanTanggal(): array
    {
        return [
            'bail', 'required', 'date_format:d/m/Y',
            function ($atribut, $nilai, $gagal) {
                $tanggal = Carbon::createFromFormat('!d/m/Y', $nilai);
                if ($tanggal->isFuture()) {
                    $gagal('Tanggal lahir tidak boleh melebihi hari ini.');
                } elseif ($tanggal->year < 1900) {
                    $gagal('Tanggal lahir tidak sesuai.');
                }
            },
        ];
    }

    // dd/mm/yyyy -> yyyy-mm-dd (format yang dipakai di database)
    private function keIso(string $tanggal): string
    {
        return Carbon::createFromFormat('!d/m/Y', $tanggal)->toDateString();
    }

    private function pesan(): array
    {
        return [
            'tanggal_lahir.date_format'          => 'Tulis tanggal lahir sebagai tanggal/bulan/tahun, contoh: 15/03/1995.',
            'tanggal_lahir_anak.date_format'     => 'Tulis tanggal lahir sebagai tanggal/bulan/tahun, contoh: 21/08/2017.',
            'nama_pengisi.required'              => 'Nama lengkap harus diisi.',
            'nama_pengisi.max'                   => 'Nama terlalu panjang.',
            'alamat.required'                    => 'Alamat harus diisi.',
            'alamat.max'                         => 'Alamat terlalu panjang.',
            'tanggal_lahir.required'             => 'Tanggal lahir harus diisi.',
            'tanggal_lahir.date'                 => 'Format tanggal lahir tidak sesuai.',
            'tanggal_lahir.before_or_equal'      => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'tanggal_lahir.after'                => 'Tanggal lahir tidak sesuai.',
            'peran.required'                     => 'Silakan pilih peran Anda.',
            'peran.in'                           => 'Silakan pilih peran Anda dari daftar.',
            'no_hp.regex'                        => 'No. HP hanya boleh berisi angka (boleh diawali tanda +).',
            'consent.accepted'                   => 'Mohon centang kotak persetujuan untuk melanjutkan.',
            'nama_anak.required'                 => 'Nama anak harus diisi.',
            'nama_anak.max'                      => 'Nama terlalu panjang.',
            'tanggal_lahir_anak.required'        => 'Tanggal lahir anak harus diisi.',
            'tanggal_lahir_anak.date'            => 'Format tanggal lahir tidak sesuai.',
            'tanggal_lahir_anak.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'tanggal_lahir_anak.after'           => 'Tanggal lahir tidak sesuai.',
        ];
    }
}
