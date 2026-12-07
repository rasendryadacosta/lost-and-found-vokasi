<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class LayoutAndComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_layout_displays_public_navigation_and_footer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Daftar barang')
            ->assertSee('Panduan')
            ->assertSee('Daftar')
            ->assertSee('Masuk')
            ->assertSee('Layanan resepsionis Gedung A, B, dan C');
    }

    public function test_user_role_layout_displays_user_navigation(): void
    {
        $user = User::factory()->create(['name' => 'Daffa Mahasiswa']);

        $this->actingAs($user)
            ->get('/user/dashboard')
            ->assertOk()
            ->assertSee('Beranda')
            ->assertSee('Laporan Kehilangan')
            ->assertSee('Riwayat saya')
            ->assertSee('Daffa Mahasiswa (User)')
            ->assertSee('Keluar');
    }

    public function test_resepsionis_role_layout_displays_sidebar_navigation(): void
    {
        $resepsionis = User::factory()->resepsionis()->create(['name' => 'Petugas Gedung B']);

        $this->actingAs($resepsionis)
            ->get('/resepsionis/dashboard')
            ->assertOk()
            ->assertSee('Layanan barang hilang')
            ->assertSee('Antrean layanan')
            ->assertSee('Laporan kehilangan')
            ->assertSee('Kembali ke situs publik')
            ->assertSee('Petugas Gedung B (Resepsionis)');
    }

    public function test_admin_role_layout_displays_sidebar_navigation(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Vokasi']);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Pengelolaan layanan')
            ->assertSee('Lokasi')
            ->assertSee('Kategori barang')
            ->assertSee('Tempat penyimpanan')
            ->assertSee('Akun resepsionis')
            ->assertSee('Rekap')
            ->assertSee('Admin Vokasi (Admin)');
    }

    public function test_reusable_blade_components_render_expected_variants_and_errors(): void
    {
        $errorBag = new ViewErrorBag();
        $errorBag->put('default', new MessageBag(['nama_gedung' => ['Masukkan Gedung A, Gedung B, atau Gedung C.']]));
        view()->share('errors', $errorBag);

        $badgeHtml = Blade::render('<x-status-badge status="tersedia_diklaim" />');
        $this->assertStringContainsString('badge-sedia', $badgeHtml);
        $this->assertStringContainsString('Tersedia diklaim', $badgeHtml);

        $processBadgeHtml = Blade::render('<x-status-badge status="menunggu_dititipkan" />');
        $this->assertStringContainsString('badge-proses', $processBadgeHtml);
        $this->assertStringContainsString('Menunggu dititipkan', $processBadgeHtml);

        $buttonHtml = Blade::render('<x-button variant="danger" type="submit">Hapus</x-button>');
        $this->assertStringContainsString('btn-danger', $buttonHtml);
        $this->assertStringContainsString('Hapus', $buttonHtml);

        $alertHtml = Blade::render('<x-alert type="info" title="Catatan">Gunakan status nonaktif.</x-alert>');
        $this->assertStringContainsString('alert-info', $alertHtml);
        $this->assertStringContainsString('Catatan', $alertHtml);

        $inputHtml = Blade::render('<x-form.input name="nama_gedung" label="Gedung" value="Gedung D" required />');
        $this->assertStringContainsString('is-invalid', $inputHtml);
        $this->assertStringContainsString('Masukkan Gedung A, Gedung B, atau Gedung C.', $inputHtml);

        $textareaHtml = Blade::render('<x-form.textarea name="deskripsi" label="Deskripsi" value="Warna biru" />');
        $this->assertStringContainsString('Warna biru', $textareaHtml);

        $selectHtml = Blade::render('<x-form.select name="kategori_id" label="Kategori" :options="[1 => \'Elektronik\']" selected="1" />');
        $this->assertStringContainsString('Elektronik', $selectHtml);
        $this->assertStringContainsString('selected', $selectHtml);
    }
}
