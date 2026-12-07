<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Kata sandi bawaan untuk factory saat pengujian.
     */
    protected static ?string $password;

    /**
     * Nilai bawaan akun pengujian (default ber-role user dan aktif).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn () => $this->resolveRoleId(Role::USER),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    // State akun pengujian dengan email belum terverifikasi.
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    // State akun pengujian dengan role resepsionis.
    public function resepsionis(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => $this->resolveRoleId(Role::RESEPSIONIS),
        ]);
    }

    // State akun pengujian dengan role admin.
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => $this->resolveRoleId(Role::ADMIN),
        ]);
    }

    // State akun nonaktif untuk menguji penolakan akses.
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    // Ambil atau buat role agar factory tetap berjalan di pengujian terisolasi.
    private function resolveRoleId(string $roleName): int
    {
        return Role::query()->firstOrCreate(
            ['name' => $roleName],
            ['description' => ucfirst($roleName)]
        )->id;
    }
}
