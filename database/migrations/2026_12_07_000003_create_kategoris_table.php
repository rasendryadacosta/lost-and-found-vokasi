<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Siapkan tabel dasar M2 kategoris sebagai prasyarat foreign key kategori_id pada detail T1.
    public function up(): void
    {
        if (! Schema::hasTable('kategoris')) {
            Schema::create('kategoris', function (Blueprint $table): void {
                $table->id();
                $table->string('nama_kategori')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    // Hapus tabel kategoris saat rollback.
    public function down(): void
    {
        Schema::dropIfExists('kategoris');
    }
};
