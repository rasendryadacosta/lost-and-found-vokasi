<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Klaim extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_SELESAI = 'selesai';

    protected $table = 'klaims';

    /**
     * Kolom klaim kepemilikan yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'laporan_penemuan_id',
        'detail_laporan_kehilangan_id',
        'user_id',
        'recorded_by',
        'nama_pengklaim',
        'kontak_pengklaim',
        'ciri_khusus_bukti',
        'foto_bukti_path',
        'status',
        'verified_by',
        'waktu_verifikasi',
        'catatan_pemeriksaan',
    ];

    /**
     * Konversi tipe atribut waktu verifikasi menjadi objek tanggal.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_verifikasi' => 'datetime',
        ];
    }

    // Barang temuan yang diklaim dari transaksi T2.
    public function laporanPenemuan(): BelongsTo
    {
        return $this->belongsTo(LaporanPenemuan::class, 'laporan_penemuan_id');
    }

    // Detail laporan kehilangan T1 yang ditautkan (boleh null).
    public function detailKehilangan(): BelongsTo
    {
        return $this->belongsTo(DetailLaporanKehilangan::class, 'detail_laporan_kehilangan_id');
    }

    // Pemilik akun yang mengajukan klaim (boleh null jika klaim dicatat langsung oleh resepsionis).
    public function pengklaim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Akun pencatat klaim (User sendiri atau Resepsionis).
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Resepsionis yang memeriksa dan memutuskan klaim (null selama belum diperiksa).
    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Serah terima T5 yang menyelesaikan klaim ini (null selama belum diserahkan).
    public function serahTerima(): HasOne
    {
        return $this->hasOne(SerahTerima::class, 'klaim_id');
    }

    // Cek apakah klaim ini diajukan oleh akun User tertentu.
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id !== null && (int) $this->user_id === (int) $user->id;
    }

    // Cek apakah klaim masih menunggu pemeriksaan resepsionis.
    public function isDiajukan(): bool
    {
        return $this->status === self::STATUS_DIAJUKAN;
    }
}
