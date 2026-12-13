<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screenings', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();          // dipakai di URL hasil, bukan id berurutan
            $table->foreignId('formulir_id')->constrained('formulir');

            // Pengisi
            $table->string('nama_pengisi', 150);
            $table->text('alamat');
            $table->date('tanggal_lahir');
            $table->unsignedSmallInteger('usia');
            $table->string('peran_pengisi', 30);          // ibu_hamil, diri_sendiri, ibu, ayah, wali, pengasuh, guru
            $table->string('no_hp', 20)->nullable();

            // Anak (hanya untuk SDQ)
            $table->string('nama_anak', 150)->nullable();
            $table->date('tanggal_lahir_anak')->nullable();
            $table->unsignedSmallInteger('usia_anak')->nullable();

            // Hasil
            $table->dateTime('consent_at');
            $table->dateTime('submitted_at');
            $table->decimal('total_score', 8, 2)->nullable();
            $table->json('score_details')->nullable();    // skor per subskala
            $table->string('status', 30)->nullable();     // snapshot status (normal/perlu_perhatian/perlu_rujukan)
            $table->boolean('has_critical')->default(false);
            $table->text('interpretasi')->nullable();     // snapshot saat submit
            $table->text('follow_up')->nullable();        // snapshot saat submit
            $table->timestamps();

            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screenings');
    }
};
