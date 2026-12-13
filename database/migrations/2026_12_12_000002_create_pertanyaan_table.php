<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertanyaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulir_id')->constrained('formulir');
            $table->unsignedSmallInteger('sort_order');
            $table->string('subskala', 50)->nullable();     // untuk SDQ (emosional, perilaku, dst.)
            $table->text('pertanyaan_text');
            $table->boolean('is_required')->default(true);
            $table->boolean('is_critical')->default(false); // pertanyaan sensitif
            $table->timestamps();

            $table->unique(['formulir_id', 'sort_order'], 'uq_pertanyaan_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertanyaan');
    }
};
