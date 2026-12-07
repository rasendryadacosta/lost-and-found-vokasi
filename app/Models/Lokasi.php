<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Lokasi extends Model
{
    protected $table = 'lokasis';

    /**
     * Kolom master lokasi gedung yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_gedung',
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

    // Scope untuk mengambil hanya gedung yang sedang aktif.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Hubungkan satu lokasi gedung ke banyak laporan kehilangan (T1).
    public function laporanKehilangans(): HasMany
    {
        return $this->hasMany(LaporanKehilangan::class, 'lokasi_id');
    }

    // Hubungkan satu lokasi gedung ke banyak laporan penemuan (T2).
    public function laporanPenemuans(): HasMany
    {
        return $this->hasMany(LaporanPenemuan::class, 'lokasi_id');
    }

    // Hubungkan satu lokasi gedung ke banyak tempat penyimpanan (M3).
    public function tempatPenyimpanans(): HasMany
    {
        return $this->hasMany(TempatPenyimpanan::class, 'lokasi_id');
    }

    // Hubungkan satu lokasi gedung ke banyak penerimaan titipan (T3).
    public function penerimaanTitipans(): HasMany
    {
        return $this->hasMany(PenerimaanTitipan::class, 'lokasi_id');
    }

    // Cek apakah lokasi sudah dirujuk di transaksi atau master lain sebelum dihapus.
    public function isUsedInTransactions(): bool
    {
        if ($this->laporanKehilangans()->exists()) {
            return true;
        }

        // Cek tabel lain secara aman jika migration anggota lain sudah digabungkan.
        foreach (['tempat_penyimpanans', 'laporan_penemuans', 'penerimaan_titipans'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('lokasi_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
