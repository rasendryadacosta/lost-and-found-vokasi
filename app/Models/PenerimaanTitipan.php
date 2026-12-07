<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenerimaanTitipan extends Model
{
    protected $table = 'penerimaan_titipans';

    /**
     * Kolom transaksi T3 penerimaan titipan yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'laporan_penemuan_id',
        'tempat_penyimpanan_id',
        'lokasi_id',
        'received_by',
        'waktu_penerimaan',
        'catatan',
    ];

    /**
     * Konversi tipe atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_penerimaan' => 'datetime',
        ];
    }

    // Relasi ke laporan penemuan T2 yang diterima fisiknya.
    public function laporanPenemuan(): BelongsTo
    {
        return $this->belongsTo(LaporanPenemuan::class, 'laporan_penemuan_id');
    }

    // Relasi ke master M3 tempat penyimpanan tempat barang dititipkan.
    public function tempatPenyimpanan(): BelongsTo
    {
        return $this->belongsTo(TempatPenyimpanan::class, 'tempat_penyimpanan_id');
    }

    // Relasi ke master M1 gedung tempat penitipan barang berada.
    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    // Akun Resepsionis yang menerima fisik barang titipan.
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
