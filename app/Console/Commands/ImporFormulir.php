<?php

namespace App\Console\Commands;

use App\Models\Formulir;
use App\Models\InterpretasiSkor;
use App\Models\Pertanyaan;
use App\Models\PilihanJawaban;
use App\Support\FormulirSheetParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ImporFormulir extends Command
{
    protected $signature = 'formulir:impor
                            {--sheet= : ID atau link Google Sheet (bawaan: PUSKESMAS_SHEET_PERTANYAAN di .env)}
                            {--folder= : Folder berisi formulir.csv, pertanyaan.csv, interpretasi.csv}
                            {--cek : Hanya memeriksa isi, tidak menyimpan apa pun}';

    protected $description = 'Impor formulir, pertanyaan, pilihan jawaban, dan interpretasi dari Google Sheet';

    public function handle(): int
    {
        $tab = $this->muatTab();
        if ($tab === null) {
            return self::FAILURE;
        }

        $hasil = (new FormulirSheetParser())->parse($tab['formulir'], $tab['pertanyaan'], $tab['interpretasi']);

        foreach ($hasil['peringatan'] as $p) {
            $this->warn('! ' . $p);
        }

        if ($hasil['galat']) {
            $this->error('Ditemukan ' . count($hasil['galat']) . ' kesalahan. TIDAK ADA yang disimpan. Perbaiki di Sheet lalu jalankan lagi:');
            foreach (array_slice($hasil['galat'], 0, 40) as $g) {
                $this->line('  - ' . $g);
            }
            if (count($hasil['galat']) > 40) {
                $this->line('  ... dan ' . (count($hasil['galat']) - 40) . ' kesalahan lain.');
            }

            return self::FAILURE;
        }

        // ---- Rencana: apa yang akan dilakukan untuk tiap formulir ----
        $rencana = [];
        $tolak = [];
        foreach ($hasil['forms'] as $kunci => $f) {
            $ada = Formulir::where('kode_form', $f['kode_form'])->where('versi_form', $f['versi_form'])->first();
            $sidikSheet = FormulirSheetParser::sidikJari($f['pertanyaan']);

            if (! $ada) {
                $aksi = 'baru';
            } elseif ($sidikSheet === FormulirSheetParser::sidikJari($this->pertanyaanDariDb($ada))) {
                $aksi = 'tidak berubah';
            } elseif ($ada->screenings()->exists()) {
                $aksi = 'DITOLAK';
                $tolak[] = "Formulir {$f['kode_form']} versi {$f['versi_form']} sudah dipakai warga, jadi pertanyaannya tidak boleh diubah. "
                    . "Kalau memang direvisi, ubah kolom versi di Sheet (misalnya 1.1).";
            } else {
                $aksi = 'diganti';
            }
            $rencana[$kunci] = [$f, $ada, $aksi];
        }

        $this->table(
            ['Kode', 'Versi', 'Nama', 'Jumlah soal', 'Interpretasi', 'Tindakan'],
            array_map(fn ($r) => [
                $r[0]['kode_form'], $r[0]['versi_form'], $r[0]['nama_form'],
                count($r[0]['pertanyaan']), count($r[0]['interpretasi']), $r[2],
            ], array_values($rencana))
        );

        if ($tolak) {
            $this->error('TIDAK ADA yang disimpan:');
            foreach ($tolak as $t) {
                $this->line('  - ' . $t);
            }

            return self::FAILURE;
        }

        if ($this->option('cek')) {
            $this->info('Pemeriksaan selesai: isi Sheet valid. Tidak ada yang disimpan (mode --cek).');

            return self::SUCCESS;
        }

        // ---- Simpan (semua atau tidak sama sekali) ----
        DB::transaction(function () use ($rencana, $hasil) {
            foreach ($rencana as [$f, $ada, $aksi]) {
                $meta = [
                    'nama_form' => $f['nama_form'],
                    'target'    => $f['target'],
                    'usia_min'  => $f['usia_min'],
                    'usia_max'  => $f['usia_max'],
                    'subskala_total' => $f['subskala_total'],
                    'petunjuk'       => $f['petunjuk'],
                    'pesan_kritis'   => $f['pesan_kritis'],
                ];

                if ($aksi === 'baru') {
                    $formulir = Formulir::create($meta + [
                        'kode_form'  => $f['kode_form'],
                        'versi_form' => $f['versi_form'],
                        'is_active'  => false,
                    ]);
                    $this->isiPertanyaan($formulir, $f['pertanyaan']);
                } else {
                    $formulir = $ada;
                    $formulir->update($meta);
                    if ($aksi === 'diganti') {
                        $this->hapusPertanyaan($formulir);
                        $this->isiPertanyaan($formulir, $f['pertanyaan']);
                    }
                }

                // Interpretasi diganti hanya kalau Sheet memuatnya untuk formulir ini.
                if ($f['interpretasi']) {
                    InterpretasiSkor::where('formulir_id', $formulir->id)->delete();
                    foreach ($f['interpretasi'] as $i) {
                        InterpretasiSkor::create([
                            'formulir_id'  => $formulir->id,
                            'subskala'     => $i['subskala'],
                            'skor_min'     => $i['skor_min'],
                            'skor_max'     => $i['skor_max'],
                            'status'       => $i['status'],
                            'kategori'     => $i['kategori'],
                            'interpretasi' => $i['interpretasi'],
                            'tatalaksana'  => $i['tatalaksana'],
                        ]);
                    }
                }
            }

            // Per kode formulir, hanya versi tertinggi di Sheet yang aktif.
            $tertinggi = [];
            foreach ($hasil['forms'] as $f) {
                $kode = $f['kode_form'];
                if (! isset($tertinggi[$kode]) || version_compare($f['versi_form'], $tertinggi[$kode], '>')) {
                    $tertinggi[$kode] = $f['versi_form'];
                }
            }
            foreach ($tertinggi as $kode => $versi) {
                Formulir::where('kode_form', $kode)->update(['is_active' => false]);
                Formulir::where('kode_form', $kode)->where('versi_form', $versi)->update(['is_active' => true]);
            }
        });

        $this->info('Selesai. Formulir aktif sekarang:');
        foreach (Formulir::aktif()->orderBy('kode_form')->get() as $f) {
            $this->line("  - {$f->kode_form} versi {$f->versi_form} ({$f->pertanyaan()->count()} soal)");
        }

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------
    // Memuat isi tab (dari Google Sheet atau folder CSV)
    // ------------------------------------------------------------------

    private function muatTab(): ?array
    {
        $nama = ['formulir', 'pertanyaan', 'interpretasi'];
        $tab = [];

        if ($folder = $this->option('folder')) {
            foreach ($nama as $n) {
                $path = rtrim($folder, '/\\') . "/$n.csv";
                if (! is_file($path)) {
                    if ($n === 'interpretasi') {
                        $tab[$n] = null;
                        continue;
                    }
                    $this->error("File tidak ditemukan: $path");

                    return null;
                }
                $tab[$n] = $this->csvKeBaris(file_get_contents($path));
            }

            return $tab;
        }

        $sumber = $this->option('sheet') ?: config('puskesmas.sheet_pertanyaan');
        if (! $sumber) {
            $this->error('Isi PUSKESMAS_SHEET_PERTANYAAN di file .env, atau pakai --sheet=ID_ATAU_LINK, atau --folder=...');

            return null;
        }
        $id = preg_match('~/d/([A-Za-z0-9_-]+)~', $sumber, $m) ? $m[1] : $sumber;

        foreach ($nama as $n) {
            try {
                $res = Http::timeout(30)->get("https://docs.google.com/spreadsheets/d/$id/gviz/tq", [
                    'tqx' => 'out:csv', 'sheet' => $n, 'headers' => 1,
                ]);
            } catch (\Throwable $e) {
                $this->error('Tidak bisa terhubung ke Google Sheet: ' . $e->getMessage());

                return null;
            }

            $isi = $res->body();
            if (! $res->successful() || str_starts_with(ltrim($isi), '<')) {
                if ($n === 'interpretasi') {
                    $tab[$n] = null; // tab ini boleh belum ada
                    continue;
                }
                $this->error("Tab '$n' tidak bisa dibaca. Pastikan nama tab benar dan Sheet dibagikan sebagai "
                    . "'Siapa saja yang memiliki link' dengan peran Pelihat (Viewer).");

                return null;
            }

            $tab[$n] = $this->csvKeBaris($isi);
        }

        return $tab;
    }

    private function csvKeBaris(string $isi): array
    {
        $h = fopen('php://temp', 'r+');
        fwrite($h, $isi);
        rewind($h);

        $baris = [];
        while (($r = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
            $baris[] = $r;
        }
        fclose($h);

        return $baris;
    }

    // ------------------------------------------------------------------
    // Pembantu database
    // ------------------------------------------------------------------

    // Bentuk pertanyaan di database dibuat sama dengan bentuk dari Sheet, untuk dibandingkan.
    private function pertanyaanDariDb(Formulir $formulir): array
    {
        return $formulir->pertanyaan()->with('pilihan')->get()->map(fn ($p) => [
            'no'       => $p->sort_order,
            'subskala' => $p->subskala,
            'teks'     => $p->pertanyaan_text,
            'kritis'   => $p->is_critical,
            'pilihan'  => $p->pilihan->map(fn ($o) => ['label' => $o->label, 'poin' => $o->points])->all(),
        ])->all();
    }

    private function hapusPertanyaan(Formulir $formulir): void
    {
        $ids = $formulir->pertanyaan()->pluck('id');
        PilihanJawaban::whereIn('pertanyaan_id', $ids)->delete();
        Pertanyaan::whereIn('id', $ids)->delete();
    }

    private function isiPertanyaan(Formulir $formulir, array $daftar): void
    {
        foreach ($daftar as $p) {
            $pertanyaan = Pertanyaan::create([
                'formulir_id'     => $formulir->id,
                'sort_order'      => $p['no'],
                'subskala'        => $p['subskala'],
                'pertanyaan_text' => $p['teks'],
                'is_required'     => true,
                'is_critical'     => $p['kritis'],
            ]);

            foreach ($p['pilihan'] as $urut => $o) {
                PilihanJawaban::create([
                    'pertanyaan_id' => $pertanyaan->id,
                    'sort_order'    => $urut + 1,
                    'label'         => $o['label'],
                    'points'        => $o['poin'],
                ]);
            }
        }
    }
}
