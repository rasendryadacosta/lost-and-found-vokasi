<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    // Siapkan akun demo Admin, Resepsionis Gedung A/B/C, dan User untuk pengujian lokal.
    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'name');

        $accounts = [
            [
                'role' => Role::ADMIN,
                'name' => 'Admin Vokasi UNAIR',
                'email' => 'admin@vokasi.unair.ac.id',
                'phone' => '081200000001',
                'password' => 'password123',
            ],
            [
                'role' => Role::RESEPSIONIS,
                'name' => 'Resepsionis Gedung A',
                'email' => 'resepsionis.a@vokasi.unair.ac.id',
                'phone' => '081200000011',
                'password' => 'password123',
            ],
            [
                'role' => Role::RESEPSIONIS,
                'name' => 'Resepsionis Gedung B',
                'email' => 'resepsionis.b@vokasi.unair.ac.id',
                'phone' => '081200000012',
                'password' => 'password123',
            ],
            [
                'role' => Role::RESEPSIONIS,
                'name' => 'Resepsionis Gedung C',
                'email' => 'resepsionis.c@vokasi.unair.ac.id',
                'phone' => '081200000013',
                'password' => 'password123',
            ],
            [
                'role' => Role::USER,
                'name' => 'Mahasiswa Demo 1',
                'email' => 'user1@vokasi.unair.ac.id',
                'phone' => '081200000021',
                'password' => 'password123',
            ],
            [
                'role' => Role::USER,
                'name' => 'Mahasiswa Demo 2',
                'email' => 'user2@vokasi.unair.ac.id',
                'phone' => '081200000022',
                'password' => 'password123',
            ],
        ];

        foreach ($accounts as $data) {
            $roleId = $roles[$data['role']] ?? Role::query()->where('name', $data['role'])->value('id');

            $user = User::query()->firstOrNew(['email' => $data['email']]);
            $user->fill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'is_active' => true,
            ]);
            $user->role()->associate($roleId);
            $user->save();
        }
    }
}
