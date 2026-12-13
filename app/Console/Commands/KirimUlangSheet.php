<?php

namespace App\Console\Commands;

use App\Models\Screening;
use App\Support\SheetHasil;
use Illuminate\Console\Command;

class KirimUlangSheet extends Command
{
    protected $signature = 'sheet:kirim-ulang {--batas=100 : Jumlah maksimal yang dikirim sekali jalan}';

    protected $description = 'Kirim ke Google Sheet semua hasil screening yang belum terkirim';

    public function handle(): int
    {
        if (! SheetHasil::aktif()) {
            $this->error('Belum diatur. Isi PUSKESMAS_SHEET_HASIL_URL dan PUSKESMAS_SHEET_HASIL_TOKEN di file .env, lalu jalankan: php artisan config:clear');

            return self::FAILURE;
        }

        $antrean = Screening::whereNull('sheet_dikirim_at')->orderBy('id')->limit((int) $this->option('batas'))->get();

        if ($antrean->isEmpty()) {
            $this->info('Semua hasil sudah terkirim ke Google Sheet.');

            return self::SUCCESS;
        }

        $pengirim = new SheetHasil();
        $berhasil = 0;
        $gagal = 0;

        foreach ($antrean as $s) {
            if ($pengirim->kirim($s)) {
                $berhasil++;
                $this->line("  OK    #{$s->id} {$s->nama_pengisi}");
            } else {
                $gagal++;
                $this->warn("  GAGAL #{$s->id} {$s->nama_pengisi}: " . ($s->fresh()->sheet_galat ?? '-'));
            }
        }

        $this->info("Selesai: $berhasil terkirim, $gagal gagal.");

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
