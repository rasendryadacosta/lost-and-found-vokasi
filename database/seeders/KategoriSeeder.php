<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    // Isi data awal M2 Kategori Barang agar form T1 bisa langsung dipakai dan diuji.
    public function run(): void
    {
        $kategoris = [
            'Elektronik',
            'Kartu & Dokumen',
            'Tas & Dompet',
            'Botol Minum & Perlengkapan',
            'Aksesori',
            'Kunci',
            'Lainnya',
        ];

        foreach ($kategoris as $namaKategori) {
            Kategori::query()->updateOrCreate(
                ['nama_kategori' => $namaKategori],
                ['is_active' => true]
            );
        }
    }
}
