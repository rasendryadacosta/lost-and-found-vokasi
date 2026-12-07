<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Jalankan seeder role, akun demo, master M1–M3, serta data awal transaksi demo secara berurutan.
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DemoUserSeeder::class,
            LokasiSeeder::class,
            KategoriSeeder::class,
            TempatPenyimpananSeeder::class,
            DemoTransactionSeeder::class,
            KlaimSerahTerimaSeeder::class,
        ]);
    }
}
