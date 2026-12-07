<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel M3 tempat_penyimpanans yang terhubung ke tabel M1 lokasis.
    public function up(): void
    {
        Schema::create('tempat_penyimpanans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lokasi_id')
                ->constrained('lokasis')
                ->restrictOnDelete();
            $table->string('nama_tempat', 100);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['lokasi_id', 'nama_tempat']);
        });
    }

    // Hapus tabel M3 tempat_penyimpanans saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('tempat_penyimpanans');
    }
};
