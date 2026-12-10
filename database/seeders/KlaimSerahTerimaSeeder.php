<?php

namespace Database\Seeders;

use App\Models\DetailLaporanKehilangan;
use App\Models\Kategori;
use App\Models\Klaim;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\PenerimaanTitipan;
use App\Models\SerahTerima;
use App\Models\TempatPenyimpanan;
use App\Models\User;
use Illuminate\Database\Seeder;

class KlaimSerahTerimaSeeder extends Seeder
{
    // Isi contoh data T4 klaim (diajukan, disetujui, ditolak, selesai) dan T5 serah terima untuk pengujian.
    public function run(): void
    {
        $gedungA = Lokasi::query()->where('nama_gedung', 'Gedung A')->first();
        $gedungB = Lokasi::query()->where('nama_gedung', 'Gedung B')->first();
        $gedungC = Lokasi::query()->where('nama_gedung', 'Gedung C')->first();

        $elektronik = Kategori::query()->where('nama_kategori', 'Elektronik')->first();
        $tasDompet = Kategori::query()->where('nama_kategori', 'Tas & Dompet')->first();
        $lainnya = Kategori::query()->where('nama_kategori', 'Lainnya')->first();

        $user1 = User::query()->where('email', 'user1@vokasi.unair.ac.id')->first();
        $user2 = User::query()->where('email', 'user2@vokasi.unair.ac.id')->first();
        $resepsionisA = User::query()->where('email', 'resepsionis.a@vokasi.unair.ac.id')->first();
        $resepsionisB = User::query()->where('email', 'resepsionis.b@vokasi.unair.ac.id')->first();
        $resepsionisC = User::query()->where('email', 'resepsionis.c@vokasi.unair.ac.id')->first();

        $lokerA1 = $gedungA ? TempatPenyimpanan::query()->where('lokasi_id', $gedungA->id)->where('nama_tempat', 'Loker A-01')->first() : null;
        $lokerA2 = $gedungA ? TempatPenyimpanan::query()->where('lokasi_id', $gedungA->id)->where('nama_tempat', 'Loker A-02')->first() : null;
        $lokerC1 = $gedungC ? TempatPenyimpanan::query()->where('lokasi_id', $gedungC->id)->where('nama_tempat', 'Loker C-01')->first() : null;

        if (! $gedungA || ! $gedungB || ! $gedungC || ! $elektronik || ! $tasDompet || ! $lainnya || ! $user1 || ! $user2 || ! $resepsionisA || ! $resepsionisB || ! $resepsionisC || ! $lokerA1 || ! $lokerA2 || ! $lokerC1) {
            return;
        }

        // 1. Contoh klaim berstatus diajukan pada temuan T3 yang sudah ada (KTM Fakultas Vokasi UNAIR).
        $temuanKtm = LaporanPenemuan::query()
            ->where('nama_barang', 'KTM Fakultas Vokasi UNAIR')
            ->first();

        if ($temuanKtm && $temuanKtm->status === LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM) {
            Klaim::query()->firstOrCreate(
                [
                    'laporan_penemuan_id' => $temuanKtm->id,
                    'user_id' => $user1->id,
                ],
                [
                    'recorded_by' => $user1->id,
                    'nama_pengklaim' => $user1->name,
                    'kontak_pengklaim' => $user1->phone,
                    'ciri_khusus_bukti' => 'KTM atas nama Mahasiswa Demo 1 dengan gantungan pita biru di bagian lubang tali.',
                    'status' => Klaim::STATUS_DIAJUKAN,
                ]
            );
        }

        // 2. Barang temuan tersedia_diklaim dengan dua klaim diajukan (untuk uji persetujuan & penolakan otomatis klaim lain).
        $temuanTws = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Earphone Bluetooth TWS Putih',
                'detail_lokasi' => 'Ruang 204 Gedung A',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisA->id,
                'lokasi_id' => $gedungA->id,
                'kategori_id' => $elektronik->id,
                'deskripsi' => 'Earphone nirkabel putih di dalam charging case.',
                'foto_path' => 'images/barang/tws-putih.jpg',
                'waktu_ditemukan' => now()->subDays(2),
                'nama_penemu' => 'Dosen Pengajar Gedung A',
                'kontak_penemu' => '081288880011',
                'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
            ]
        );
        if (! $temuanTws->foto_path) {
            $temuanTws->update(['foto_path' => 'images/barang/tws-putih.jpg']);
        }

        if (! $temuanTws->penerimaanTitipan()->exists()) {
            PenerimaanTitipan::query()->create([
                'laporan_penemuan_id' => $temuanTws->id,
                'tempat_penyimpanan_id' => $lokerA2->id,
                'lokasi_id' => $lokerA2->lokasi_id,
                'received_by' => $resepsionisA->id,
                'waktu_penerimaan' => now()->subDays(2)->addHour(),
                'catatan' => 'Unit TWS beserta charging case dalam kondisi menyala.',
            ]);
        }

        Klaim::query()->firstOrCreate(
            [
                'laporan_penemuan_id' => $temuanTws->id,
                'nama_pengklaim' => $user2->name,
            ],
            [
                'user_id' => $user2->id,
                'recorded_by' => $user2->id,
                'kontak_pengklaim' => $user2->phone,
                'ciri_khusus_bukti' => 'Nama perangkat Bluetooth muncul sebagai "TWS-Demo2" dan ada goresan kecil di engsel tutup.',
                'status' => Klaim::STATUS_DIAJUKAN,
            ]
        );

        Klaim::query()->firstOrCreate(
            [
                'laporan_penemuan_id' => $temuanTws->id,
                'nama_pengklaim' => 'Raka Pratama (Tanpa Akun)',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisA->id,
                'kontak_pengklaim' => '081355550022',
                'ciri_khusus_bukti' => 'Mengaku kehilangan earphone warna putih di sekitar lantai 2 Gedung A.',
                'status' => Klaim::STATUS_DIAJUKAN,
            ]
        );

        // 3. Barang temuan berstatus menunggu_diambil dengan 1 klaim disetujui & 1 klaim ditolak (siap untuk form T5).
        $temuanJaket = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Jaket Almamater UNAIR Ukuran L',
                'detail_lokasi' => 'Auditorium Gedung C',
            ],
            [
                'user_id' => $user2->id,
                'recorded_by' => $user2->id,
                'lokasi_id' => $gedungC->id,
                'kategori_id' => $lainnya->id,
                'deskripsi' => 'Jas blazer biru dongker berkancing logam di gantungan.',
                'foto_path' => 'images/barang/jaket-almamater.jpg',
                'waktu_ditemukan' => now()->subDays(3),
                'nama_penemu' => $user2->name,
                'kontak_penemu' => $user2->phone,
                'status' => LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL,
            ]
        );
        if (! $temuanJaket->foto_path) {
            $temuanJaket->update(['foto_path' => 'images/barang/jaket-almamater.jpg']);
        }

        if (! $temuanJaket->penerimaanTitipan()->exists()) {
            PenerimaanTitipan::query()->create([
                'laporan_penemuan_id' => $temuanJaket->id,
                'tempat_penyimpanan_id' => $lokerC1->id,
                'lokasi_id' => $lokerC1->lokasi_id,
                'received_by' => $resepsionisC->id,
                'waktu_penerimaan' => now()->subDays(3)->addHour(),
                'catatan' => 'Disimpan dalam plastik gantungan di Loker C-01.',
            ]);
        }

        Klaim::query()->firstOrCreate(
            [
                'laporan_penemuan_id' => $temuanJaket->id,
                'nama_pengklaim' => 'Pengklaim Tidak Cocok',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisC->id,
                'kontak_pengklaim' => '081377770033',
                'ciri_khusus_bukti' => 'Menyebut ukuran M tanpa pin di kerah.',
                'status' => Klaim::STATUS_DITOLAK,
                'verified_by' => $resepsionisC->id,
                'waktu_verifikasi' => now()->subDays(2),
                'catatan_pemeriksaan' => 'Ukuran dan aksesori pada kerah tidak sesuai dengan barang temuan.',
            ]
        );

        if (! Klaim::query()->where('laporan_penemuan_id', $temuanJaket->id)->whereIn('status', [Klaim::STATUS_DISETUJUI, Klaim::STATUS_SELESAI])->exists()) {
            Klaim::query()->create([
                'laporan_penemuan_id' => $temuanJaket->id,
                'user_id' => $user1->id,
                'recorded_by' => $user1->id,
                'nama_pengklaim' => $user1->name,
                'kontak_pengklaim' => $user1->phone,
                'ciri_khusus_bukti' => 'Ukuran L, ada bordir nama inisial di bagian dalam saku dan pin Vokasi di kerah kiri.',
                'status' => Klaim::STATUS_DISETUJUI,
                'verified_by' => $resepsionisC->id,
                'waktu_verifikasi' => now()->subDay(),
                'catatan_pemeriksaan' => 'Ciri bordir dalam saku dan pin kerah kiri cocok 100% dengan fisik jaket.',
            ]);
        }

        // 4. Contoh lengkap T1 -> T2 -> T3 -> T4 (selesai) -> T5 (serah terima selesai).
        $laporanHilangSelesai = LaporanKehilangan::query()->firstOrCreate(
            [
                'user_id' => $user2->id,
                'detail_lokasi' => 'Area Parkir & Lobi Gedung A',
            ],
            [
                'recorded_by' => $user2->id,
                'lokasi_id' => $gedungA->id,
                'waktu_kejadian' => now()->subDays(5),
                'nama_pelapor' => $user2->name,
                'kontak_pelapor' => $user2->phone,
                'catatan' => 'Hilang setelah perkuliahan pagi di Gedung A.',
                'status' => LaporanKehilangan::STATUS_SELESAI,
            ]
        );

        $detailHilangDompet = DetailLaporanKehilangan::query()->firstOrCreate(
            [
                'laporan_kehilangan_id' => $laporanHilangSelesai->id,
                'nama_barang' => 'Dompet Kulit Hitam',
            ],
            [
                'kategori_id' => $tasDompet->id,
                'ciri_barang' => 'Dompet lipat kulit hitam bertekstur dengan jahitan tepi rapi.',
                'foto_path' => 'images/barang/dompet-hitam.jpg',
                'status' => DetailLaporanKehilangan::STATUS_SELESAI,
            ]
        );
        if (! $detailHilangDompet->foto_path) {
            $detailHilangDompet->update(['foto_path' => 'images/barang/dompet-hitam.jpg']);
        }

        $temuanDompet = LaporanPenemuan::query()->firstOrCreate(
            [
                'nama_barang' => 'Dompet Kulit Hitam',
                'detail_lokasi' => 'Lobi Utama Gedung A',
            ],
            [
                'user_id' => null,
                'recorded_by' => $resepsionisA->id,
                'lokasi_id' => $gedungA->id,
                'kategori_id' => $tasDompet->id,
                'deskripsi' => 'Dompet lipat kulit warna hitam dalam kondisi tertutup rapi.',
                'foto_path' => 'images/barang/dompet-hitam.jpg',
                'waktu_ditemukan' => now()->subDays(4),
                'nama_penemu' => 'Satpam Gedung A',
                'kontak_penemu' => '081266660044',
                'status' => LaporanPenemuan::STATUS_DISERAHKAN,
            ]
        );
        if (! $temuanDompet->foto_path) {
            $temuanDompet->update(['foto_path' => 'images/barang/dompet-hitam.jpg']);
        }

        if (! $temuanDompet->penerimaanTitipan()->exists()) {
            PenerimaanTitipan::query()->create([
                'laporan_penemuan_id' => $temuanDompet->id,
                'tempat_penyimpanan_id' => $lokerA1->id,
                'lokasi_id' => $lokerA1->lokasi_id,
                'received_by' => $resepsionisA->id,
                'waktu_penerimaan' => now()->subDays(4)->addMinutes(30),
                'catatan' => 'Diterima langsung dari petugas keamanan Gedung A.',
            ]);
        }

        $klaimDompet = Klaim::query()
            ->where('laporan_penemuan_id', $temuanDompet->id)
            ->whereIn('status', [Klaim::STATUS_DISETUJUI, Klaim::STATUS_SELESAI])
            ->first();

        if (! $klaimDompet) {
            $klaimDompet = Klaim::query()->create([
                'laporan_penemuan_id' => $temuanDompet->id,
                'detail_laporan_kehilangan_id' => $detailHilangDompet->id,
                'user_id' => $user2->id,
                'recorded_by' => $user2->id,
                'nama_pengklaim' => $user2->name,
                'kontak_pengklaim' => $user2->phone,
                'ciri_khusus_bukti' => 'Terdapat kartu perpustakaan atas nama Mahasiswa Demo 2 dan stiker UNAIR di slot kartu dalam.',
                'status' => Klaim::STATUS_SELESAI,
                'verified_by' => $resepsionisA->id,
                'waktu_verifikasi' => now()->subDays(3),
                'catatan_pemeriksaan' => 'Identitas kartu perpustakaan sesuai dengan KTP/KTM pengklaim.',
            ]);
        }

        if (! SerahTerima::query()->where('klaim_id', $klaimDompet->id)->exists()) {
            SerahTerima::query()->create([
                'klaim_id' => $klaimDompet->id,
                'laporan_penemuan_id' => $temuanDompet->id,
                'handed_over_by' => $resepsionisA->id,
                'nama_penerima' => $user2->name,
                'kontak_penerima' => $user2->phone,
                'waktu_serah_terima' => now()->subDays(3)->addHours(2),
                'catatan' => 'Barang diserahkan lengkap kepada pemilik setelah verifikasi KTM di meja resepsionis Gedung A.',
            ]);
        }
    }
}
