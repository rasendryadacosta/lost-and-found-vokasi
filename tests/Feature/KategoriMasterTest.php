<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanKehilangan;
use App\Models\Lokasi;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_master_kategori(): void
    {
        $this->get('/admin/kategoris')->assertRedirect('/login');

        $user = User::factory()->create();
        $resepsionis = User::factory()->resepsionis()->create();

        $this->actingAs($user)->get('/admin/kategoris')->assertForbidden();
        $this->actingAs($resepsionis)->get('/admin/kategoris')->assertForbidden();
    }

    public function test_admin_can_crud_search_paginate_and_toggle_kategori(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Tambah kategori baru.
        $this->post('/admin/kategoris', [
            'nama_kategori' => 'Alat Tulis',
            'is_active' => '1',
        ])->assertRedirect('/admin/kategoris');

        $kategori = Kategori::query()->where('nama_kategori', 'Alat Tulis')->first();
        $this->assertNotNull($kategori);
        $this->assertTrue($kategori->is_active);

        // Tolak input kosong dan duplikasi case-insensitive.
        $this->from('/admin/kategoris/create')
            ->post('/admin/kategoris', ['nama_kategori' => ''])
            ->assertRedirect('/admin/kategoris/create')
            ->assertSessionHasErrors('nama_kategori');

        $this->from('/admin/kategoris/create')
            ->post('/admin/kategoris', [
                'nama_kategori' => 'alat tulis',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/kategoris/create')
            ->assertSessionHasErrors('nama_kategori');

        // Pencarian kategori pada halaman daftar.
        $this->get('/admin/kategoris?q=Tulis')
            ->assertOk()
            ->assertSee('Alat Tulis');

        // Pagination berjalan saat data lebih dari 10.
        for ($i = 1; $i <= 11; $i++) {
            Kategori::query()->create([
                'nama_kategori' => "Kategori Tambahan {$i}",
                'is_active' => true,
            ]);
        }

        $this->get('/admin/kategoris?page=2')
            ->assertOk()
            ->assertSee('Menampilkan 11–12 dari 12 data');

        // Ubah nama kategori dan nonaktifkan via toggle.
        $this->put("/admin/kategoris/{$kategori->id}", [
            'nama_kategori' => 'Alat Tulis Kantor',
            'is_active' => '1',
        ])->assertRedirect('/admin/kategoris');

        $this->patch("/admin/kategoris/{$kategori->id}/toggle-status")
            ->assertRedirect('/admin/kategoris');

        $kategori->refresh();
        $this->assertSame('Alat Tulis Kantor', $kategori->nama_kategori);
        $this->assertFalse($kategori->is_active);

        // Hapus kategori yang belum dipakai transaksi.
        $this->delete("/admin/kategoris/{$kategori->id}")
            ->assertRedirect('/admin/kategoris')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kategoris', ['id' => $kategori->id]);
    }

    public function test_kategori_used_by_laporan_kehilangan_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $lokasi = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);

        $laporan = LaporanKehilangan::query()->create([
            'user_id' => $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $lokasi->id,
            'detail_lokasi' => 'Ruang 102',
            'waktu_kejadian' => now(),
            'nama_pelapor' => $user->name,
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);

        $laporan->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Powerbank',
            'ciri_barang' => 'Putih 10000mAh',
            'status' => 'terbuka',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/kategoris/{$kategori->id}")
            ->assertRedirect('/admin/kategoris')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id]);
    }

    public function test_kategori_seeder_is_idempotent(): void
    {
        $this->seed(KategoriSeeder::class);
        $this->seed(KategoriSeeder::class);

        $this->assertDatabaseCount('kategoris', 6);
        $this->assertDatabaseHas('kategoris', ['nama_kategori' => 'Elektronik']);
    }
}
