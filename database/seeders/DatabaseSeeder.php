<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Jalankan seeder role, akun demo, serta master awal M1 dan M2 secara berurutan.
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DemoUserSeeder::class,
            LokasiSeeder::class,
            KategoriSeeder::class,
        ]);
    }
}
