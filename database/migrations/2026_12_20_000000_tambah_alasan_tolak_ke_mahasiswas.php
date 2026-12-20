<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Alasan penolakan verifikasi. Status tetap "terdaftar"; pendaftar yang ditolak mengunggah ulang dokumen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->string('alasan_tolak', 200)->nullable()->after('file_url');
            $table->timestamp('ditolak_at')->nullable()->after('alasan_tolak');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropColumn(['alasan_tolak', 'ditolak_at']);
        });
    }
};
