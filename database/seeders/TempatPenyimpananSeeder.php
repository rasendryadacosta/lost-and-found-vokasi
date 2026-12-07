<?php

namespace Database\Seeders;

use App\Models\Lokasi;
use App\Models\TempatPenyimpanan;
use Illuminate\Database\Seeder;

class TempatPenyimpananSeeder extends Seeder
{
    // Isi data awal M3 Tempat Penyimpanan di Gedung A, Gedung B, dan Gedung C Fakultas Vokasi UNAIR.
    public function run(): void
    {
        $placesByGedung = [
            'Gedung A' => [
                ['nama_tempat' => 'Loker A-01', 'keterangan' => 'Loker besi sebelah meja resepsionis lantai 1 Gedung A'],
                ['nama_tempat' => 'Loker A-02', 'keterangan' => 'Loker barang elektronik dan kartu di pos Gedung A'],
                ['nama_tempat' => 'Meja Resepsionis A', 'keterangan' => 'Rak penerimaan sementara pos layanan Gedung A'],
            ],
            'Gedung B' => [
                ['nama_tempat' => 'Loker B-01', 'keterangan' => 'Loker penitipan utama di pos resepsionis Gedung B'],
                ['nama_tempat' => 'Lemari Resepsionis B', 'keterangan' => 'Lemari arsip dan dompet/dokumen Gedung B'],
            ],
            'Gedung C' => [
                ['nama_tempat' => 'Loker C-01', 'keterangan' => 'Loker barang temuan laboratorium lantai 1 Gedung C'],
                ['nama_tempat' => 'Meja Resepsionis C', 'keterangan' => 'Rak penyimpanan pos layanan Gedung C'],
            ],
        ];

        $lokasis = Lokasi::query()->pluck('id', 'nama_gedung');

        foreach ($placesByGedung as $namaGedung => $places) {
            $lokasiId = $lokasis[$namaGedung] ?? null;

            if (! $lokasiId) {
                continue;
            }

            foreach ($places as $place) {
                TempatPenyimpanan::query()->updateOrCreate(
                    [
                        'lokasi_id' => $lokasiId,
                        'nama_tempat' => $place['nama_tempat'],
                    ],
                    [
                        'keterangan' => $place['keterangan'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
