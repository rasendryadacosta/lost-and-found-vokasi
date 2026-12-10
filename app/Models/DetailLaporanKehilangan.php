<?php

namespace App\Models;

use App\Models\Concerns\HasFotoUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailLaporanKehilangan extends Model
{
    use HasFotoUrl;

    public const STATUS_TERBUKA = 'terbuka';
    public const STATUS_SELESAI = 'selesai';

    protected $table = 'detail_laporan_kehilangan';

    /**
     * Kolom detail barang hilang yang boleh diisi massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'laporan_kehilangan_id',
        'kategori_id',
        'nama_barang',
        'ciri_barang',
        'foto_path',
        'status',
    ];

    // Header laporan kehilangan induk dari detail barang ini.
    public function laporanKehilangan(): BelongsTo
    {
        return $this->belongsTo(LaporanKehilangan::class, 'laporan_kehilangan_id');
    }

    // Kategori barang dari master M2.
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }
}
