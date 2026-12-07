<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerahTerima extends Model
{
    protected $table = 'serah_terimas';

    /**
     * Kolom serah terima barang yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'klaim_id',
        'laporan_penemuan_id',
        'handed_over_by',
        'nama_penerima',
        'kontak_penerima',
        'waktu_serah_terima',
        'catatan',
    ];

    /**
     * Konversi tipe atribut waktu serah terima menjadi objek tanggal.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_serah_terima' => 'datetime',
        ];
    }

    // Klaim yang disetujui dan diselesaikan lewat serah terima ini.
    public function klaim(): BelongsTo
    {
        return $this->belongsTo(Klaim::class, 'klaim_id');
    }

    // Barang temuan yang diserahkan dari transaksi T2.
    public function laporanPenemuan(): BelongsTo
    {
        return $this->belongsTo(LaporanPenemuan::class, 'laporan_penemuan_id');
    }

    // Akun Resepsionis yang menyerahkan barang.
    public function penyerah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }
}
