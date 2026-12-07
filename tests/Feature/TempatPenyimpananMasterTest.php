<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\PenerimaanTitipan;
use App\Models\TempatPenyimpanan;
use App\Models\User;
use Database\Seeders\LokasiSeeder;
use Database\Seeders\TempatPenyimpananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TempatPenyimpananMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_master_tempat_penyimpanan(): void
    {
        $this->get('/admin/tempat-penyimpanans')->assertRedirect('/login');

        $user = User::factory()->create();
        $resepsionis = User::factory()->resepsionis()->create();

        $this->actingAs($user)->get('/admin/tempat-penyimpanans')->assertForbidden();
        $this->actingAs($resepsionis)->get('/admin/tempat-penyimpanans')->assertForbidden();
    }

    public function test_admin_can_crud_search_filter_and_toggle_tempat_penyimpanan(): void
    {
        $admin = User::factory()->admin()->create();
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);

        $this->actingAs($admin);

        // Tambah tempat penyimpanan di Gedung A.
        $this->post('/admin/tempat-penyimpanans', [
            'lokasi_id' => $gedungA->id,
            'nama_tempat' => 'Loker A-01',
            'keterangan' => 'Loker dekat pintu masuk',
            'is_active' => '1',
        ])->assertRedirect('/admin/tempat-penyimpanans');

        $tempat = TempatPenyimpanan::query()->where('nama_tempat', 'Loker A-01')->first();
        $this->assertNotNull($tempat);
        $this->assertSame($gedungA->id, $tempat->lokasi_id);
        $this->assertTrue($tempat->is_active);

        // Tolak duplikasi nama tempat (case-insensitive) di gedung yang sama.
        $this->from('/admin/tempat-penyimpanans/create')
            ->post('/admin/tempat-penyimpanans', [
                'lokasi_id' => $gedungA->id,
                'nama_tempat' => 'loker a-01',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/tempat-penyimpanans/create')
            ->assertSessionHasErrors('nama_tempat');

        // Nama tempat yang sama diperbolehkan jika berbeda gedung.
        $this->post('/admin/tempat-penyimpanans', [
            'lokasi_id' => $gedungB->id,
            'nama_tempat' => 'Loker Utama',
            'is_active' => '1',
        ])->assertRedirect('/admin/tempat-penyimpanans');

        // Pencarian dan filter gedung.
        $this->get("/admin/tempat-penyimpanans?q=Loker+A-01&lokasi_id={$gedungA->id}")
            ->assertOk()
            ->assertSee('Loker A-01')
            ->assertDontSee('Loker Utama');

        // Ubah dan toggle status.
        $this->put("/admin/tempat-penyimpanans/{$tempat->id}", [
            'lokasi_id' => $gedungA->id,
            'nama_tempat' => 'Loker A-01 Baru',
            'keterangan' => 'Sudah diperbarui',
            'is_active' => '1',
        ])->assertRedirect('/admin/tempat-penyimpanans');

        $this->patch("/admin/tempat-penyimpanans/{$tempat->id}/toggle-status")
            ->assertRedirect('/admin/tempat-penyimpanans');

        $tempat->refresh();
        $this->assertSame('Loker A-01 Baru', $tempat->nama_tempat);
        $this->assertFalse($tempat->is_active);

        // Hapus tempat penyimpanan yang belum dipakai transaksi.
        $this->delete("/admin/tempat-penyimpanans/{$tempat->id}")
            ->assertRedirect('/admin/tempat-penyimpanans')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tempat_penyimpanans', ['id' => $tempat->id]);
    }

    public function test_admin_cannot_assign_inactive_gedung_to_new_tempat_penyimpanan(): void
    {
        $admin = User::factory()->admin()->create();
        $gedungNonaktif = Lokasi::query()->create(['nama_gedung' => 'Gedung Lama', 'is_active' => false]);

        $this->actingAs($admin)
            ->from('/admin/tempat-penyimpanans/create')
            ->post('/admin/tempat-penyimpanans', [
                'lokasi_id' => $gedungNonaktif->id,
                'nama_tempat' => 'Loker Lama',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/tempat-penyimpanans/create')
            ->assertSessionHasErrors('lokasi_id');

        $this->assertDatabaseCount('tempat_penyimpanans', 0);
    }

    public function test_tempat_penyimpanan_used_by_penerimaan_titipan_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $resepsionis = User::factory()->resepsionis()->create();
        $gedungC = Lokasi::query()->create(['nama_gedung' => 'Gedung C', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);
        $tempat = TempatPenyimpanan::query()->create([
            'lokasi_id' => $gedungC->id,
            'nama_tempat' => 'Loker C-01',
            'is_active' => true,
        ]);

        $temuan = LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $gedungC->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Powerbank Anker',
            'deskripsi' => 'Warna hitam',
            'detail_lokasi' => 'Lab Jarkom',
            'waktu_ditemukan' => now()->subHour(),
            'nama_penemu' => 'Mahasiswa',
            'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);

        PenerimaanTitipan::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'tempat_penyimpanan_id' => $tempat->id,
            'lokasi_id' => $gedungC->id,
            'received_by' => $resepsionis->id,
            'waktu_penerimaan' => now(),
        ]);

        $this->actingAs($admin)
            ->delete("/admin/tempat-penyimpanans/{$tempat->id}")
            ->assertRedirect('/admin/tempat-penyimpanans')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tempat_penyimpanans', ['id' => $tempat->id]);
    }

    public function test_tempat_penyimpanan_seeder_is_idempotent(): void
    {
        $this->seed(LokasiSeeder::class);
        $this->seed(TempatPenyimpananSeeder::class);
        $this->seed(TempatPenyimpananSeeder::class);

        $this->assertDatabaseCount('tempat_penyimpanans', 7);
        $this->assertDatabaseHas('tempat_penyimpanans', ['nama_tempat' => 'Loker A-01']);
        $this->assertDatabaseHas('tempat_penyimpanans', ['nama_tempat' => 'Loker B-01']);
        $this->assertDatabaseHas('tempat_penyimpanans', ['nama_tempat' => 'Loker C-01']);
    }

    public function test_master_tempat_penyimpanan_list_is_paginated(): void
    {
        $admin = User::factory()->admin()->create();
        $gedungA = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);

        for ($i = 1; $i <= 12; $i++) {
            TempatPenyimpanan::query()->create([
                'lokasi_id' => $gedungA->id,
                'nama_tempat' => sprintf('Loker P-%02d', $i),
                'is_active' => true,
            ]);
        }

        $this->actingAs($admin)
            ->get('/admin/tempat-penyimpanans')
            ->assertOk()
            ->assertSee('Loker P-01')
            ->assertSee('Loker P-10')
            ->assertDontSee('Loker P-11');

        $this->actingAs($admin)
            ->get('/admin/tempat-penyimpanans?page=2')
            ->assertOk()
            ->assertSee('Loker P-11')
            ->assertSee('Loker P-12');
    }
}
