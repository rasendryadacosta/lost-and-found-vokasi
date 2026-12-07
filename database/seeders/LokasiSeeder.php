<?php

namespace Database\Seeders;

use App\Models\Lokasi;
use Illuminate\Database\Seeder;

class LokasiSeeder extends Seeder
{
    // Isi data awal M1 Lokasi Fakultas Vokasi UNAIR (Gedung A, Gedung B, dan Gedung C).
    public function run(): void
    {
        $gedungs = [
            'Gedung A',
            'Gedung B',
            'Gedung C',
        ];

        foreach ($gedungs as $namaGedung) {
            Lokasi::query()->updateOrCreate(
                ['nama_gedung' => $namaGedung],
                ['is_active' => true]
            );
        }
    }
}
