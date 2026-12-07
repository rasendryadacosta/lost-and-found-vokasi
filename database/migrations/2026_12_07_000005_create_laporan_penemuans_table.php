<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel transaksi T2 laporan_penemuans sesuai urutan migration di docs/ERD.md.
    public function up(): void
    {
        Schema::create('laporan_penemuans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('lokasi_id')->constrained('lokasis')->restrictOnDelete();
            $table->foreignId('kategori_id')->constrained('kategoris')->restrictOnDelete();
            $table->string('nama_barang', 150);
            $table->text('deskripsi')->nullable();
            $table->string('detail_lokasi', 255);
            $table->timestamp('waktu_ditemukan');
            $table->string('foto_path')->nullable();
            $table->string('nama_penemu', 255);
            $table->string('kontak_penemu', 30)->nullable();
            $table->string('status', 40)->default('menunggu_dititipkan');
            $table->timestamps();

            $table->index(['status', 'waktu_ditemukan']);
        });
    }

    // Hapus tabel laporan_penemuans saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('laporan_penemuans');
    }
};
