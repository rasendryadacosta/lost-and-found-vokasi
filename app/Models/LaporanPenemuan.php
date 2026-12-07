<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPenemuan extends Model
{
    public const STATUS_MENUNGGU_DITITIPKAN = 'menunggu_dititipkan';
    public const STATUS_TERSEDIA_DIKLAIM = 'tersedia_diklaim';
    public const STATUS_MENUNGGU_DIAMBIL = 'menunggu_diambil';
    public const STATUS_DISERAHKAN = 'diserahkan';

    protected $table = 'laporan_penemuans';

    /**
     * Kolom transaksi laporan penemuan yang boleh diisi massal.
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
     * Konversi atribut waktu ditemukan menjadi objek tanggal.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_ditemukan' => 'datetime',
        ];
    }

    // Pemilik akun yang menemukan barang (null jika melapor langsung tanpa akun via resepsionis).
    public function penemu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Akun pencatat laporan (User sendiri atau Resepsionis).
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Gedung tempat barang ditemukan dari master M1.
    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    // Kategori barang temuan dari master M2.
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    // Cek apakah laporan penemuan ini dimiliki oleh akun User tertentu.
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id !== null && (int) $this->user_id === (int) $user->id;
    }
}
