<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tambahkan kolom foto_path pada database yang sudah menjalankan migration awal tanpa kolom ini.
    public function up(): void
    {
        if (! Schema::hasColumn('detail_laporan_kehilangan', 'foto_path')) {
            Schema::table('detail_laporan_kehilangan', function (Blueprint $table): void {
                $table->string('foto_path')->nullable()->after('ciri_barang');
            });
        }
    }

    // Kolom foto_path ikut dibuat oleh migration awal, jadi rollback tidak menghapusnya.
    public function down(): void
    {
    }
};
