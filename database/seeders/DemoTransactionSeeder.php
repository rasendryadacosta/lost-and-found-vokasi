<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\PenerimaanTitipan;
use App\Models\TempatPenyimpanan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoTransactionSeeder extends Seeder
{
    // Isi contoh data temuan T2 dan penerimaan titipan T3 agar alur demo langsung siap diuji.
    public function run(): void
    {
        $gedungA = Lokasi::query()->where('nama_gedung', 'Gedung A')->first();
        $gedungB = Lokasi::query()->where('nama_gedung', 'Gedung B')->first();
        $gedungC = Lokasi::query()->where('nama_gedung', 'Gedung C')->first();

        $elektronik = Kategori::query()->where('nama_kategori', 'Elektronik')->first();
        $kartu = Kategori::query()->where('nama_kategori', 'Kartu & Dokumen')->first();
        $botol = Kategori::query()->where('nama_kategori', 'Botol Minum & Perlengkapan')->first();

        $user1 = User::query()->where('email', 'user1@vokasi.unair.ac.id')->first();
        $user2 = User::query()->where('email', 'user2@vokasi.unair.ac.id')->first();
        $resepsionisA = User::query()->where('email', 'resepsionis.a@vokasi.unair.ac.id')->first();
        $resepsionisB = User::query()->where('email', 'resepsionis.b@vokasi.unair.ac.id')->first();

        if (! $gedungA || ! $gedungB || ! $gedungC || ! $elektronik || ! $kartu || ! $botol || ! $user1 || ! $user2 || ! $resepsionisA || ! $resepsionisB) {
            return;
        }

        // Barang temuan 1: belum dititipkan (siap diproses pada form T3).
        LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Flashdisk Kingston 64GB',
                'detail_lokasi' => 'Lab RKPL Lantai 2',
            ],
            [
                'user_id' => $user1->id,
                'recorded_by' => $user1->id,
                'lokasi_id' => $gedungC->id,
                'kategori_id' => $elektronik->id,
                'deskripsi' => 'Warna hitam silver tanpa tutup dengan stiker kecil biru.',
                'waktu_ditemukan' => now()->subHours(5),
                'nama_penemu' => $user1->name,
                'kontak_penemu' => $user1->phone,
                'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
            ]
        );

        // Barang temuan 2: laporan langsung tanpa akun, menunggu penerimaan titipan T3.
        LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Tumbler Stainless Putih',
                'detail_lokasi' => 'Ruang Kuliah 104',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisA->id,
                'lokasi_id' => $gedungA->id,
                'kategori_id' => $botol->id,
                'deskripsi' => 'Tutup hitam, ada goresan halus di bagian bawah.',
                'waktu_ditemukan' => now()->subHours(3),
                'nama_penemu' => 'Petugas Kebersihan Gedung A',
                'kontak_penemu' => '081299990001',
                'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
            ]
        );

        // Barang temuan 3: sudah diterima titipannya (T3) di Loker B-01 dan berstatus tersedia_diklaim.
        $temuanSudahTitip = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'KTM Fakultas Vokasi UNAIR',
                'detail_lokasi' => 'Kantin Gedung B',
            ],
            [
                'user_id' => $user2->id,
                'recorded_by' => $user2->id,
                'lokasi_id' => $gedungB->id,
                'kategori_id' => $kartu->id,
                'deskripsi' => 'Kartu tanda mahasiswa dalam card holder bening bertali biru.',
                'waktu_ditemukan' => now()->subDay(),
                'nama_penemu' => $user2->name,
                'kontak_penemu' => $user2->phone,
                'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
            ]
        );

        $lokerB = TempatPenyimpanan::query()
            ->where('lokasi_id', $gedungB->id)
            ->where('nama_tempat', 'Loker B-01')
            ->first();

        if ($lokerB && ! $temuanSudahTitip->penerimaanTitipan()->exists()) {
            PenerimaanTitipan::query()->create([
                'laporan_penemuan_id' => $temuanSudahTitip->id,
                'tempat_penyimpanan_id' => $lokerB->id,
                'lokasi_id' => $lokerB->lokasi_id,
                'received_by' => $resepsionisB->id,
                'waktu_penerimaan' => now()->subHours(20),
                'catatan' => 'Kartu fisik diterima lengkap beserta card holder di meja layanan Gedung B.',
            ]);

            if ($temuanSudahTitip->status === LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN) {
                $temuanSudahTitip->update(['status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM]);
            }
        }
    }
}
