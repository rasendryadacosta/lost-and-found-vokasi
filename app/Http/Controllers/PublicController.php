<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicController extends Controller
{
    // Tampilkan halaman beranda publik dengan ringkasan barang temuan siap diklaim dan kehilangan terbuka.
    public function home(): View
    {
        $recentFoundItems = Schema::hasTable('laporan_penemuans')
            ? LaporanPenemuan::query()
                ->with(['lokasi', 'kategori'])
                ->where('status', LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM)
                ->orderByDesc('waktu_ditemukan')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $openLostReports = Schema::hasTable('laporan_kehilangans')
            ? LaporanKehilangan::query()
                ->with(['lokasi', 'details.kategori'])
                ->where('status', LaporanKehilangan::STATUS_TERBUKA)
                ->orderByDesc('waktu_kejadian')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
            : collect();

        return view('welcome', [
            'recentFoundItems' => $recentFoundItems,
            'openLostReports' => $openLostReports,
        ]);
    }

    // Tampilkan katalog publik barang temuan (tersedia_diklaim) dan laporan kehilangan (terbuka) tanpa data kontak privat.
    public function daftarBarang(Request $request): View
    {
        $tab = $request->query('tab') === 'kehilangan' ? 'kehilangan' : 'temuan';
        $search = trim((string) $request->query('q', ''));
        $lokasiId = $request->query('lokasi_id');
        $kategoriId = $request->query('kategori_id');

        $foundItems = null;
        $lostReports = null;

        if ($tab === 'temuan') {
            $foundItems = LaporanPenemuan::query()
                ->with(['lokasi', 'kategori'])
                ->where('status', LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM)
                ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
                ->when($kategoriId !== null && $kategoriId !== '', fn ($query) => $query->where('kategori_id', (int) $kategoriId))
                ->when($search !== '', function ($query) use ($search): void {
                    $pattern = '%'.Str::lower($search).'%';
                    $query->where(function ($subQuery) use ($pattern): void {
                        $subQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(detail_lokasi) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(deskripsi) LIKE ?', [$pattern]);
                    });
                })
                ->orderByDesc('waktu_ditemukan')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        } else {
            $lostReports = LaporanKehilangan::query()
                ->with(['lokasi', 'details.kategori'])
                ->where('status', LaporanKehilangan::STATUS_TERBUKA)
                ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
                ->when($kategoriId !== null && $kategoriId !== '', function ($query) use ($kategoriId): void {
                    $query->whereHas('details', fn ($detailQuery) => $detailQuery->where('kategori_id', (int) $kategoriId));
                })
                ->when($search !== '', function ($query) use ($search): void {
                    $pattern = '%'.Str::lower($search).'%';
                    $query->where(function ($subQuery) use ($pattern): void {
                        $subQuery->whereRaw('LOWER(detail_lokasi) LIKE ?', [$pattern])
                            ->orWhereHas('details', fn ($detailQuery) => $detailQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern]));
                    });
                })
                ->orderByDesc('waktu_kejadian')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();
        }

        return view('public.daftar-barang', [
            'tab' => $tab,
            'foundItems' => $foundItems,
            'lostReports' => $lostReports,
            'lokasis' => Lokasi::active()->orderBy('nama_gedung')->get(),
            'kategoris' => Kategori::active()->orderBy('nama_kategori')->get(),
            'search' => $search,
            'selectedLokasiId' => $lokasiId,
            'selectedKategoriId' => $kategoriId,
        ]);
    }

    // Tampilkan detail publik barang temuan yang sudah siap diklaim tanpa mengekspos kontak penemu atau bukti klaim.
    public function detailBarang(LaporanPenemuan $laporanPenemuan): View
    {
        if ($laporanPenemuan->status !== LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM) {
            abort(404);
        }

        $laporanPenemuan->load(['lokasi', 'kategori']);

        // Ambil gedung penitipan dari T3 jika tabel penerimaan_titipans sudah tersedia.
        $gedungPengambilan = $laporanPenemuan->lokasi?->nama_gedung;
        if (Schema::hasTable('penerimaan_titipans')) {
            $titipanLokasi = DB::table('penerimaan_titipans')
                ->join('lokasis', 'lokasis.id', '=', 'penerimaan_titipans.lokasi_id')
                ->where('penerimaan_titipans.laporan_penemuan_id', $laporanPenemuan->id)
                ->value('lokasis.nama_gedung');

            if ($titipanLokasi) {
                $gedungPengambilan = $titipanLokasi;
            }
        }

        return view('public.detail-barang', [
            'item' => $laporanPenemuan,
            'gedungPengambilan' => $gedungPengambilan,
        ]);
    }

    // Tampilkan halaman panduan pelaporan, penitipan, dan klaim untuk Guest maupun pengguna.
    public function panduan(): View
    {
        return view('public.panduan', [
            'lokasis' => Lokasi::active()->orderBy('nama_gedung')->get(),
        ]);
    }
}
