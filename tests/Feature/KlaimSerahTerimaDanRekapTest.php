<?php

namespace Tests\Feature;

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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KlaimSerahTerimaDanRekapTest extends TestCase
{
    use RefreshDatabase;

    private function seedMasterDanTemuanTersedia(User $resepsionis): array
    {
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);
        $loker = TempatPenyimpanan::query()->create([
            'lokasi_id' => $gedungA->id,
            'nama_tempat' => 'Loker A-01',
            'is_active' => true,
        ]);

        $temuan = LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Powerbank Anker 10000mAh',
            'deskripsi' => 'Hitam matte dengan kabel USB-C pendek.',
            'detail_lokasi' => 'Ruang 105',
            'waktu_ditemukan' => now()->subHours(4),
            'nama_penemu' => 'Petugas Gedung A',
            'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);

        PenerimaanTitipan::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'tempat_penyimpanan_id' => $loker->id,
            'lokasi_id' => $gedungA->id,
            'received_by' => $resepsionis->id,
            'waktu_penerimaan' => now()->subHours(3),
        ]);

        return [$gedungA, $kategori, $loker, $temuan];
    }

    public function test_role_middleware_enforces_access_for_t4_t5_and_rekap(): void
    {
        $user = User::factory()->create();
        $resepsionis = User::factory()->resepsionis()->create();
        $admin = User::factory()->admin()->create();
        [, , , $temuan] = $this->seedMasterDanTemuanTersedia($resepsionis);

        $klaim = Klaim::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'nama_pengklaim' => $user->name,
            'kontak_pengklaim' => $user->phone,
            'ciri_khusus_bukti' => 'Stiker biru di sisi belakang.',
            'status' => Klaim::STATUS_DIAJUKAN,
        ]);

        // Guest diarahkan ke login.
        $this->get('/klaim')->assertRedirect('/login');
        $this->get('/resepsionis/klaim')->assertRedirect('/login');
        $this->patch("/resepsionis/klaim/{$klaim->id}/verifikasi", [])->assertRedirect('/login');
        $this->get('/resepsionis/serah-terima')->assertRedirect('/login');
        $this->get('/admin/rekap')->assertRedirect('/login');

        // User hanya boleh mengakses T4 miliknya, dilarang mengakses verifikasi, T5, dan rekap admin.
        $this->actingAs($user)->get('/klaim')->assertOk();
        $this->actingAs($user)->get('/resepsionis/klaim')->assertForbidden();
        $this->actingAs($user)->patch("/resepsionis/klaim/{$klaim->id}/verifikasi", [])->assertForbidden();
        $this->actingAs($user)->get('/resepsionis/serah-terima')->assertForbidden();
        $this->actingAs($user)->get('/admin/rekap')->assertForbidden();

        // Resepsionis boleh mengakses T4 & T5, tetapi dilarang mengakses rekap admin.
        $this->actingAs($resepsionis)->get('/resepsionis/klaim')->assertOk();
        $this->actingAs($resepsionis)->get('/resepsionis/serah-terima')->assertOk();
        $this->actingAs($resepsionis)->get('/admin/rekap')->assertForbidden();

        // Admin boleh mengakses rekap, tetapi dilarang mengakses transaksi T4 & T5.
        $this->actingAs($admin)->get('/admin/rekap')->assertOk();
        $this->actingAs($admin)->get('/klaim')->assertForbidden();
        $this->actingAs($admin)->get('/resepsionis/klaim')->assertForbidden();
        $this->actingAs($admin)->get('/resepsionis/serah-terima')->assertForbidden();
    }

    public function test_resepsionis_verification_approves_one_claim_and_rejects_competing_claims(): void
    {
        $user1 = User::factory()->create(['name' => 'Pengklaim Pertama']);
        $user2 = User::factory()->create(['name' => 'Pengklaim Kedua']);
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Petugas A']);
        [, , , $temuan] = $this->seedMasterDanTemuanTersedia($resepsionis);

        $klaim1 = Klaim::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'user_id' => $user1->id,
            'recorded_by' => $user1->id,
            'nama_pengklaim' => $user1->name,
            'ciri_khusus_bukti' => 'Ada stiker Vokasi di bagian bawah.',
            'status' => Klaim::STATUS_DIAJUKAN,
        ]);

        $klaim2 = Klaim::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'user_id' => $user2->id,
            'recorded_by' => $user2->id,
            'nama_pengklaim' => $user2->name,
            'ciri_khusus_bukti' => 'Warna hitam polos.',
            'status' => Klaim::STATUS_DIAJUKAN,
        ]);

        // Validasi pesan bahasa Indonesia bila catatan kosong.
        $this->actingAs($resepsionis)
            ->from("/klaim/{$klaim1->id}")
            ->patch("/resepsionis/klaim/{$klaim1->id}/verifikasi", [
                'keputusan' => Klaim::STATUS_DISETUJUI,
                'catatan_pemeriksaan' => '',
            ])
            ->assertRedirect("/klaim/{$klaim1->id}")
            ->assertSessionHasErrors('catatan_pemeriksaan');

        // Setujui klaim 1.
        $this->actingAs($resepsionis)
            ->patch("/resepsionis/klaim/{$klaim1->id}/verifikasi", [
                'keputusan' => Klaim::STATUS_DISETUJUI,
                'catatan_pemeriksaan' => 'Stiker Vokasi cocok dengan barang di loker.',
            ])
            ->assertRedirect("/klaim/{$klaim1->id}")
            ->assertSessionHas('success');

        $klaim1->refresh();
        $klaim2->refresh();
        $temuan->refresh();

        $this->assertSame(Klaim::STATUS_DISETUJUI, $klaim1->status);
        $this->assertSame($resepsionis->id, $klaim1->verified_by);
        $this->assertSame('Stiker Vokasi cocok dengan barang di loker.', $klaim1->catatan_pemeriksaan);
        $this->assertSame(Klaim::STATUS_DITOLAK, $klaim2->status);
        $this->assertSame(LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL, $temuan->status);

        // Klaim yang sudah diperiksa tidak boleh diperiksa ulang.
        $this->actingAs($resepsionis)
            ->from("/klaim/{$klaim1->id}")
            ->patch("/resepsionis/klaim/{$klaim1->id}/verifikasi", [
                'keputusan' => Klaim::STATUS_DITOLAK,
                'catatan_pemeriksaan' => 'Coba ubah keputusan.',
            ])
            ->assertRedirect("/klaim/{$klaim1->id}")
            ->assertSessionHasErrors('keputusan');
    }

    public function test_t5_serah_terima_requires_approved_claim_and_closes_temuan_klaim_and_t1(): void
    {
        $user = User::factory()->create(['name' => 'Pemilik Barang']);
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Petugas A']);
        [$gedungA, $kategori, , $temuan] = $this->seedMasterDanTemuanTersedia($resepsionis);

        $lost = LaporanKehilangan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $gedungA->id,
            'detail_lokasi' => 'Ruang 105',
            'waktu_kejadian' => now()->subDay(),
            'nama_pelapor' => $user->name,
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);

        $detailLost = DetailLaporanKehilangan::query()->create([
            'laporan_kehilangan_id' => $lost->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Powerbank Anker',
            'ciri_barang' => 'Hitam matte dengan stiker Vokasi',
            'status' => DetailLaporanKehilangan::STATUS_TERBUKA,
        ]);

        $klaimDiajukan = Klaim::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'detail_laporan_kehilangan_id' => $detailLost->id,
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'nama_pengklaim' => $user->name,
            'kontak_pengklaim' => '08123456789',
            'ciri_khusus_bukti' => 'Stiker Vokasi di bagian bawah.',
            'status' => Klaim::STATUS_DIAJUKAN,
        ]);

        // Klaim berstatus diajukan belum boleh masuk form T5.
        $this->actingAs($resepsionis)
            ->get("/resepsionis/serah-terima/create/{$klaimDiajukan->id}")
            ->assertRedirect('/resepsionis/serah-terima')
            ->assertSessionHas('error');

        // Setujui klaim terlebih dahulu.
        $this->actingAs($resepsionis)
            ->patch("/resepsionis/klaim/{$klaimDiajukan->id}/verifikasi", [
                'keputusan' => Klaim::STATUS_DISETUJUI,
                'catatan_pemeriksaan' => 'Cocok.',
            ]);

        // Simpan serah terima (T5).
        $response = $this->actingAs($resepsionis)
            ->post('/resepsionis/serah-terima', [
                'klaim_id' => $klaimDiajukan->id,
                'nama_penerima' => 'Pemilik Barang',
                'kontak_penerima' => '08123456789',
                'waktu_serah_terima' => '2026-12-07T16:30',
                'catatan' => 'Diserahkan di meja resepsionis Gedung A.',
            ]);

        $serahTerima = SerahTerima::query()->first();
        $this->assertNotNull($serahTerima);
        $response->assertRedirect("/resepsionis/serah-terima/{$serahTerima->id}");

        $temuan->refresh();
        $klaimDiajukan->refresh();
        $detailLost->refresh();
        $lost->refresh();

        $this->assertSame(LaporanPenemuan::STATUS_DISERAHKAN, $temuan->status);
        $this->assertSame(Klaim::STATUS_SELESAI, $klaimDiajukan->status);
        $this->assertSame(DetailLaporanKehilangan::STATUS_SELESAI, $detailLost->status);
        $this->assertSame(LaporanKehilangan::STATUS_SELESAI, $lost->status);

        // Cegah serah terima ganda pada klaim yang sama.
        $this->actingAs($resepsionis)
            ->from('/resepsionis/serah-terima')
            ->post('/resepsionis/serah-terima', [
                'klaim_id' => $klaimDiajukan->id,
                'nama_penerima' => 'Pemilik Barang',
                'waktu_serah_terima' => '2026-12-07T16:40',
            ])
            ->assertRedirect('/resepsionis/serah-terima')
            ->assertSessionHasErrors('klaim_id');

        $this->assertDatabaseCount('serah_terimas', 1);
    }

    public function test_admin_rekap_displays_query_builder_aggregations_and_seeder_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@vokasi.unair.ac.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/rekap')
            ->assertOk()
            ->assertSee('Jumlah Klaim per Status')
            ->assertSee('Jumlah Klaim per Kategori Barang')
            ->assertSee('Jumlah Barang Diterima')
            ->assertSee('Elektronik')
            ->assertSee('Tas &amp; Dompet', false);

        // Pastikan filter tanggal tidak valid ditolak dengan pesan bahasa Indonesia.
        $this->actingAs($admin)
            ->from('/admin/rekap')
            ->get('/admin/rekap?tanggal_mulai=2026-12-10&tanggal_selesai=2026-12-05')
            ->assertRedirect('/admin/rekap')
            ->assertSessionHasErrors('tanggal_selesai');
    }
}
