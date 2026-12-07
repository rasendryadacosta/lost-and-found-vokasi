<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResepsionisAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_resepsionis_management(): void
    {
        $user = User::factory()->create();
        $resepsionis = User::factory()->resepsionis()->create();

        $this->actingAs($user)->get('/admin/resepsionis')->assertForbidden();
        $this->actingAs($resepsionis)->get('/admin/resepsionis')->assertForbidden();
    }

    public function test_admin_can_create_update_search_and_toggle_resepsionis_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Tambah akun resepsionis baru.
        $this->post('/admin/resepsionis', [
            'name' => 'Petugas Gedung C',
            'email' => 'petugas.c@vokasi.unair.ac.id',
            'phone' => '081299998888',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'is_active' => '1',
        ])->assertRedirect('/admin/resepsionis');

        $account = User::query()->where('email', 'petugas.c@vokasi.unair.ac.id')->first();
        $this->assertNotNull($account);
        $this->assertTrue($account->hasRole(Role::RESEPSIONIS));
        $this->assertTrue($account->is_active);
        $this->assertTrue(Hash::check('rahasia123', $account->password));

        // Pencarian pada daftar akun resepsionis.
        $this->get('/admin/resepsionis?q=Gedung+C')
            ->assertOk()
            ->assertSee('Petugas Gedung C');

        // Ubah nama tanpa mengganti kata sandi.
        $this->put("/admin/resepsionis/{$account->id}", [
            'name' => 'Petugas Utama Gedung C',
            'email' => 'petugas.c@vokasi.unair.ac.id',
            'phone' => '081299990000',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertRedirect('/admin/resepsionis');

        $account->refresh();
        $this->assertSame('Petugas Utama Gedung C', $account->name);
        $this->assertTrue(Hash::check('rahasia123', $account->password));

        // Nonaktifkan akun lalu cek middleware menolak aksesnya.
        $this->patch("/admin/resepsionis/{$account->id}/toggle-status")
            ->assertRedirect('/admin/resepsionis');

        $account->refresh();
        $this->assertFalse($account->is_active);

        $this->actingAs($account)->get('/resepsionis/dashboard')->assertForbidden();
    }

    public function test_admin_cannot_edit_non_resepsionis_via_resepsionis_route(): void
    {
        $admin = User::factory()->admin()->create();
        $regularUser = User::factory()->create();

        $this->actingAs($admin)
            ->get("/admin/resepsionis/{$regularUser->id}/edit")
            ->assertNotFound();
    }
}
