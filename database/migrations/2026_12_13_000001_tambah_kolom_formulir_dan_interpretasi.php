<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formulir', function (Blueprint $table) {
            $table->string('subskala_total', 100)->nullable()->after('usia_max'); // mis. "E,C,H,P"; kosong = semua soal
            $table->text('petunjuk')->nullable()->after('subskala_total');         // petunjuk pengisian
            $table->text('pesan_kritis')->nullable()->after('petunjuk');           // pesan bila soal kritis dijawab positif
        });

        Schema::table('interpretasi_skor', function (Blueprint $table) {
            $table->string('kategori', 100)->nullable()->after('status');          // nama kategori resmi (Normal, Borderline, ...)
        });
    }

    public function down(): void
    {
        Schema::table('formulir', function (Blueprint $table) {
            $table->dropColumn(['subskala_total', 'petunjuk', 'pesan_kritis']);
        });

        Schema::table('interpretasi_skor', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};
