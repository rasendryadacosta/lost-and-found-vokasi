<?php

namespace Database\Seeders;

use App\Models\DetailLaporanKehilangan;
use App\Models\Kategori;
use App\Models\LaporanKehilangan;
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
        $kunci = Kategori::query()->where('nama_kategori', 'Kunci')->first();
        $botol = Kategori::query()->where('nama_kategori', 'Lainnya')->first();

        $user1 = User::query()->where('email', 'user1@vokasi.unair.ac.id')->first();
        $user2 = User::query()->where('email', 'user2@vokasi.unair.ac.id')->first();
        $resepsionisA = User::query()->where('email', 'resepsionis.a@vokasi.unair.ac.id')->first();
        $resepsionisB = User::query()->where('email', 'resepsionis.b@vokasi.unair.ac.id')->first();

        if (! $gedungA || ! $gedungB || ! $gedungC || ! $elektronik || ! $kartu || ! $kunci || ! $botol || ! $user1 || ! $user2 || ! $resepsionisA || ! $resepsionisB) {
            return;
        }

        // Barang temuan 1: belum dititipkan (siap diproses pada form T3).
        $temuan1 = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Flashdisk Kingston 64GB',
                'detail_lokasi' => 'Lab RKPL Lantai 1',
            ],
            [
                'user_id' => $user1->id,
                'recorded_by' => $user1->id,
                'lokasi_id' => $gedungC->id,
                'kategori_id' => $elektronik->id,
                'deskripsi' => 'Warna hitam silver tanpa tutup dengan pengait abu-abu.',
                'foto_path' => 'images/barang/flashdisk-kingston.jpg',
                'waktu_ditemukan' => now()->subHours(5),
                'nama_penemu' => $user1->name,
                'kontak_penemu' => $user1->phone,
                'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
            ]
        );
        if (! $temuan1->foto_path) {
            $temuan1->update(['foto_path' => 'images/barang/flashdisk-kingston.jpg']);
        }

        // Barang temuan 2: laporan langsung tanpa akun, menunggu penerimaan titipan T3.
        $temuan2 = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Tumbler Stainless Silver',
                'detail_lokasi' => 'Ruang Kuliah 104',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisA->id,
                'lokasi_id' => $gedungA->id,
                'kategori_id' => $botol->id,
                'deskripsi' => 'Botol minum stainless bermotif wajik dengan tutup ulir silver.',
                'foto_path' => 'images/barang/tumbler-putih.jpg',
                'waktu_ditemukan' => now()->subHours(3),
                'nama_penemu' => 'Petugas Kebersihan Gedung A',
                'kontak_penemu' => '081299990001',
                'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
            ]
        );
        if (! $temuan2->foto_path) {
            $temuan2->update(['foto_path' => 'images/barang/tumbler-putih.jpg']);
        }

        // Barang temuan 3: sudah diterima titipannya (T3) di Loker B-01 dan berstatus tersedia_diklaim.
        $temuanSudahTitip = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'KTM Fakultas Vokasi UNAIR',
                'detail_lokasi' => 'Lab Bahasa Lantai 3',
            ],
            [
                'user_id' => $user2->id,
                'recorded_by' => $user2->id,
                'lokasi_id' => $gedungB->id,
                'kategori_id' => $kartu->id,
                'deskripsi' => 'Kartu tanda mahasiswa dalam card holder plastik bening bertali oranye.',
                'foto_path' => 'images/barang/ktm-card-holder.jpg',
                'waktu_ditemukan' => now()->subDay(),
                'nama_penemu' => $user2->name,
                'kontak_penemu' => $user2->phone,
                'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
            ]
        );
        if (! $temuanSudahTitip->foto_path) {
            $temuanSudahTitip->update(['foto_path' => 'images/barang/ktm-card-holder.jpg']);
        }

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

        // Laporan kehilangan 1 (online oleh Mahasiswa Demo 1, header-detail 2 barang terbuka).
        $laporanHilangOnline = LaporanKehilangan::query()->firstOrCreate(
            [
                'user_id' => $user1->id,
                'detail_lokasi' => 'Lab AI Lantai 1',
            ],
            [
                'recorded_by' => $user1->id,
                'lokasi_id' => $gedungC->id,
                'waktu_kejadian' => now()->subHours(8),
                'nama_pelapor' => $user1->name,
                'kontak_pelapor' => $user1->phone,
                'catatan' => 'Tertinggal di meja praktikum setelah kelas sore.',
                'status' => LaporanKehilangan::STATUS_TERBUKA,
            ]
        );

        DetailLaporanKehilangan::query()->firstOrCreate(
            [
                'laporan_kehilangan_id' => $laporanHilangOnline->id,
                'nama_barang' => 'Kunci Motor Honda',
            ],
            [
                'kategori_id' => $kunci->id,
                'ciri_barang' => 'Kunci motor kepala hitam dengan gantungan plastik bening isi label merah.',
                'foto_path' => 'images/barang/kunci-motor.jpg',
                'status' => DetailLaporanKehilangan::STATUS_TERBUKA,
            ]
        );

        DetailLaporanKehilangan::query()->firstOrCreate(
            [
                'laporan_kehilangan_id' => $laporanHilangOnline->id,
                'nama_barang' => 'Payung Lipat Motif Tetes Biru',
            ],
            [
                'kategori_id' => $botol->id,
                'ciri_barang' => 'Payung lipat putih motif tetes air biru lengkap dengan sarung kainnya.',
                'foto_path' => 'images/barang/payung-biru.jpg',
                'status' => DetailLaporanKehilangan::STATUS_TERBUKA,
            ]
        );

        // Laporan kehilangan 2 (layanan langsung via Resepsionis Gedung B tanpa akun pelapor).
        $laporanHilangLangsung = LaporanKehilangan::query()->firstOrCreate(
            [
                'lokasi_id' => $gedungB->id,
                'detail_lokasi' => 'Ruang 202 Gedung B',
                'nama_pelapor' => 'Nadia Kusuma (Tanpa Akun)',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisB->id,
                'waktu_kejadian' => now()->subHours(14),
                'kontak_pelapor' => '081344440099',
                'catatan' => 'Dilaporkan langsung ke resepsionis Gedung B setelah kuis selesai.',
                'status' => LaporanKehilangan::STATUS_TERBUKA,
            ]
        );

        DetailLaporanKehilangan::query()->firstOrCreate(
            [
                'laporan_kehilangan_id' => $laporanHilangLangsung->id,
                'nama_barang' => 'Kalkulator Ilmiah Casio fx-991EX',
            ],
            [
                'kategori_id' => $elektronik->id,
                'ciri_barang' => 'Kalkulator Casio ClassWiz hitam dengan tombol putih dan biru.',
                'foto_path' => 'images/barang/kalkulator-casio.jpg',
                'status' => DetailLaporanKehilangan::STATUS_TERBUKA,
            ]
        );
    }
}
