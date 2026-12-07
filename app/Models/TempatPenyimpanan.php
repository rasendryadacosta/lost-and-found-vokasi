<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TempatPenyimpanan extends Model
{
    protected $table = 'tempat_penyimpanans';

    /**
     * Kolom master M3 tempat penyimpanan yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lokasi_id',
        'nama_tempat',
        'keterangan',
        'is_active',
    ];

    /**
     * Konversi tipe atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Scope untuk mengambil tempat penyimpanan yang sedang aktif digunakan resepsionis.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Relasi Eloquent M3 ke M1: setiap tempat penyimpanan berada pada satu gedung lokasi.
    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    // Relasi ke transaksi T3 penerimaan titipan yang memakai tempat penyimpanan ini.
    public function penerimaanTitipans(): HasMany
    {
        return $this->hasMany(PenerimaanTitipan::class, 'tempat_penyimpanan_id');
    }

    // Cek apakah tempat penyimpanan sudah dipakai di transaksi penerimaan titipan.
    public function isUsedInTransactions(): bool
    {
        return $this->penerimaanTitipans()->exists();
    }
}
