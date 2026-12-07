<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel T4 klaims untuk pengajuan dan pemeriksaan klaim kepemilikan sesuai docs/ERD.md.
    public function up(): void
    {
        Schema::create('klaims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_penemuan_id')
                ->constrained('laporan_penemuans')
                ->restrictOnDelete();
            $table->foreignId('detail_laporan_kehilangan_id')
                ->nullable()
                ->constrained('detail_laporan_kehilangans')
                ->nullOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pengklaim');
            $table->string('kontak_pengklaim', 30)->nullable();
            $table->text('ciri_khusus_bukti');
            $table->string('foto_bukti_path')->nullable();
            $table->string('status', 30)->default('diajukan');
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('waktu_verifikasi')->nullable();
            $table->text('catatan_pemeriksaan')->nullable();
            $table->timestamps();
        });

        // Cegah lebih dari satu klaim disetujui untuk satu barang temuan di level database.
        DB::statement(
            "CREATE UNIQUE INDEX klaims_one_approved_per_temuan
            ON klaims (laporan_penemuan_id)
            WHERE status IN ('disetujui', 'selesai')"
        );
    }

    // Hapus tabel klaims saat rollback, indeks parsial ikut terhapus bersama tabelnya.
    public function down(): void
    {
        Schema::dropIfExists('klaims');
    }
};
