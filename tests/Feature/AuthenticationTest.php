<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/user/dashboard')->assertRedirect('/login');
        $this->get('/resepsionis/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/resepsionis')->assertRedirect('/login');
    }

    public function test_public_registration_creates_user_role_with_hashed_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alvito Mahasiswa',
            'email' => 'Alvito@Vokasi.Unair.ac.id',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/user/dashboard');

        $user = User::query()->where('email', 'alvito@vokasi.unair.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(Role::USER));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_duplicate_email_ignoring_case(): void
    {
        User::factory()->create(['email' => 'mahasiswa@vokasi.unair.ac.id']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Duplikat',
            'email' => 'MAHASISWA@vokasi.unair.ac.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_redirects_each_role_to_its_own_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@vokasi.unair.ac.id',
            'password' => 'password123',
        ]);
        $resepsionis = User::factory()->resepsionis()->create([
            'email' => 'resepsionis@vokasi.unair.ac.id',
            'password' => 'password123',
        ]);
        $user = User::factory()->create([
            'email' => 'user@vokasi.unair.ac.id',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => 'ADMIN@VOKASI.UNAIR.AC.ID',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $resepsionis->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/resepsionis/dashboard');
        $this->assertAuthenticatedAs($resepsionis);

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/user/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_account_cannot_login(): void
    {
        User::factory()->resepsionis()->inactive()->create([
            'email' => 'nonaktif@vokasi.unair.ac.id',
            'password' => 'password123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'nonaktif@vokasi.unair.ac.id',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_middleware_enforces_403_for_unauthorized_roles(): void
    {
        $user = User::factory()->create();
        $resepsionis = User::factory()->resepsionis()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user);
        $this->get('/user/dashboard')->assertOk();
        $this->get('/resepsionis/dashboard')->assertForbidden();
        $this->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($resepsionis);
        $this->get('/resepsionis/dashboard')->assertOk();
        $this->get('/user/dashboard')->assertForbidden();
        $this->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($admin);
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/user/dashboard')->assertForbidden();
        $this->get('/resepsionis/dashboard')->assertForbidden();
    }

    public function test_database_seeder_is_idempotent_and_creates_demo_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseHas('users', ['email' => 'admin@vokasi.unair.ac.id']);
        $this->assertDatabaseHas('users', ['email' => 'resepsionis.a@vokasi.unair.ac.id']);
        $this->assertDatabaseHas('users', ['email' => 'resepsionis.b@vokasi.unair.ac.id']);
        $this->assertDatabaseHas('users', ['email' => 'resepsionis.c@vokasi.unair.ac.id']);
        $this->assertDatabaseHas('users', ['email' => 'user1@vokasi.unair.ac.id']);
    }
}
