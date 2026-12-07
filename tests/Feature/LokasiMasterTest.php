<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanKehilangan;
use App\Models\Lokasi;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\LokasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LokasiMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_master_lokasi(): void
    {
        $this->get('/admin/lokasis')->assertRedirect('/login');

        $user = User::factory()->create();
        $resepsionis = User::factory()->resepsionis()->create();

        $this->actingAs($user)->get('/admin/lokasis')->assertForbidden();
        $this->actingAs($resepsionis)->get('/admin/lokasis')->assertForbidden();
    }

    public function test_admin_can_crud_search_and_toggle_lokasi(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Tambah data lokasi baru.
        $this->post('/admin/lokasis', [
            'nama_gedung' => 'Gedung D',
            'is_active' => '1',
        ])->assertRedirect('/admin/lokasis');

        $lokasi = Lokasi::query()->where('nama_gedung', 'Gedung D')->first();
        $this->assertNotNull($lokasi);
        $this->assertTrue($lokasi->is_active);

        // Tolak duplikasi nama gedung meskipun berbeda huruf besar/kecil.
        $this->from('/admin/lokasis/create')
            ->post('/admin/lokasis', [
                'nama_gedung' => 'gedung d',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/lokasis/create')
            ->assertSessionHasErrors('nama_gedung');

        // Pencarian lokasi pada halaman index.
        $this->get('/admin/lokasis?q=Gedung+D')
            ->assertOk()
            ->assertSee('Gedung D');

        // Ubah nama gedung dan nonaktifkan lewat toggle.
        $this->put("/admin/lokasis/{$lokasi->id}", [
            'nama_gedung' => 'Gedung Vokasi D',
            'is_active' => '1',
        ])->assertRedirect('/admin/lokasis');

        $this->patch("/admin/lokasis/{$lokasi->id}/toggle-status")
            ->assertRedirect('/admin/lokasis');

        $lokasi->refresh();
        $this->assertSame('Gedung Vokasi D', $lokasi->nama_gedung);
        $this->assertFalse($lokasi->is_active);

        // Hapus lokasi yang belum dipakai transaksi.
        $this->delete("/admin/lokasis/{$lokasi->id}")
            ->assertRedirect('/admin/lokasis')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('lokasis', ['id' => $lokasi->id]);
    }

    public function test_lokasi_used_by_laporan_kehilangan_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $lokasi = Lokasi::query()->create(['nama_gedung' => 'Gedung C', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);

        $laporan = LaporanKehilangan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $lokasi->id,
            'detail_lokasi' => 'LAB RKPL',
            'waktu_kejadian' => now(),
            'nama_pelapor' => $user->name,
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);
        $laporan->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Mouse Wireless',
            'ciri_barang' => 'Warna hitam',
            'status' => 'terbuka',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/lokasis/{$lokasi->id}")
            ->assertRedirect('/admin/lokasis')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('lokasis', ['id' => $lokasi->id]);
    }

    public function test_lokasi_and_kategori_seeders_are_idempotent(): void
    {
        $this->seed(LokasiSeeder::class);
        $this->seed(LokasiSeeder::class);
        $this->seed(KategoriSeeder::class);
        $this->seed(KategoriSeeder::class);

        $this->assertDatabaseCount('lokasis', 3);
        $this->assertDatabaseHas('lokasis', ['nama_gedung' => 'Gedung A']);
        $this->assertDatabaseHas('lokasis', ['nama_gedung' => 'Gedung B']);
        $this->assertDatabaseHas('lokasis', ['nama_gedung' => 'Gedung C']);
        $this->assertDatabaseCount('kategoris', 6);
    }
}
