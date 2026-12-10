<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Pengajuan "saya menemukan barang ini" dari User lain atas barang yang dilaporkan hilang.
    public function up(): void
    {
        Schema::create('klaim_penemuan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('detail_laporan_kehilangan_id')
                ->constrained('detail_laporan_kehilangan')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('nama_penemu');
            $table->string('kontak_penemu', 30)->nullable();
            $table->string('lokasi_ditemukan')->nullable();
            $table->text('keterangan');
            $table->string('status', 30)->default('diajukan');
            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('waktu_keputusan')->nullable();
            $table->timestamps();

            $table->index(['detail_laporan_kehilangan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klaim_penemuan');
    }
};
