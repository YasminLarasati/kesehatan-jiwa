<?php

namespace App\Console\Commands;

use App\Models\Screening;
use App\Models\ScreeningAnswer;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BersihkanScreening extends Command
{
    use ConfirmableTrait;

    protected $signature = 'screening:bersihkan
                            {--sebelum= : Hanya hapus hasil SEBELUM tanggal ini (dd/mm/yyyy). Kosongkan untuk menghapus SEMUA}
                            {--cek : Hanya menampilkan apa yang akan dihapus, tanpa menghapus}
                            {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus hasil screening percobaan beserta jawabannya. Pertanyaan, formulir, dan akun petugas TIDAK disentuh';

    public function handle(): int
    {
        // --- batas tanggal (opsional) ---
        $batas = null;
        if ($teks = $this->option('sebelum')) {
            $tgl = \DateTime::createFromFormat('!d/m/Y', $teks);
            if (! $tgl || $tgl->format('d/m/Y') !== $teks) {
                $this->error('Format --sebelum harus dd/mm/yyyy, contoh: --sebelum=14/12/2026');

                return self::FAILURE;
            }
            $batas = Carbon::instance($tgl)->startOfDay();
        }

        $query = Screening::query();
        if ($batas) {
            $query->where('submitted_at', '<', $batas);
        }

        $jumlah = (clone $query)->count();
        if ($jumlah === 0) {
            $this->info('Tidak ada hasil screening yang cocok. Tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        $jumlahJawaban = ScreeningAnswer::whereIn('screening_id', (clone $query)->select('id'))->count();
        $tertua  = Carbon::parse((clone $query)->min('submitted_at'))->format('d/m/Y H:i');
        $terbaru = Carbon::parse((clone $query)->max('submitted_at'))->format('d/m/Y H:i');

        $this->table(['Akan dihapus', ''], [
            ['Hasil screening', $jumlah],
            ['Jawaban per pertanyaan', $jumlahJawaban],
            ['Hasil paling lama', $tertua],
            ['Hasil paling baru', $terbaru],
            ['Cakupan', $batas ? 'sebelum ' . $batas->format('d/m/Y') : 'SEMUA hasil'],
        ]);
        $this->line('Tidak ikut dihapus: formulir, pertanyaan, interpretasi, dan akun petugas.');

        if ($this->option('cek')) {
            $this->info('Mode --cek: tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        // Di lingkungan produksi Laravel meminta konfirmasi tambahan (kecuali --force).
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }
        if (! $this->option('force') && $this->ask('Data yang dihapus TIDAK BISA dikembalikan. Ketik HAPUS (huruf besar semua) untuk melanjutkan') !== 'HAPUS') {
            $this->warn('Dibatalkan. Tidak ada yang dihapus.');

            return self::FAILURE;
        }

        // --- hapus ---
        if ($batas === null) {
            // Semua: kosongkan tabel sekaligus, nomor urut kembali mulai dari 1.
            Schema::disableForeignKeyConstraints();
            try {
                ScreeningAnswer::truncate();
                Screening::truncate();
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        } else {
            DB::transaction(function () use ($batas) {
                $ids = Screening::where('submitted_at', '<', $batas)->select('id');
                ScreeningAnswer::whereIn('screening_id', $ids)->delete();
                Screening::where('submitted_at', '<', $batas)->delete();
            });
        }

        Log::warning('Pembersihan data screening dijalankan', [
            'hasil' => $jumlah, 'jawaban' => $jumlahJawaban, 'sebelum' => $batas?->toDateString(),
        ]);

        $this->info("Selesai: $jumlah hasil dan $jumlahJawaban jawaban dihapus.");
        $this->warn('Baris di Google Sheet TIDAK ikut terhapus. Hapus manual: pilih baris 2 sampai terakhir di tab Hasil, klik kanan, Hapus baris. Baris 1 (judul kolom) dibiarkan.');

        return self::SUCCESS;
    }
}
