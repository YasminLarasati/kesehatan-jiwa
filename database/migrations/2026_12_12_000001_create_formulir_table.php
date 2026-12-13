<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulir', function (Blueprint $table) {
            $table->id();
            $table->string('kode_form', 30);              // SDQ1, SDQ2, SRQ, IBU_HAMIL
            $table->string('versi_form', 30);             // 1.0, 1.1, dst.
            $table->string('nama_form', 150);
            $table->enum('target', ['anak', 'dewasa', 'ibu_hamil']);
            $table->unsignedTinyInteger('usia_min')->nullable();
            $table->unsignedTinyInteger('usia_max')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['kode_form', 'versi_form'], 'uq_formulir_kode_versi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formulir');
    }
};
