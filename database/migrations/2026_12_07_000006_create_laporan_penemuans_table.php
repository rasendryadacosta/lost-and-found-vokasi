<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel prasyarat T2 laporan_penemuans sesuai docs/ERD.md agar alur T3 dapat berjalan dan diuji.
    public function up(): void
    {
        Schema::create('laporan_penemuans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('lokasi_id')
                ->constrained('lokasis')
                ->restrictOnDelete();
            $table->foreignId('kategori_id')
                ->constrained('kategoris')
                ->restrictOnDelete();
            $table->string('nama_barang');
            $table->text('deskripsi')->nullable();
            $table->string('detail_lokasi');
            $table->timestamp('waktu_ditemukan');
            $table->string('foto_path')->nullable();
            $table->string('nama_penemu');
            $table->string('kontak_penemu', 30)->nullable();
            $table->string('status', 30)->default('menunggu_dititipkan');
            $table->timestamps();
        });
    }

    // Hapus tabel laporan_penemuans saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('laporan_penemuans');
    }
};
