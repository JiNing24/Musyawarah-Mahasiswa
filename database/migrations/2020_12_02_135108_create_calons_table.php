<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->text('nama_panggilan');
            $table->text('visi');
            $table->text('misi');
            $table->enum('jenis_calon', ['SMFT', 'BPMFT']);
            $table->string('photo_url');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calons');
    }
};
