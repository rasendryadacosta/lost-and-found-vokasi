<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKehilangan extends Model
{
    public const STATUS_TERBUKA = 'terbuka';
    public const STATUS_SELESAI = 'selesai';

    protected $table = 'laporan_kehilangans';

    /**
     * Kolom header laporan kehilangan yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'recorded_by',
        'lokasi_id',
        'detail_lokasi',
        'waktu_kejadian',
        'nama_pelapor',
        'kontak_pelapor',
        'catatan',
        'status',
    ];

    /**
     * Konversi tipe atribut waktu kejadian menjadi objek tanggal.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_kejadian' => 'datetime',
        ];
    }

    // Pemilik akun yang kehilangan barang (boleh null jika lapor langsung via resepsionis).
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Akun pencatat laporan (User sendiri atau Resepsionis).
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Gedung tempat kejadian kehilangan dari master M1.
    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    // Daftar barang yang dilaporkan hilang pada satu kejadian.
    public function details(): HasMany
    {
        return $this->hasMany(DetailLaporanKehilangan::class, 'laporan_kehilangan_id');
    }

    // Cek apakah laporan kehilangan ini dimiliki oleh akun User tertentu.
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id !== null && (int) $this->user_id === (int) $user->id;
    }
}
