<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\LaporanKehilangan;
use App\Models\Lokasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanKehilanganTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_admin_cannot_access_t1_routes(): void
    {
        $this->get('/laporan-kehilangan')->assertRedirect('/login');
        $this->get('/laporan-kehilangan/create')->assertRedirect('/login');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/laporan-kehilangan')->assertForbidden();
        $this->actingAs($admin)->get('/laporan-kehilangan/create')->assertForbidden();
    }

    public function test_user_can_submit_header_and_multiple_items_with_matching_active_gedung(): void
    {
        $user = User::factory()->create(['name' => 'Alvito', 'phone' => '08123456789']);
        $gedungC = Lokasi::query()->create(['nama_gedung' => 'Gedung C', 'is_active' => true]);
        $elektronik = Kategori::query()->create(['nama_kategori' => 'Elektronik', 'is_active' => true]);
        $kartu = Kategori::query()->create(['nama_kategori' => 'Kartu & Dokumen', 'is_active' => true]);

        $response = $this->actingAs($user)->post('/laporan-kehilangan', [
            'nama_gedung' => 'gedung c',
            'detail_lokasi' => 'Lab RKPL Lantai 1',
            'waktu_kejadian' => '2026-12-07T10:30',
            'nama_pelapor' => '',
            'kontak_pelapor' => '',
            'catatan' => 'Tertinggal setelah praktikum',
            'items' => [
                [
                    'kategori_id' => $elektronik->id,
                    'nama_barang' => 'Flashdisk SanDisk 32GB',
                    'ciri_barang' => 'Warna hitam merah dengan gantungan tali biru',
                ],
                [
                    'kategori_id' => $kartu->id,
                    'nama_barang' => 'KTM UNAIR',
                    'ciri_barang' => 'Atas nama Alvito',
                ],
            ],
        ]);

        $laporan = LaporanKehilangan::query()->first();
        $this->assertNotNull($laporan);
        $response->assertRedirect("/laporan-kehilangan/{$laporan->id}");

        $this->assertSame($user->id, $laporan->user_id);
        $this->assertSame($user->id, $laporan->recorded_by);
        $this->assertSame($gedungC->id, $laporan->lokasi_id);
        $this->assertSame('Lab RKPL Lantai 1', $laporan->detail_lokasi);
        $this->assertSame('Alvito', $laporan->nama_pelapor);
        $this->assertSame('08123456789', $laporan->kontak_pelapor);
        $this->assertSame('terbuka', $laporan->status);

        $this->assertDatabaseCount('detail_laporan_kehilangan', 2);
        $this->assertDatabaseHas('detail_laporan_kehilangan', [
            'laporan_kehilangan_id' => $laporan->id,
            'nama_barang' => 'Flashdisk SanDisk 32GB',
            'status' => 'terbuka',
        ]);
        $this->assertDatabaseHas('detail_laporan_kehilangan', [
            'laporan_kehilangan_id' => $laporan->id,
            'nama_barang' => 'KTM UNAIR',
            'status' => 'terbuka',
        ]);
    }

    public function test_t1_rejects_unknown_or_inactive_gedung_and_rolls_back_invalid_detail(): void
    {
        $user = User::factory()->create();
        Lokasi::query()->create(['nama_gedung' => 'Gedung A', 'is_active' => true]);
        Lokasi::query()->create(['nama_gedung' => 'Gedung Lama', 'is_active' => false]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Aksesori', 'is_active' => true]);

        // Gedung nonaktif ditolak.
        $this->actingAs($user)
            ->from('/laporan-kehilangan/create')
            ->post('/laporan-kehilangan', [
                'nama_gedung' => 'Gedung Lama',
                'detail_lokasi' => 'Ruang 101',
                'waktu_kejadian' => '2026-12-07T09:00',
                'items' => [
                    [
                        'kategori_id' => $kategori->id,
                        'nama_barang' => 'Jam Tangan',
                        'ciri_barang' => 'Tali kulit coklat',
                    ],
                ],
            ])
            ->assertRedirect('/laporan-kehilangan/create')
            ->assertSessionHasErrors('nama_gedung');

        // Detail ke-2 tidak lengkap -> seluruh laporan batal disimpan.
        $this->actingAs($user)
            ->from('/laporan-kehilangan/create')
            ->post('/laporan-kehilangan', [
                'nama_gedung' => 'Gedung A',
                'detail_lokasi' => 'Kelas 203',
                'waktu_kejadian' => '2026-12-07T09:00',
                'items' => [
                    [
                        'kategori_id' => $kategori->id,
                        'nama_barang' => 'Jam Tangan',
                        'ciri_barang' => 'Tali kulit coklat',
                    ],
                    [
                        'kategori_id' => $kategori->id,
                        'nama_barang' => 'Kacamata',
                        'ciri_barang' => '',
                    ],
                ],
            ])
            ->assertRedirect('/laporan-kehilangan/create')
            ->assertSessionHasErrors('items.1.ciri_barang');

        $this->assertDatabaseCount('laporan_kehilangan', 0);
        $this->assertDatabaseCount('detail_laporan_kehilangan', 0);
    }

    public function test_user_can_view_all_reports_but_only_owner_sees_contact_while_resepsionis_can_record_walk_in_and_view_all(): void
    {
        $userA = User::factory()->create(['name' => 'User A']);
        $userB = User::factory()->create(['name' => 'User B']);
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Resepsionis B']);
        $gedungB = Lokasi::query()->create(['nama_gedung' => 'Gedung B', 'is_active' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Tas & Dompet', 'is_active' => true]);

        $laporanB = LaporanKehilangan::query()->create([
            'user_id' => $userB->id,
            'recorded_by' => $userB->id,
            'lokasi_id' => $gedungB->id,
            'detail_lokasi' => 'Lab Bahasa Lantai 3',
            'waktu_kejadian' => now(),
            'nama_pelapor' => 'User B',
            'kontak_pelapor' => '081111111111',
            'status' => LaporanKehilangan::STATUS_TERBUKA,
        ]);
        $laporanB->details()->create([
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Dompet Hitam',
            'ciri_barang' => 'Berisi kartu mahasiswa',
            'status' => 'terbuka',
        ]);

        // User A boleh melihat laporan milik User B, tetapi kontak pelapor disembunyikan.
        $this->actingAs($userA)->get("/laporan-kehilangan/{$laporanB->id}")
            ->assertOk()
            ->assertSee('Dompet Hitam')
            ->assertDontSee('081111111111');
        $this->actingAs($userA)->get('/laporan-kehilangan')->assertOk()->assertSee('Dompet Hitam');
        // Filter "Laporan saya" hanya menampilkan milik sendiri.
        $this->actingAs($userA)->get('/laporan-kehilangan?milik=1')->assertOk()->assertDontSee('Dompet Hitam');

        // Resepsionis mencatat laporan langsung untuk pelapor tanpa akun.
        $this->actingAs($resepsionis)->post('/laporan-kehilangan', [
            'nama_gedung' => 'Gedung B',
            'detail_lokasi' => 'Mushola Lantai 1',
            'waktu_kejadian' => '2026-12-07T12:15',
            'nama_pelapor' => 'Tamu Tanpa Akun',
            'kontak_pelapor' => '089876543210',
            'items' => [
                [
                    'kategori_id' => $kategori->id,
                    'nama_barang' => 'Pouch Merah',
                    'ciri_barang' => 'Berisi kabel charger',
                ],
            ],
        ])->assertRedirect();

        $walkIn = LaporanKehilangan::query()->where('nama_pelapor', 'Tamu Tanpa Akun')->first();
        $this->assertNotNull($walkIn);
        $this->assertNull($walkIn->user_id);
        $this->assertSame($resepsionis->id, $walkIn->recorded_by);

        // Resepsionis melihat seluruh laporan, termasuk milik User B dan laporan langsung.
        $this->actingAs($resepsionis)
            ->get('/laporan-kehilangan')
            ->assertOk()
            ->assertSee('Dompet Hitam')
            ->assertSee('Pouch Merah');

        // Halaman publik menampilkan ringkasan barang tanpa membocorkan kontak pelapor.
        $this->post('/logout');
        $this->get('/')
            ->assertOk()
            ->assertSee('Dompet Hitam')
            ->assertSee('Pouch Merah')
            ->assertDontSee('081111111111')
            ->assertDontSee('089876543210');
    }
}
