<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Kategori extends Model
{
    protected $table = 'kategoris';

    /**
     * Kolom master kategori barang yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_kategori',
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

    // Scope untuk mengambil hanya kategori barang yang aktif dipakai di form.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Hubungkan kategori ke banyak detail barang pada laporan kehilangan.
    public function detailLaporanKehilangans(): HasMany
    {
        return $this->hasMany(DetailLaporanKehilangan::class, 'kategori_id');
    }

    // Hubungkan kategori ke banyak laporan penemuan barang (T2).
    public function laporanPenemuans(): HasMany
    {
        return $this->hasMany(LaporanPenemuan::class, 'kategori_id');
    }

    // Cek apakah kategori sudah dirujuk pada transaksi laporan sebelum dihapus.
    public function isUsedInTransactions(): bool
    {
        if ($this->detailLaporanKehilangans()->exists()) {
            return true;
        }

        if (Schema::hasTable('laporan_penemuans') && DB::table('laporan_penemuans')->where('kategori_id', $this->id)->exists()) {
            return true;
        }

        return false;
    }
}
