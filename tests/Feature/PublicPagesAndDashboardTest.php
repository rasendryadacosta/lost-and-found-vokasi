<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_catalog_and_guide_hide_private_contacts_and_unclaimed_drafts(): void
    {
        $user = User::factory()->create();
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);

        $lost = LaporanKehilangan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungA->id,
            'detail_lokasi' => 'Ruang 101',
            'waktu_kejadian' => now(),
            'nama_pelapor' => 'Pelapor Rahasia',
            'kontak_pelapor' => '089999888777',
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);
        $lost->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Flashdisk Vokasi',
            'ciri_barang' => 'Hitam 32GB',
            'status' => 'terbuka',
        ]);

        // Temuan yang belum dititipkan tetap tampil di daftar, tanpa kontak penemu.
        $waitingFinding = LaporanPenemuan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Payung Rahasia',
            'deskripsi' => 'Payung hitam polos',
            'detail_lokasi' => 'Teras A',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'Penemu Rahasia',
            'kontak_penemu' => '081111222333',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        // Temuan berstatus tersedia_diklaim (setelah T3 diterima) tampil di halaman publik.
        $availableFinding = LaporanPenemuan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungB->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Tumbler Hijau',
            'deskripsi' => 'Tumbler stainless tutup hitam',
            'detail_lokasi' => 'Area lobi',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'Penemu Publik',
            'kontak_penemu' => '087777666555',
            'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);

        // Beranda publik.
        $this->get('/')
            ->assertOk()
            ->assertSee('Tumbler Hijau')
            ->assertSee('Flashdisk Vokasi')
            ->assertDontSee('Payung Rahasia')
            ->assertDontSee('Pelapor Rahasia')
            ->assertDontSee('089999888777')
            ->assertDontSee('Penemu Publik')
            ->assertDontSee('087777666555');

        // Katalog barang temuan & kehilangan.
        $this->get('/daftar-barang')
            ->assertOk()
            ->assertSee('Tumbler Hijau')
            ->assertSee('Payung Rahasia')
            ->assertDontSee('087777666555');

        $this->get('/daftar-barang?tab=kehilangan')
            ->assertOk()
            ->assertSee('Flashdisk Vokasi')
            ->assertDontSee('Pelapor Rahasia')
            ->assertDontSee('089999888777');

        // Detail publik semua temuan terbuka, tetapi tombol klaim hanya untuk yang tersedia_diklaim.
        $this->get("/daftar-barang/{$waitingFinding->id}")
            ->assertOk()
            ->assertSee('Payung Rahasia')
            ->assertDontSee('Ajukan klaim')
            ->assertDontSee('Penemu Rahasia')
            ->assertDontSee('081111222333');

        $this->get("/daftar-barang/{$availableFinding->id}")
            ->assertOk()
            ->assertSee('Tumbler Hijau')
            ->assertSee('Resepsionis Gedung B')
            ->assertDontSee('Penemu Publik')
            ->assertDontSee('087777666555');

        // Halaman panduan.
        $this->get('/panduan')
            ->assertOk()
            ->assertSee('Panduan barang hilang dan temuan');
    }

    public function test_public_catalog_filters_and_empty_state_work(): void
    {
        $user = User::factory()->create();
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $gedungC = Lokasi::query()->create(['nama_gedung' => 'Gedung C', 'is_active' => true]);
        $elektronik = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);
        $kunci = Kategori::query()->create(['nama_kategori' => 'Kunci', 'is_active' => true]);

        LaporanPenemuan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $elektronik->id,
            'nama_barang' => 'Charger Laptop',
            'deskripsi' => 'Charger USB-C 65W',
            'detail_lokasi' => 'Ruang 104',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'User 1',
            'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);

        LaporanPenemuan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungC->id,
            'kategori_id' => $kunci->id,
            'nama_barang' => 'Kunci Loker',
            'deskripsi' => 'Gantungan biru',
            'detail_lokasi' => 'Tangga C',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'User 2',
            'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);

        $this->get("/daftar-barang?tab=temuan&q=Charger&lokasi_id={$gedungA->id}&kategori_id={$elektronik->id}")
            ->assertOk()
            ->assertSee('Charger Laptop')
            ->assertDontSee('Kunci Loker');

        $this->get('/daftar-barang?tab=temuan&q=BarangTidakAda')
            ->assertOk()
            ->assertSee('Tidak ada barang temuan yang sesuai dengan pencarian Anda.');
    }

    public function test_user_dashboard_only_displays_own_reports(): void
    {
        $userA = User::factory()->create(['name' => 'Daffa']);
        $userB = User::factory()->create(['name' => 'Alvito']);
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Aksesori', 'is_active' => true]);

        $lostA = LaporanKehilangan::query()->create([
            'user_id' => $userA->id,
            'recorded_by' => $userA->id,
            'lokasi_id' => $gedungA->id,
            'detail_lokasi' => 'Kelas 102',
            'waktu_kejadian' => now(),
            'nama_pelapor' => 'Daffa',
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);
        $lostA->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Kacamata Daffa',
            'ciri_barang' => 'Frame hitam',
            'status' => 'terbuka',
        ]);

        $lostB = LaporanKehilangan::query()->create([
            'user_id' => $userB->id,
            'recorded_by' => $userB->id,
            'lokasi_id' => $gedungA->id,
            'detail_lokasi' => 'Kelas 105',
            'waktu_kejadian' => now(),
            'nama_pelapor' => 'Alvito',
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);
        $lostB->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Jam Alvito',
            'ciri_barang' => 'Tali kulit',
            'status' => 'terbuka',
        ]);

        LaporanPenemuan::query()->create([
            'user_id' => $userA->id,
            'recorded_by' => $userA->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Tempat Pensil Daffa',
            'deskripsi' => 'Kain biru',
            'detail_lokasi' => 'Lobi A',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'Daffa',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        LaporanPenemuan::query()->create([
            'user_id' => $userB->id,
            'recorded_by' => $userB->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Dompet Alvito',
            'deskripsi' => 'Kulit coklat',
            'detail_lokasi' => 'Lobi A',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'Alvito',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        $this->actingAs($userA)
            ->get('/user/dashboard')
            ->assertOk()
            ->assertSee('Kacamata Daffa')
            ->assertSee('Tempat Pensil Daffa')
            ->assertDontSee('Jam Alvito')
            ->assertDontSee('Dompet Alvito');
    }

    public function test_resepsionis_and_admin_dashboards_render_operational_summaries(): void
    {
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Petugas B']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Kartu & Dokumen', 'is_active' => true]);

        LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $gedungB->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'KTM Mahasiswa',
            'deskripsi' => 'KTM UNAIR ditemukan di Lab Bahasa',
            'detail_lokasi' => 'Lab Bahasa Lantai 3',
            'waktu_ditemukan' => now(),
            'nama_penemu' => 'Petugas Lobi B',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        $this->actingAs($resepsionis)
            ->get('/resepsionis/dashboard')
            ->assertOk()
            ->assertSee('Antrean layanan')
            ->assertSee('KTM Mahasiswa')
            ->assertSee('Datang langsung');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('1 Lokasi')
            ->assertSee('1 Kategori')
            ->assertSee('Kelola Kategori');
    }
}
