<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const USER = 'user';
    public const RESEPSIONIS = 'resepsionis';
    public const ADMIN = 'admin';

    /**
     * Kolom yang boleh diisi massal pada tabel roles.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    // Hubungkan satu role ke banyak akun pengguna.
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
