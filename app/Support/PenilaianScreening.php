<?php

namespace App\Support;

/**
 * Menghitung skor screening dan mencocokkannya dengan aturan interpretasi.
 * Murni PHP (tidak menyentuh database), data masuk dan keluar berupa array.
 *
 * Aturan (sesuai pedoman puskesmas):
 *  - Skor = jumlah poin dari pilihan yang dipilih.
 *  - Skor total hanya menjumlah subskala yang tercantum di subskala_total (SDQ: E,C,H,P tanpa Pro).
 *    Kalau subskala_total kosong, semua pertanyaan dijumlah.
 *  - Skor per subskala dihitung untuk setiap subskala (dipakai SRQ per kelompok soal).
 *  - Pertanyaan kritis yang dijawab dengan poin > 0 menandai hasil sebagai kritis.
 */
class PenilaianScreening
{
    private const URUTAN_STATUS = ['normal' => 0, 'perlu_perhatian' => 1, 'perlu_rujukan' => 2];

    /**
     * @param array $formulir [
     *     'subskala_total' => string[],
     *     'pertanyaan'     => [['id','no','subskala','kritis','wajib','pilihan'=>[['id','poin']]]],
     *     'interpretasi'   => [['subskala','skor_min','skor_max','status','kategori','interpretasi','tatalaksana']],
     * ]
     * @param array<int,int> $jawaban pertanyaan_id => pilihan_jawaban_id
     */
    public function hitung(array $formulir, array $jawaban): array
    {
        $daftarTotal = $formulir['subskala_total'] ?? [];

        // Semua subskala dimulai dari 0 supaya tetap tampil walau skornya 0.
        $perSubskala = [];
        foreach ($formulir['pertanyaan'] as $p) {
            if ($p['subskala'] !== null) {
                $perSubskala[$p['subskala']] = 0.0;
            }
        }

        $total = 0.0;
        $dinilai = [];
        $belumDijawab = [];
        $soalKritis = [];

        foreach ($formulir['pertanyaan'] as $p) {
            $idDipilih = (int) ($jawaban[$p['id']] ?? 0);

            // Pilihan hanya dianggap sah kalau memang milik pertanyaan ini.
            $dipilih = null;
            foreach ($p['pilihan'] as $o) {
                if ($idDipilih !== 0 && (int) $o['id'] === $idDipilih) {
                    $dipilih = $o;
                    break;
                }
            }

            if ($dipilih === null) {
                if ($p['wajib']) {
                    $belumDijawab[] = $p['no'];
                }
                continue;
            }

            $poin = (float) $dipilih['poin'];
            $dinilai[$p['id']] = ['pilihan_id' => (int) $dipilih['id'], 'poin' => $poin];

            if ($p['subskala'] !== null) {
                $perSubskala[$p['subskala']] += $poin;
            }
            if (! $daftarTotal || in_array($p['subskala'], $daftarTotal, true)) {
                $total += $poin;
            }
            if ($p['kritis'] && $poin > 0) {
                $soalKritis[] = $p['no'];
            }
        }

        // Cocokkan skor dengan aturan interpretasi (skor total lebih dulu, lalu per subskala).
        $kelompok = [];
        foreach ($formulir['interpretasi'] as $r) {
            $kelompok[$r['subskala'] ?? ''][] = $r;
        }
        uksort($kelompok, fn ($a, $b) => ((string) $a === '' ? 0 : 1) <=> ((string) $b === '' ? 0 : 1));

        $hasil = [];
        foreach ($kelompok as $sub => $baris) {
            $sub = (string) $sub;
            $skor = $sub === '' ? $total : ($perSubskala[$sub] ?? 0.0);
            $cocok = $this->pilihBaris($baris, $skor);
            if ($cocok === null) {
                continue;
            }
            $hasil[] = [
                'subskala'     => $sub === '' ? null : $sub,
                'label'        => $sub === '' ? 'Skor total' : $sub,
                'skor'         => $skor,
                'status'       => $cocok['status'],
                'kategori'     => $cocok['kategori'] ?? null,
                'interpretasi' => $cocok['interpretasi'],
                'tatalaksana'  => $cocok['tatalaksana'],
            ];
        }

        // Status keseluruhan = yang terberat; hasil kritis otomatis perlu_rujukan.
        $status = null;
        foreach ($hasil as $h) {
            if ($status === null || self::URUTAN_STATUS[$h['status']] > self::URUTAN_STATUS[$status]) {
                $status = $h['status'];
            }
        }
        if ($soalKritis) {
            $status = 'perlu_rujukan';
        }

        // Ringkasan teks (disimpan di kolom interpretasi dan follow_up untuk petugas).
        // Yang ditampilkan adalah kelompok yang perlu perhatian; kalau semua normal, tampilkan semuanya.
        $relevan = array_values(array_filter($hasil, fn ($h) => $h['status'] !== 'normal')) ?: $hasil;
        $teksInterpretasi = implode("\n", array_map(
            fn ($h) => trim(($h['subskala'] ? $h['subskala'] . ': ' : '') . ($h['kategori'] ? $h['kategori'] . '. ' : '') . $h['interpretasi']),
            $relevan
        ));
        $teksTatalaksana = implode("\n\n", array_unique(array_column($relevan, 'tatalaksana')));

        return [
            'total'             => $total,
            'per_subskala'      => $perSubskala,
            'hasil'             => $hasil,
            'status'            => $status,
            'ada_kritis'        => $soalKritis !== [],
            'soal_kritis'       => $soalKritis,
            'jawaban'           => $dinilai,
            'belum_dijawab'     => $belumDijawab,
            'teks_interpretasi' => $teksInterpretasi,
            'teks_tatalaksana'  => $teksTatalaksana,
        ];
    }

    // Baris dengan skor_min terbesar yang masih <= skor. Skor desimal di sela dua rentang jatuh ke rentang bawahnya.
    private function pilihBaris(array $baris, float $skor): ?array
    {
        usort($baris, fn ($a, $b) => $a['skor_min'] <=> $b['skor_min']);

        $cocok = null;
        foreach ($baris as $r) {
            if ((float) $r['skor_min'] <= $skor + 1e-9) {
                $cocok = $r;
            } else {
                break;
            }
        }

        return $cocok;
    }
}
