<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanPenemuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_admin_cannot_access_t2_routes(): void
    {
        $this->get('/laporan-penemuan')->assertRedirect('/login');
        $this->get('/laporan-penemuan/create')->assertRedirect('/login');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/laporan-penemuan')->assertForbidden();
        $this->actingAs($admin)->get('/laporan-penemuan/create')->assertForbidden();
    }

    public function test_user_can_submit_t2_online_with_optional_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['name' => 'Daffa', 'phone' => '08123450000']);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Aksesori', 'is_active' => true]);

        // Gunakan PNG 1x1 valid agar rule image berjalan tanpa ekstensi GD.
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $foto = UploadedFile::fake()->createWithContent('tempat-pensil.png', $tinyPng);

        $response = $this->actingAs($user)->post('/laporan-penemuan', [
            'nama_gedung' => 'gedung b',
            'detail_lokasi' => 'Area lobi lantai 1',
            'waktu_ditemukan' => '2026-12-07T11:15',
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Tempat Pensil Biru',
            'deskripsi' => 'Bahan kain biru dengan resleting putih',
            'foto' => $foto,
            'nama_penemu' => '',
            'kontak_penemu' => '',
        ]);

        $laporan = LaporanPenemuan::query()->first();
        $this->assertNotNull($laporan);
        $response->assertRedirect("/laporan-penemuan/{$laporan->id}");

        $this->assertSame($user->id, $laporan->user_id);
        $this->assertSame($user->id, $laporan->recorded_by);
        $this->assertSame($gedungB->id, $laporan->lokasi_id);
        $this->assertSame($kategori->id, $laporan->kategori_id);
        $this->assertSame('Tempat Pensil Biru', $laporan->nama_barang);
        $this->assertSame('Daffa', $laporan->nama_penemu);
        $this->assertSame('08123450000', $laporan->kontak_penemu);
        $this->assertSame(LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN, $laporan->status);
        $this->assertNotNull($laporan->foto_path);
        Storage::disk('public')->assertExists($laporan->foto_path);
    }

    public function test_t2_rejects_inactive_gedung_or_inactive_kategori(): void
    {
        $user = User::factory()->create();
        Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        Lokasi::query()->create(['nama_gedung' => 'Gedung Lama', 'is_active' => false]);
        $activeKategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);
        $inactiveKategori = Kategori::query()->create(['nama_kategori' => 'Arsip Lama', 'is_active' => false]);

        $this->actingAs($user)
            ->from('/laporan-penemuan/create')
            ->post('/laporan-penemuan', [
                'nama_gedung' => 'Gedung Lama',
                'detail_lokasi' => 'Koridor',
                'waktu_ditemukan' => '2026-12-07T09:00',
                'kategori_id' => $activeKategori->id,
                'nama_barang' => 'Tumbler',
                'deskripsi' => 'Tumbler silver',
            ])
            ->assertRedirect('/laporan-penemuan/create')
            ->assertSessionHasErrors('nama_gedung');

        $this->actingAs($user)
            ->from('/laporan-penemuan/create')
            ->post('/laporan-penemuan', [
                'nama_gedung' => 'Gedung A',
                'detail_lokasi' => 'Koridor',
                'waktu_ditemukan' => '2026-12-07T09:00',
                'kategori_id' => $inactiveKategori->id,
                'nama_barang' => 'Tumbler',
                'deskripsi' => 'Tumbler silver',
            ])
            ->assertRedirect('/laporan-penemuan/create')
            ->assertSessionHasErrors('kategori_id');

        $this->assertDatabaseCount('laporan_penemuans', 0);
    }

    public function test_user_can_only_view_own_reports_while_resepsionis_records_walk_in_and_views_all(): void
    {
        $userA = User::factory()->create(['name' => 'Mahasiswa A']);
        $userB = User::factory()->create(['name' => 'Mahasiswa B']);
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Petugas A']);
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Tas & Dompet', 'is_active' => true]);

        $laporanMilikA = LaporanPenemuan::query()->create([
            'user_id' => $userA->id,
            'recorded_by' => $userA->id,
            'lokasi_id' => $gedungA->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Dompet Hitam',
            'deskripsi' => 'Ditemukan di bangku depan',
            'detail_lokasi' => 'Teras Gedung A',
            'waktu_ditemukan' => now(),
            'nama_penemu' => $userA->name,
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        // User B tidak boleh membuka detail milik User A.
        $this->actingAs($userB)
            ->get("/laporan-penemuan/{$laporanMilikA->id}")
            ->assertForbidden();

        // Resepsionis wajib mengisi nama penemu untuk layanan langsung tanpa akun.
        $this->actingAs($resepsionis)
            ->from('/laporan-penemuan/create')
            ->post('/laporan-penemuan', [
                'nama_gedung' => 'Gedung A',
                'detail_lokasi' => 'Tangga timur',
                'waktu_ditemukan' => '2026-12-07T12:00',
                'kategori_id' => $kategori->id,
                'nama_barang' => 'Payung Lipat',
                'deskripsi' => 'Payung lipat warna biru dongker',
                'nama_penemu' => '',
            ])
            ->assertRedirect('/laporan-penemuan/create')
            ->assertSessionHasErrors('nama_penemu');

        $this->actingAs($resepsionis)
            ->post('/laporan-penemuan', [
                'nama_gedung' => 'Gedung A',
                'detail_lokasi' => 'Tangga timur',
                'waktu_ditemukan' => '2026-12-07T12:00',
                'kategori_id' => $kategori->id,
                'nama_barang' => 'Payung Lipat',
                'deskripsi' => 'Payung lipat warna biru dongker',
                'nama_penemu' => 'Satpam Gedung A',
                'kontak_penemu' => '081900011122',
            ])
            ->assertRedirect();

        $walkIn = LaporanPenemuan::query()->where('nama_barang', 'Payung Lipat')->first();
        $this->assertNotNull($walkIn);
        $this->assertNull($walkIn->user_id);
        $this->assertSame($resepsionis->id, $walkIn->recorded_by);
        $this->assertSame(LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN, $walkIn->status);

        $this->actingAs($resepsionis)
            ->get('/laporan-penemuan?q=Payung')
            ->assertOk()
            ->assertSee('Payung Lipat')
            ->assertDontSee('Dompet Hitam');
    }

    public function test_kategori_used_by_t2_cannot_be_deleted_by_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $lokasi = Lokasi::query()->create(['nama_gedung' => 'Gedung C', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Kunci', 'is_active' => true]);

        LaporanPenemuan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $lokasi->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Kunci Motor',
            'deskripsi' => 'Gantungan merah',
            'detail_lokasi' => 'Parkiran C',
            'waktu_ditemukan' => now(),
            'nama_penemu' => $user->name,
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/kategoris/{$kategori->id}")
            ->assertRedirect('/admin/kategoris')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }
}
