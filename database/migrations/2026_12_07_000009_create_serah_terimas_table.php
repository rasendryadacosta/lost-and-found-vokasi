<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel T5 serah_terimas untuk mencatat penyerahan barang ke pemilik sesuai docs/ERD.md.
    public function up(): void
    {
        Schema::create('serah_terimas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('klaim_id')
                ->unique()
                ->constrained('klaims')
                ->restrictOnDelete();
            $table->foreignId('laporan_penemuan_id')
                ->unique()
                ->constrained('laporan_penemuans')
                ->restrictOnDelete();
            $table->foreignId('handed_over_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_penerima');
            $table->string('kontak_penerima', 30)->nullable();
            $table->timestamp('waktu_serah_terima');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    // Hapus tabel serah_terimas saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('serah_terimas');
    }
};
