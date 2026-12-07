<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Siapkan tabel dasar M2 kategori sebagai prasyarat foreign key kategori_id pada detail T1.
    public function up(): void
    {
        if (! Schema::hasTable('kategori')) {
            Schema::create('kategori', function (Blueprint $table): void {
                $table->id();
                $table->string('nama_kategori')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    // Hapus tabel kategori saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('kategori');
    }
};
