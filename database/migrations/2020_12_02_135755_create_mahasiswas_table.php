<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique(); // satu akun satu pendaftaran
            $table->enum('status', ['terdaftar', 'terverifikasi', 'voted'])->default('terdaftar');
            $table->date('verified_at')->nullable();
            $table->string('file_url');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswas');
    }
};
