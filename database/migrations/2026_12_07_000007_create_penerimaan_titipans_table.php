<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel T3 penerimaan_titipans dengan constraint unik per laporan temuan untuk mencegah penerimaan ganda.
    public function up(): void
    {
        Schema::create('penerimaan_titipans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_penemuan_id')
                ->unique()
                ->constrained('laporan_penemuans')
                ->restrictOnDelete();
            $table->foreignId('tempat_penyimpanan_id')
                ->constrained('tempat_penyimpanans')
                ->restrictOnDelete();
            $table->foreignId('lokasi_id')
                ->constrained('lokasis')
                ->restrictOnDelete();
            $table->foreignId('received_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('waktu_penerimaan');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    // Hapus tabel T3 penerimaan_titipans saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('penerimaan_titipans');
    }
};
