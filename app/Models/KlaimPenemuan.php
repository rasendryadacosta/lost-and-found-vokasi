<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlaimPenemuan extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'klaim_penemuan';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'detail_laporan_kehilangan_id',
        'user_id',
        'nama_penemu',
        'kontak_penemu',
        'lokasi_ditemukan',
        'keterangan',
        'status',
        'decided_by',
        'waktu_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_keputusan' => 'datetime',
        ];
    }

    // Barang hilang yang diaku telah ditemukan.
    public function detail(): BelongsTo
    {
        return $this->belongsTo(DetailLaporanKehilangan::class, 'detail_laporan_kehilangan_id');
    }

    // Akun User yang mengaku menemukan barang.
    public function penemu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isDiajukan(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }
}
