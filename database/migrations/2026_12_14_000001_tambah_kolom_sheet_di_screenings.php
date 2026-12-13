<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screenings', function (Blueprint $table) {
            $table->dateTime('sheet_dikirim_at')->nullable()->after('has_critical'); // kapan masuk ke Google Sheet
            $table->text('sheet_galat')->nullable()->after('sheet_dikirim_at');      // alasan gagal (bila ada)
            $table->index('sheet_dikirim_at');
        });
    }

    public function down(): void
    {
        Schema::table('screenings', function (Blueprint $table) {
            $table->dropIndex(['sheet_dikirim_at']);
            $table->dropColumn(['sheet_dikirim_at', 'sheet_galat']);
        });
    }
};
