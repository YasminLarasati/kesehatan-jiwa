<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilihan_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertanyaan_id')->constrained('pertanyaan');
            $table->unsignedSmallInteger('sort_order');
            $table->string('label');
            $table->decimal('points', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['pertanyaan_id', 'sort_order'], 'uq_pilihan_urutan');
            // dipakai oleh foreign key komposit di screening_answers
            $table->unique(['pertanyaan_id', 'id'], 'uq_pilihan_pertanyaan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilihan_jawaban');
    }
};
