<?php

namespace App\Support;

/**
 * Membaca dan memeriksa isi tab spreadsheet: formulir, pertanyaan, interpretasi.
 * Murni PHP (tidak menyentuh database) dan TIDAK menyimpan apa pun.
 * Semua kesalahan dikumpulkan dengan nomor baris, supaya petugas bisa memperbaikinya di Sheet.
 */
class FormulirSheetParser
{
    public const TARGET = ['anak', 'dewasa', 'ibu_hamil'];
    public const STATUS = ['normal', 'perlu_perhatian', 'perlu_rujukan'];
    private const MAKS_PILIHAN = 8;

    private array $galat = [];
    private array $peringatan = [];

    /**
     * @param  array<int, array<int, mixed>>       $barisFormulir      baris-baris tab formulir (baris 1 = judul kolom)
     * @param  array<int, array<int, mixed>>       $barisPertanyaan    baris-baris tab pertanyaan
     * @param  array<int, array<int, mixed>>|null  $barisInterpretasi  baris-baris tab interpretasi (null = tab tidak ada)
     * @return array{forms: array, galat: string[], peringatan: string[]}
     */
    public function parse(array $barisFormulir, array $barisPertanyaan, ?array $barisInterpretasi = null): array
    {
        $this->galat = [];
        $this->peringatan = [];

        $formulir = $this->bacaFormulir($barisFormulir);
        $this->bacaPertanyaan($barisPertanyaan, $formulir);
        $this->bacaInterpretasi($barisInterpretasi, $formulir);

        // Formulir tanpa pertanyaan tidak diimpor.
        foreach ($formulir as $kunci => $f) {
            if (count($f['pertanyaan']) === 0) {
                $this->peringatan[] = "Formulir {$f['kode_form']} versi {$f['versi_form']} belum punya pertanyaan, jadi dilewati.";
                unset($formulir[$kunci]);
            }
        }

        $this->periksaSkor($formulir);

        return ['forms' => $formulir, 'galat' => $this->galat, 'peringatan' => $this->peringatan];
    }

    /**
     * Sidik jari isi pertanyaan + pilihan + poin. Dipakai untuk mengetahui apakah isi formulir
     * di Sheet berbeda dari yang ada di database. Bentuk data harus sama di kedua sisi.
     */
    public static function sidikJari(array $pertanyaan): string
    {
        $norm = array_map(fn ($p) => [
            'no'       => (int) $p['no'],
            'subskala' => ($p['subskala'] ?? '') === '' ? null : (string) $p['subskala'],
            'teks'     => (string) $p['teks'],
            'kritis'   => (bool) $p['kritis'],
            'pilihan'  => array_map(fn ($o) => [
                'label' => (string) $o['label'],
                'poin'  => round((float) $o['poin'], 2),
            ], array_values($p['pilihan'])),
        ], array_values($pertanyaan));

        usort($norm, fn ($a, $b) => $a['no'] <=> $b['no']);

        return md5(json_encode($norm, JSON_UNESCAPED_UNICODE));
    }

    // ------------------------------------------------------------------
    // Tab formulir
    // ------------------------------------------------------------------

    private function bacaFormulir(array $baris): array
    {
        $tabel = $this->tabel($baris, 'formulir', ['kode_form', 'versi', 'nama_form', 'target']);
        $hasil = [];

        foreach ($tabel ?? [] as $r) {
            $b = $r['_baris'];
            $kode = $r['kode_form'];
            $versi = $r['versi'];

            if ($kode === '' || $versi === '') {
                $this->galat[] = "Tab formulir baris $b: kode_form dan versi harus diisi.";
                continue;
            }
            $kunci = $kode . '|' . $versi;
            if (isset($hasil[$kunci])) {
                $this->galat[] = "Tab formulir baris $b: kode_form $kode versi $versi muncul lebih dari sekali.";
                continue;
            }
            if ($r['nama_form'] === '') {
                $this->galat[] = "Tab formulir baris $b: nama_form harus diisi.";
            }
            if (! in_array($r['target'], self::TARGET, true)) {
                $this->galat[] = "Tab formulir baris $b: target harus salah satu dari " . implode(', ', self::TARGET) . " (tertulis: '{$r['target']}').";
            }

            $min = $this->usia($r['usia_min'] ?? '', "Tab formulir baris $b: usia_min");
            $max = $this->usia($r['usia_max'] ?? '', "Tab formulir baris $b: usia_max");
            if ($min !== null && $max !== null && $min > $max) {
                $this->galat[] = "Tab formulir baris $b: usia_min ($min) lebih besar dari usia_max ($max).";
            }

            $hasil[$kunci] = [
                'kode_form'    => $kode,
                'versi_form'   => $versi,
                'nama_form'    => $r['nama_form'],
                'target'       => $r['target'],
                'usia_min'     => $min,
                'usia_max'     => $max,
                'subskala_total' => ($d = $this->daftarKoma($r['subskala_total'] ?? '')) ? implode(',', $d) : null,
                'petunjuk'     => $this->kosongJadiNull($r['petunjuk'] ?? ''),
                'pesan_kritis' => $this->kosongJadiNull($r['pesan_kritis'] ?? ''),
                'pertanyaan'   => [],
                'interpretasi' => [],
            ];
        }

        return $hasil;
    }

    private function usia(string $nilai, string $label): ?int
    {
        if ($nilai === '') {
            return null;
        }
        $angka = $this->angka($nilai);
        if ($angka === null || $angka < 0 || floor($angka) != $angka) {
            $this->galat[] = "$label harus berupa bilangan bulat atau dikosongkan (tertulis: '$nilai').";

            return null;
        }

        return (int) $angka;
    }

    // ------------------------------------------------------------------
    // Tab pertanyaan
    // ------------------------------------------------------------------

    private function bacaPertanyaan(array $baris, array &$formulir): void
    {
        $tabel = $this->tabel($baris, 'pertanyaan', [
            'kode_form', 'no', 'pertanyaan', 'pilihan_1', 'poin_1', 'pilihan_2', 'poin_2',
        ]);

        foreach ($tabel ?? [] as $r) {
            $b = $r['_baris'];
            $kunci = $this->cariFormulir($formulir, $r['kode_form'], $r['versi'] ?? '', "Tab pertanyaan baris $b");
            if ($kunci === null) {
                continue;
            }

            $no = $this->angka($r['no']);
            if ($no === null || $no < 1 || floor($no) != $no) {
                $this->galat[] = "Tab pertanyaan baris $b: kolom no harus bilangan bulat mulai dari 1 (tertulis: '{$r['no']}').";
                continue;
            }
            if ($r['pertanyaan'] === '') {
                $this->galat[] = "Tab pertanyaan baris $b: teks pertanyaan kosong.";
            }

            $kritis = false;
            $k = strtolower($r['kritis'] ?? '');
            if (in_array($k, ['ya', 'y', '1', 'true'], true)) {
                $kritis = true;
            } elseif (! in_array($k, ['', 'tidak', 't', '0', 'false'], true)) {
                $this->galat[] = "Tab pertanyaan baris $b: kolom kritis harus 'Ya' atau 'Tidak' (tertulis: '{$r['kritis']}').";
            }

            $pilihan = [];
            $galatSebelum = count($this->galat);
            for ($n = 1; $n <= self::MAKS_PILIHAN; $n++) {
                if (! array_key_exists("pilihan_$n", $r) && ! array_key_exists("poin_$n", $r)) {
                    continue;
                }
                $label = $r["pilihan_$n"] ?? '';
                $poinMentah = $r["poin_$n"] ?? '';

                if ($label === '' && $poinMentah === '') {
                    continue;
                }
                if ($label === '') {
                    $this->galat[] = "Tab pertanyaan baris $b: poin_$n terisi tetapi pilihan_$n kosong.";
                    continue;
                }
                $poin = $this->angka($poinMentah);
                if ($poinMentah === '') {
                    $this->galat[] = "Tab pertanyaan baris $b: poin_$n kosong untuk pilihan '$label'.";
                    continue;
                }
                if ($poin === null) {
                    $this->galat[] = "Tab pertanyaan baris $b: poin_$n harus berupa angka (tertulis: '$poinMentah').";
                    continue;
                }
                $pilihan[] = ['label' => $label, 'poin' => $poin];
            }
            // Pesan ini hanya perlu muncul bila tidak ada pesan poin/pilihan yang lebih spesifik.
            if (count($pilihan) < 2 && count($this->galat) === $galatSebelum) {
                $this->galat[] = "Tab pertanyaan baris $b: minimal harus ada 2 pilihan jawaban lengkap dengan poin.";
            }

            $formulir[$kunci]['pertanyaan'][] = [
                'no'       => (int) $no,
                'subskala' => ($r['subskala'] ?? '') === '' ? null : $r['subskala'],
                'teks'     => $r['pertanyaan'],
                'kritis'   => $kritis,
                'pilihan'  => $pilihan,
                '_baris'   => $b,
            ];
        }

        // Urutan nomor per formulir harus 1, 2, 3, ... tanpa ganda dan tanpa loncat.
        foreach ($formulir as $kunci => $f) {
            $daftar = $f['pertanyaan'];
            usort($daftar, fn ($x, $y) => $x['no'] <=> $y['no']);
            $formulir[$kunci]['pertanyaan'] = $daftar;

            $nomor = array_column($daftar, 'no');
            $ganda = array_keys(array_filter(array_count_values($nomor), fn ($c) => $c > 1));
            if ($ganda) {
                $this->galat[] = "Formulir {$f['kode_form']} versi {$f['versi_form']}: nomor pertanyaan ganda: " . implode(', ', $ganda) . '.';
            } elseif ($nomor && $nomor !== range(1, count($nomor))) {
                $this->galat[] = "Formulir {$f['kode_form']} versi {$f['versi_form']}: nomor pertanyaan harus berurutan 1 sampai " . count($nomor) . ' tanpa loncat.';
            }

            $adaSub = count(array_filter($daftar, fn ($p) => $p['subskala'] !== null));
            if ($adaSub > 0 && $adaSub < count($daftar)) {
                $this->peringatan[] = "Formulir {$f['kode_form']}: hanya sebagian pertanyaan yang punya subskala ($adaSub dari " . count($daftar) . ').';
            }
        }
    }

    // ------------------------------------------------------------------
    // Tab interpretasi (boleh belum ada)
    // ------------------------------------------------------------------

    private function bacaInterpretasi(?array $baris, array &$formulir): void
    {
        $wajib = ['kode_form', 'skor_min', 'skor_max', 'status', 'interpretasi', 'tatalaksana'];

        if ($baris === null || ! $this->kepalaCocok($baris, $wajib)) {
            $this->peringatan[] = 'Tab interpretasi belum ada atau belum lengkap, jadi dilewati (interpretasi di database tidak diubah).';

            return;
        }

        $tabel = $this->tabel($baris, 'interpretasi', $wajib) ?? [];
        if (count($tabel) === 0) {
            $this->peringatan[] = 'Tab interpretasi masih kosong, jadi dilewati.';

            return;
        }

        foreach ($tabel as $r) {
            $b = $r['_baris'];
            $kunci = $this->cariFormulir($formulir, $r['kode_form'], $r['versi'] ?? '', "Tab interpretasi baris $b");
            if ($kunci === null) {
                continue;
            }

            $min = $this->angka($r['skor_min']);
            $max = $this->angka($r['skor_max']);
            if ($min === null || $max === null) {
                $this->galat[] = "Tab interpretasi baris $b: skor_min dan skor_max harus berupa angka.";
                continue;
            }
            if ($min > $max) {
                $this->galat[] = "Tab interpretasi baris $b: skor_min ($min) lebih besar dari skor_max ($max).";
            }
            if (! in_array($r['status'], self::STATUS, true)) {
                $this->galat[] = "Tab interpretasi baris $b: status harus salah satu dari " . implode(', ', self::STATUS) . " (tertulis: '{$r['status']}').";
            }
            if ($r['interpretasi'] === '' || $r['tatalaksana'] === '') {
                $this->galat[] = "Tab interpretasi baris $b: interpretasi dan tatalaksana harus diisi.";
            }

            $formulir[$kunci]['interpretasi'][] = [
                'subskala'     => ($r['subskala'] ?? '') === '' ? null : $r['subskala'],
                'skor_min'     => $min,
                'skor_max'     => $max,
                'status'       => $r['status'],
                'kategori'     => $this->kosongJadiNull($r['kategori'] ?? ''),
                'interpretasi' => $r['interpretasi'],
                'tatalaksana'  => $r['tatalaksana'],
                '_baris'       => $b,
            ];
        }

        // Rentang skor untuk formulir dan subskala yang sama tidak boleh saling tumpang tindih.
        foreach ($formulir as $f) {
            $kelompok = [];
            foreach ($f['interpretasi'] as $i) {
                $kelompok[$i['subskala'] ?? '(total)'][] = $i;
            }
            foreach ($kelompok as $sub => $daftar) {
                usort($daftar, fn ($x, $y) => $x['skor_min'] <=> $y['skor_min']);
                for ($n = 1; $n < count($daftar); $n++) {
                    if ($daftar[$n]['skor_min'] <= $daftar[$n - 1]['skor_max']) {
                        $this->galat[] = "Interpretasi {$f['kode_form']} ($sub): rentang skor pada baris {$daftar[$n - 1]['_baris']} dan {$daftar[$n]['_baris']} saling tumpang tindih.";
                    }
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------

    // Pemeriksaan silang: subskala_total, subskala di interpretasi, kelengkapan rentang skor, pesan kritis.
    private function periksaSkor(array $formulir): void
    {
        foreach ($formulir as $f) {
            $nama = "{$f['kode_form']} versi {$f['versi_form']}";
            $pertanyaan = $f['pertanyaan'];
            $subAda = array_values(array_unique(array_filter(array_column($pertanyaan, 'subskala'), fn ($s) => $s !== null)));
            $daftarTotal = $this->daftarKoma($f['subskala_total']);

            // subskala_total hanya boleh memuat subskala yang benar-benar ada.
            foreach ($daftarTotal as $s) {
                if (! in_array($s, $subAda, true)) {
                    $this->galat[] = "Formulir $nama: subskala_total memuat '$s', tetapi tidak ada pertanyaan dengan subskala itu"
                        . ($subAda ? ' (subskala yang ada: ' . implode(', ', $subAda) . ').' : '.');
                }
            }

            // Pertanyaan kritis sebaiknya punya pesan bantuan.
            if (array_filter($pertanyaan, fn ($p) => $p['kritis']) && $f['pesan_kritis'] === null) {
                $this->peringatan[] = "Formulir $nama punya pertanyaan kritis, tetapi pesan_kritis di tab formulir kosong (nanti dipakai pesan bawaan).";
            }

            // Kelompokkan interpretasi menurut subskala ('' = skor total).
            $kelompok = [];
            foreach ($f['interpretasi'] as $i) {
                if ($i['subskala'] !== null && ! in_array($i['subskala'], $subAda, true)) {
                    $this->galat[] = "Interpretasi $nama baris {$i['_baris']}: subskala '{$i['subskala']}' tidak ada di tab pertanyaan.";
                    continue;
                }
                $kelompok[$i['subskala'] ?? ''][] = $i;
            }

            foreach ($kelompok as $sub => $daftar) {
                $sub = (string) $sub;
                if ($sub === '') {
                    $soal = $daftarTotal
                        ? array_filter($pertanyaan, fn ($p) => in_array($p['subskala'], $daftarTotal, true))
                        : $pertanyaan;
                    $label = 'skor total';
                } else {
                    $soal = array_filter($pertanyaan, fn ($p) => $p['subskala'] === $sub);
                    $label = "subskala $sub";
                }
                if (! $soal) {
                    continue;
                }

                // Skor terendah dan tertinggi yang mungkin dari poin yang ada.
                $min = 0.0;
                $maks = 0.0;
                foreach ($soal as $p) {
                    $poin = array_column($p['pilihan'], 'poin');
                    if ($poin) {
                        $min += min($poin);
                        $maks += max($poin);
                    }
                }

                usort($daftar, fn ($x, $y) => $x['skor_min'] <=> $y['skor_min']);

                if ($daftar[0]['skor_min'] > $min) {
                    $this->peringatan[] = "Interpretasi $nama ($label): skor terendah yang mungkin adalah $min, tetapi rentang interpretasi baru mulai dari {$daftar[0]['skor_min']}.";
                }
                $akhir = $daftar[count($daftar) - 1];
                if ($akhir['skor_max'] < $maks) {
                    $this->peringatan[] = "Interpretasi $nama ($label): skor tertinggi yang mungkin adalah $maks, tetapi rentang interpretasi berakhir di {$akhir['skor_max']}.";
                }
                for ($n = 1; $n < count($daftar); $n++) {
                    if ($daftar[$n]['skor_min'] - $daftar[$n - 1]['skor_max'] > 1) {
                        $this->peringatan[] = "Interpretasi $nama ($label): skor di antara {$daftar[$n - 1]['skor_max']} dan {$daftar[$n]['skor_min']} tidak punya interpretasi.";
                    }
                }
            }
        }
    }

    private function kosongJadiNull(string $v): ?string
    {
        return $v === '' ? null : $v;
    }

    // "E, C,H ,P" menjadi ['E', 'C', 'H', 'P']
    private function daftarKoma(?string $v): array
    {
        if ($v === null || $v === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $v)), fn ($s) => $s !== ''));
    }

    // Cari formulir menurut kode (dan versi bila kolom versi diisi di tab itu).
    private function cariFormulir(array $formulir, string $kode, string $versi, string $lokasi): ?string
    {
        $kandidat = array_filter($formulir, fn ($f) => $f['kode_form'] === $kode);
        if ($versi !== '') {
            $kandidat = array_filter($kandidat, fn ($f) => $f['versi_form'] === $versi);
        }

        if (count($kandidat) === 0) {
            $this->galat[] = "$lokasi: kode_form '$kode'" . ($versi !== '' ? " versi '$versi'" : '') . ' tidak ada di tab formulir.';

            return null;
        }
        if (count($kandidat) > 1) {
            $this->galat[] = "$lokasi: kode_form '$kode' punya lebih dari satu versi di tab formulir. Tambahkan kolom 'versi' di tab ini.";

            return null;
        }

        return array_key_first($kandidat);
    }

    private function kepalaCocok(array $baris, array $wajib): bool
    {
        if (! isset($baris[0])) {
            return false;
        }
        $kepala = array_map(fn ($h) => $this->namaKolom((string) $h), $baris[0]);

        return count(array_diff($wajib, $kepala)) === 0;
    }

    /** Ubah baris mentah jadi daftar baris asosiatif (kunci = judul kolom). Baris kosong dilewati. */
    private function tabel(array $baris, string $nama, array $wajib): ?array
    {
        if (count($baris) === 0) {
            $this->galat[] = "Tab $nama kosong.";

            return null;
        }

        $kepala = array_map(fn ($h) => $this->namaKolom((string) $h), $baris[0]);
        $hilang = array_diff($wajib, $kepala);
        if ($hilang) {
            $this->galat[] = "Tab $nama: kolom " . implode(', ', $hilang) . ' tidak ditemukan di baris 1.';

            return null;
        }

        $hasil = [];
        foreach (array_slice($baris, 1, null, true) as $i => $sel) {
            $sel = array_map(fn ($v) => $this->bersih((string) $v), $sel);
            if (implode('', $sel) === '') {
                continue;
            }
            $sel = array_pad(array_slice($sel, 0, count($kepala)), count($kepala), '');
            $r = array_combine($kepala, $sel);
            $r['_baris'] = $i + 1;
            $hasil[] = $r;
        }

        return $hasil;
    }

    private function namaKolom(string $h): string
    {
        $h = strtolower($this->bersih($h));

        return $h === 'versi_form' ? 'versi' : $h;
    }

    private function bersih(string $v): string
    {
        return trim(str_replace(["\xEF\xBB\xBF", "\xC2\xA0"], ['', ' '], $v));
    }

    // Menerima desimal dengan titik maupun koma (1.5 atau 1,5).
    private function angka(string $v): ?float
    {
        $v = str_replace(',', '.', trim($v));

        return is_numeric($v) ? (float) $v : null;
    }
}
