<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_id')->constrained('screenings')->cascadeOnDelete();
            $table->unsignedBigInteger('pertanyaan_id');
            $table->unsignedBigInteger('pilihan_jawaban_id');
            $table->decimal('points_awarded', 8, 2)->nullable(); // snapshot poin saat submit
            $table->timestamps();

            $table->unique(['screening_id', 'pertanyaan_id'], 'uq_jawaban_per_pertanyaan');

            // Memastikan pilihan memang milik pertanyaan tersebut
            $table->foreign(['pertanyaan_id', 'pilihan_jawaban_id'], 'fk_jawaban_pilihan')
                ->references(['pertanyaan_id', 'id'])
                ->on('pilihan_jawaban');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_answers');
    }
};
