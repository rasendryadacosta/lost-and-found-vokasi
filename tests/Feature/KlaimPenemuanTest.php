<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\KlaimPenemuan;
use App\Models\LaporanKehilangan;
use App\Models\Lokasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KlaimPenemuanTest extends TestCase
{
    use RefreshDatabase;

    private function laporan(User $owner): LaporanKehilangan
    {
        $gedung = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);

        $laporan = LaporanKehilangan::query()->create([
            'user_id' => $owner->id,
            'recorded_by' => $owner->id,
            'lokasi_id' => $gedung->id,
            'detail_lokasi' => 'Ruang 101',
            'waktu_kejadian' => now(),
            'nama_pelapor' => $owner->name,
            'kontak_pelapor' => '081200000001',
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);
        $laporan->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Powerbank Biru',
            'ciri_barang' => 'Stiker bintang',
            'status' => 'terbuka',
        ]);

        return $laporan;
    }

    public function test_other_user_can_report_found_and_owner_confirms(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik']);
        $finder = User::factory()->create(['name' => 'Penemu']);
        $laporan = $this->laporan($owner);
        $detail = $laporan->details()->first();

        $this->actingAs($finder)->get("/laporan-kehilangan/{$laporan->id}")
            ->assertOk()->assertSee('Saya menemukan barang ini');

        $this->actingAs($finder)->post("/laporan-kehilangan/{$laporan->id}/penemuan", [
            'detail_laporan_kehilangan_id' => $detail->id,
            'kontak_penemu' => '081299999999',
            'keterangan' => 'Ada di meja dosen',
        ])->assertRedirect("/laporan-kehilangan/{$laporan->id}");

        $klaim = KlaimPenemuan::query()->firstOrFail();
        $this->assertSame('diajukan', $klaim->status);

        // Pengajuan ganda yang masih menunggu ditolak.
        $this->actingAs($finder)->post("/laporan-kehilangan/{$laporan->id}/penemuan", [
            'detail_laporan_kehilangan_id' => $detail->id,
            'kontak_penemu' => '081299999999',
            'keterangan' => 'lagi',
        ])->assertSessionHasErrors('detail_laporan_kehilangan_id');
        $this->assertDatabaseCount('klaim_penemuan', 1);

        // Pemilik melihat pengajuan dan memutuskan; pihak lain tidak boleh.
        $this->actingAs($owner)->get("/laporan-kehilangan/{$laporan->id}")->assertOk()->assertSee('Ada di meja dosen');
        $stranger = User::factory()->create();
        $this->actingAs($stranger)->patch("/klaim-penemuan/{$klaim->id}", ['keputusan' => 'dikonfirmasi'])->assertForbidden();
        $this->actingAs($owner)->patch("/klaim-penemuan/{$klaim->id}", ['keputusan' => 'dikonfirmasi'])->assertRedirect();
        $this->assertSame('dikonfirmasi', $klaim->fresh()->status);
    }

    public function test_owner_cannot_report_found_on_own_report(): void
    {
        $owner = User::factory()->create();
        $laporan = $this->laporan($owner);

        $this->actingAs($owner)->post("/laporan-kehilangan/{$laporan->id}/penemuan", [
            'detail_laporan_kehilangan_id' => $laporan->details()->first()->id,
            'kontak_penemu' => '0812',
            'keterangan' => 'x',
        ])->assertSessionHasErrors('detail_laporan_kehilangan_id');
        $this->assertDatabaseCount('klaim_penemuan', 0);
    }
}
