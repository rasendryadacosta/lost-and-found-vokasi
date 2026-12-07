<?php

namespace Tests\Unit;

use App\Models\Kategori;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\PenerimaanTitipan;
use App\Models\TempatPenyimpanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_m1_m3_and_t3_eloquent_relations_work_correctly(): void
    {
        $resepsionis = User::factory()->resepsionis()->create();
        $lokasi = Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);

        $tempat = TempatPenyimpanan::query()->create([
            'lokasi_id' => $lokasi->id,
            'nama_tempat' => 'Loker A-01',
            'is_active' => true,
        ]);

        $temuan = LaporanPenemuan::query()->create([
            'user_id' => null,
            'recorded_by' => $resepsionis->id,
            'lokasi_id' => $lokasi->id,
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Charger Laptop',
            'detail_lokasi' => 'Ruang 102',
            'waktu_ditemukan' => now()->subHour(),
            'nama_penemu' => 'Mahasiswa',
            'status' => LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);

        $titipan = PenerimaanTitipan::query()->create([
            'laporan_penemuan_id' => $temuan->id,
            'tempat_penyimpanan_id' => $tempat->id,
            'lokasi_id' => $lokasi->id,
            'received_by' => $resepsionis->id,
            'waktu_penerimaan' => now(),
        ]);

        $this->assertTrue($tempat->lokasi->is($lokasi));
        $this->assertTrue($lokasi->tempatPenyimpanans->contains($tempat));
        $this->assertTrue($lokasi->penerimaanTitipans->contains($titipan));
        $this->assertTrue($kategori->laporanPenemuans->contains($temuan));
        $this->assertTrue($temuan->penerimaanTitipan->is($titipan));
        $this->assertTrue($titipan->laporanPenemuan->is($temuan));
        $this->assertTrue($titipan->tempatPenyimpanan->is($tempat));
        $this->assertTrue($titipan->penerima->is($resepsionis));
        $this->assertTrue($tempat->isUsedInTransactions());
        $this->assertTrue($lokasi->isUsedInTransactions());
        $this->assertSame('Tersedia Diklaim', $temuan->statusLabel());
    }
}
