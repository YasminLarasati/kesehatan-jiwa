<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interpretasi_skor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulir_id')->constrained('formulir');
            $table->string('subskala', 50)->nullable();   // NULL = skor total
            $table->decimal('skor_min', 8, 2);
            $table->decimal('skor_max', 8, 2);
            $table->string('status', 30);                 // normal / perlu_perhatian / perlu_rujukan
            $table->text('interpretasi');
            $table->text('tatalaksana');
            $table->timestamps();

            $table->index(['formulir_id', 'subskala']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interpretasi_skor');
    }
};
