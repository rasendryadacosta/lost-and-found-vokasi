<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LaporanPenemuan extends Model
{
    public const STATUS_MENUNGGU_DITITIPKAN = 'menunggu_dititipkan';

    public const STATUS_TERSEDIA_DIKLAIM = 'tersedia_diklaim';

    public const STATUS_MENUNGGU_DIAMBIL = 'menunggu_diambil';

    public const STATUS_DISERAHKAN = 'diserahkan';

    protected $table = 'laporan_penemuans';

    /**
     * Kolom laporan penemuan barang yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'recorded_by',
        'lokasi_id',
        'kategori_id',
        'nama_barang',
        'deskripsi',
        'detail_lokasi',
        'waktu_ditemukan',
        'foto_path',
        'nama_penemu',
        'kontak_penemu',
        'status',
    ];

    /**
     * Konversi tipe atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_ditemukan' => 'datetime',
        ];
    }

    // Penemu barang jika memiliki akun terdaftar (nullable untuk penemu langsung tanpa akun).
    public function penemu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Akun User atau Resepsionis yang mencatat laporan penemuan.
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Gedung lokasi M1 tempat barang ditemukan.
    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    // Kategori barang M2 pada laporan penemuan.
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    // Satu laporan penemuan hanya memiliki satu catatan penerimaan titipan (T3).
    public function penerimaanTitipan(): HasOne
    {
        return $this->hasOne(PenerimaanTitipan::class, 'laporan_penemuan_id');
    }

    // Ubah kode status database menjadi label yang mudah dibaca di tampilan Blade.
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU_DITITIPKAN => 'Menunggu Dititipkan',
            self::STATUS_TERSEDIA_DIKLAIM => 'Tersedia Diklaim',
            self::STATUS_MENUNGGU_DIAMBIL => 'Menunggu Diambil',
            self::STATUS_DISERAHKAN => 'Diserahkan',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }
}
