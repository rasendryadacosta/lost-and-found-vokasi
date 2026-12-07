<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Buat tabel roles serta tambahkan role_id, phone, dan is_active pada tabel users.
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        $now = now();

        // Siapkan tiga role dasar di database agar relasi users selalu valid.
        $userRoleId = DB::table('roles')->insertGetId([
            'name' => 'user',
            'description' => 'Pelapor, penemu, dan pengklaim barang lewat web',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('roles')->insert([
            [
                'name' => 'resepsionis',
                'description' => 'Petugas layanan Lost & Found di gedung Fakultas Vokasi',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'admin',
                'description' => 'Pengelola data master, akun resepsionis, dan rekap',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // Tambah role_id nullable dulu supaya aman jika sudah ada baris akun sebelumnya.
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')
                ->nullable()
                ->after('id')
                ->constrained('roles')
                ->restrictOnDelete();
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('password');
        });

        // Isi role default user untuk baris akun yang belum memiliki role.
        DB::table('users')->whereNull('role_id')->update(['role_id' => $userRoleId]);

        // Wajibkan role_id setelah seluruh baris akun terisi.
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')->nullable(false)->change();
        });
    }

    // Hapus kolom tambahan pada users lalu hapus tabel roles saat rollback.
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['phone', 'is_active']);
        });

        Schema::dropIfExists('roles');
    }
};
