<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel M1 lokasi untuk menyimpan daftar gedung Fakultas Vokasi UNAIR.
    public function up(): void
    {
        Schema::create('lokasi', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_gedung')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    // Hapus tabel M1 lokasi saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('lokasi');
    }
};
