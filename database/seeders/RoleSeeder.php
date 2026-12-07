<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    // Siapkan tiga role utama di tabel roles secara idempoten.
    public function run(): void
    {
        $roles = [
            Role::USER => 'Pelapor, penemu, dan pengklaim barang lewat web',
            Role::RESEPSIONIS => 'Petugas layanan Lost & Found di gedung Fakultas Vokasi',
            Role::ADMIN => 'Pengelola data master, akun resepsionis, dan rekap',
        ];

        foreach ($roles as $name => $description) {
            Role::query()->updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
    }
}
