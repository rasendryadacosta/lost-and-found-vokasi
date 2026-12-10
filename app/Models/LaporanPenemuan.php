<?php

namespace App\Models;

use App\Models\Concerns\HasFotoUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LaporanPenemuan extends Model
{
    use HasFotoUrl;

    public const STATUS_MENUNGGU_DITITIPKAN = 'menunggu_dititipkan';
    public const STATUS_TERSEDIA_DIKLAIM = 'tersedia_diklaim';
    public const STATUS_MENUNGGU_DIAMBIL = 'menunggu_diambil';
    public const STATUS_DISERAHKAN = 'diserahkan';

    protected $table = 'laporan_penemuan';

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

    // Satu laporan penemuan hanya memiliki satu catatan penerimaan titipan (T3).
    public function penerimaanTitipan(): HasOne
    {
        return $this->hasOne(PenerimaanTitipan::class, 'laporan_penemuan_id');
    }

    // Cek apakah laporan penemuan ini dimiliki oleh akun User tertentu.
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id !== null && (int) $this->user_id === (int) $user->id;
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
