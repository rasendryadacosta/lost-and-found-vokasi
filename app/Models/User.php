<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Kolom akun yang boleh diisi massal.
     * role_id tidak dimasukkan agar tidak bisa diubah sembarangan lewat input form.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    /**
     * Kolom sensitif yang disembunyikan saat data model diserialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe atribut otomatis, termasuk hash kata sandi.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Ambil data role yang dimiliki akun ini.
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // Cek apakah akun memiliki salah satu role yang diizinkan.
    public function hasRole(string ...$roles): bool
    {
        $currentRole = $this->role?->name;

        return $currentRole !== null && in_array($currentRole, $roles, true);
    }
}
