<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\PenerimaanTitipan;
use App\Models\TempatPenyimpanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenerimaanTitipanTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_resepsionis_can_access_t3_routes(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $resepsionis = User::factory()->resepsionis()->create();
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Kunci', 'is_active' => true]);

        $temuan = LaporanPenemuan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Kunci Motor Honda',
            'detail_lokasi' => 'Parkiran Gedung A',
            'waktu_ditemukan' => now()->subHour(),
            'nama_penemu' => $user->name,
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        // Guest diarahkan ke login.
        $this->get('/penerimaan-titipan')->assertRedirect('/login');
        $this->get("/penerimaan-titipan/create/{$temuan->id}")->assertRedirect('/login');
        $this->post('/penerimaan-titipan', [])->assertRedirect('/login');

        // User dan Admin mendapat 403 Forbidden.
        foreach ([$user, $admin] as $unauthorized) {
            $this->actingAs($unauthorized)->get('/penerimaan-titipan')->assertForbidden();
            $this->actingAs($unauthorized)->get("/penerimaan-titipan/create/{$temuan->id}")->assertForbidden();
            $this->actingAs($unauthorized)->post('/penerimaan-titipan', [])->assertForbidden();
        }

        // Resepsionis diizinkan membuka halaman T3.
        $this->actingAs($resepsionis)->get('/penerimaan-titipan')->assertOk();
    }

    public function test_resepsionis_can_record_penerimaan_titipan_and_change_temuan_status(): void
    {
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Resepsionis B']);
        $penemu = User::factory()->create(['name' => 'Fadhil']);
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Kartu & Dokumen', 'is_active' => true]);

        $tempatB = TempatPenyimpanan::query()->create([
            'lokasi_id' => $gedungB->id,
            'nama_tempat' => 'Loker B-01',
            'is_active' => true,
        ]);

        // Barang ditemukan di Gedung A, tetapi dititipkan ke pos Gedung B.
        $temuan = LaporanPenemuan::query()->create([
            'user_id' => $penemu->id,
            'recorded_by' => $penemu->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Dompet Kulit Coklat',
            'deskripsi' => 'Berisi KTM dan kartu ATM',
            'detail_lokasi' => 'Koridor Lantai 1',
            'waktu_ditemukan' => now()->subHours(2),
            'nama_penemu' => 'Fadhil',
            'kontak_penemu' => '081234567890',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        $response = $this->actingAs($resepsionis)->post('/penerimaan-titipan', [
            'laporan_penemuan_id' => $temuan->id,
            'tempat_penyimpanan_id' => $tempatB->id,
            'waktu_penerimaan' => '2026-12-07T14:00',
            'catatan' => 'Barang diperiksa lengkap di meja resepsionis Gedung B',
        ]);

        $titipan = PenerimaanTitipan::query()->first();
        $this->assertNotNull($titipan);
        $response->assertRedirect("/penerimaan-titipan/{$titipan->id}");

        $this->assertSame($temuan->id, $titipan->laporan_penemuan_id);
        $this->assertSame($tempatB->id, $titipan->tempat_penyimpanan_id);
        $this->assertSame($gedungB->id, $titipan->lokasi_id);
        $this->assertSame($resepsionis->id, $titipan->received_by);

        $temuan->refresh();
        $this->assertSame(LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM, $temuan->status);

        $this->actingAs($resepsionis)
            ->get("/penerimaan-titipan/{$titipan->id}")
            ->assertOk()
            ->assertSee('Dompet Kulit Coklat')
            ->assertSee('Loker B-01')
            ->assertSee('Gedung B')
            ->assertSee('Resepsionis B');
    }

    public function test_t3_rejects_inactive_tempat_penyimpanan_and_prevents_double_acceptance(): void
    {
        $resepsionis = User::factory()->resepsionis()->create();
        $gedungC = Lokasi::query()->create(['nama_gedung' => 'Gedung C', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);

        $tempatNonaktif = TempatPenyimpanan::query()->create([
            'lokasi_id' => $gedungC->id,
            'nama_tempat' => 'Loker Rusak',
            'is_active' => false,
        ]);
        $tempatAktif = TempatPenyimpanan::query()->create([
            'lokasi_id' => $gedungC->id,
            'nama_tempat' => 'Loker C-01',
            'is_active' => true,
        ]);

        $temuan = LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $gedungC->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Mouse Logitech',
            'detail_lokasi' => 'Lab Multimedia',
            'waktu_ditemukan' => now()->subHour(),
            'nama_penemu' => 'Tamu Tanpa Akun',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        // Tolak tempat penyimpanan nonaktif.
        $this->actingAs($resepsionis)
            ->from("/penerimaan-titipan/create/{$temuan->id}")
            ->post('/penerimaan-titipan', [
                'laporan_penemuan_id' => $temuan->id,
                'tempat_penyimpanan_id' => $tempatNonaktif->id,
                'waktu_penerimaan' => '2026-12-07T14:15',
            ])
            ->assertRedirect("/penerimaan-titipan/create/{$temuan->id}")
            ->assertSessionHasErrors('tempat_penyimpanan_id');

        $this->assertDatabaseCount('penerimaan_titipans', 0);

        // Catat penerimaan pertama yang sah.
        $this->actingAs($resepsionis)
            ->post('/penerimaan-titipan', [
                'laporan_penemuan_id' => $temuan->id,
                'tempat_penyimpanan_id' => $tempatAktif->id,
                'waktu_penerimaan' => '2026-12-07T14:20',
            ])
            ->assertRedirect();

        // Membuka form create lagi untuk barang yang sama harus ditolak dengan pesan error.
        $this->actingAs($resepsionis)
            ->get("/penerimaan-titipan/create/{$temuan->id}")
            ->assertRedirect('/penerimaan-titipan')
            ->assertSessionHas('error');

        // Mengirim POST kedua untuk barang temuan yang sama harus ditolak dan tidak membuat baris ganda.
        $this->actingAs($resepsionis)
            ->from('/penerimaan-titipan')
            ->post('/penerimaan-titipan', [
                'laporan_penemuan_id' => $temuan->id,
                'tempat_penyimpanan_id' => $tempatAktif->id,
                'waktu_penerimaan' => '2026-12-07T14:25',
            ])
            ->assertRedirect('/penerimaan-titipan')
            ->assertSessionHasErrors('laporan_penemuan_id');

        $this->assertDatabaseCount('penerimaan_titipans', 1);
    }

    public function test_t3_index_filters_by_search_and_lokasi(): void
    {
        $resepsionis = User::factory()->resepsionis()->create();
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Aksesori', 'is_active' => true]);

        LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Kacamata Hitam',
            'detail_lokasi' => 'Lobby Gedung A',
            'waktu_ditemukan' => now()->subHour(),
            'nama_penemu' => 'Budi',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $gedungB->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Jam Tangan Casio',
            'detail_lokasi' => 'Lab Bahasa Lantai 3',
            'waktu_ditemukan' => now()->subHour(),
            'nama_penemu' => 'Siti',
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        $this->actingAs($resepsionis)
            ->get("/penerimaan-titipan?q=Kacamata&lokasi_id={$gedungA->id}")
            ->assertOk()
            ->assertSee('Kacamata Hitam')
            ->assertDontSee('Jam Tangan Casio');
    }
}
