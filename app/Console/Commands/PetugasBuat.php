<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class PetugasBuat extends Command
{
    protected $signature = 'petugas:buat {email : Username/email untuk login} {--nama=Petugas Puskesmas : Nama yang ditampilkan}';

    protected $description = 'Buat akun petugas puskesmas, atau ganti password akun yang sudah ada';

    public function handle(): int
    {
        $password = (string) $this->secret('Password (minimal 10 karakter, tidak terlihat saat diketik)');

        if (mb_strlen($password) < 10) {
            $this->error('Password terlalu pendek. Minimal 10 karakter.');

            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('Ulangi password')) {
            $this->error('Kedua password tidak sama.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('nama'), 'password' => Hash::make($password)]
        );

        $this->info(($user->wasRecentlyCreated ? 'Akun dibuat: ' : 'Password diperbarui: ') . $user->email);

        return self::SUCCESS;
    }
}
