<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Tampilkan dashboard User berisi riwayat laporan kehilangan, penemuan, dan klaim miliknya sendiri.
    public function user(Request $request): View
    {
        $user = $request->user();

        $myLostReports = Schema::hasTable('laporan_kehilangan')
            ? LaporanKehilangan::query()
                ->with(['lokasi', 'details'])
                ->where('user_id', $user->id)
                ->orderByDesc('waktu_kejadian')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        $myFoundReports = Schema::hasTable('laporan_penemuan')
            ? LaporanPenemuan::query()
                ->with(['lokasi', 'kategori'])
                ->where('user_id', $user->id)
                ->orderByDesc('waktu_ditemukan')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        $myClaims = Schema::hasTable('klaim')
            ? DB::table('klaim')
                ->join('laporan_penemuan', 'laporan_penemuan.id', '=', 'klaim.laporan_penemuan_id')
                ->join('lokasi', 'lokasi.id', '=', 'laporan_penemuan.lokasi_id')
                ->where('klaim.user_id', $user->id)
                ->orderByDesc('klaim.created_at')
                ->limit(8)
                ->get([
                    'klaim.id',
                    'klaim.status',
                    'klaim.created_at',
                    'laporan_penemuan.nama_barang',
                    'lokasi.nama_gedung',
                ])
            : collect();

        return view('dashboard.user', [
            'myLostReports' => $myLostReports,
            'myFoundReports' => $myFoundReports,
            'myClaims' => $myClaims,
        ]);
    }

    // Tampilkan dashboard Resepsionis berisi ringkasan antrean titipan, klaim, serah terima, dan laporan terbaru.
    public function resepsionis(): View
    {
        $pendingTitipanCount = Schema::hasTable('laporan_penemuan')
            ? LaporanPenemuan::query()->where('status', LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN)->count()
            : 0;

        $pendingKlaimCount = Schema::hasTable('klaim')
            ? DB::table('klaim')->where('status', 'diajukan')->count()
            : 0;

        $readyHandoverCount = Schema::hasTable('laporan_penemuan')
            ? LaporanPenemuan::query()->where('status', LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL)->count()
            : 0;

        $pendingFindings = Schema::hasTable('laporan_penemuan')
            ? LaporanPenemuan::query()
                ->with(['lokasi', 'kategori'])
                ->where('status', LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN)
                ->orderByDesc('waktu_ditemukan')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        $openLostReports = Schema::hasTable('laporan_kehilangan')
            ? LaporanKehilangan::query()
                ->with(['lokasi', 'details'])
                ->where('status', LaporanKehilangan::STATUS_TERBUKA)
                ->orderByDesc('waktu_kejadian')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
            : collect();

        return view('dashboard.resepsionis', [
            'pendingTitipanCount' => $pendingTitipanCount,
            'pendingKlaimCount' => $pendingKlaimCount,
            'readyHandoverCount' => $readyHandoverCount,
            'pendingFindings' => $pendingFindings,
            'openLostReports' => $openLostReports,
        ]);
    }

    // Tampilkan dashboard Admin berisi ringkasan data master, akun resepsionis, dan akses rekap.
    public function admin(): View
    {
        $lokasiCount = Schema::hasTable('lokasi') ? Lokasi::query()->count() : 0;
        $kategoriCount = Schema::hasTable('kategori') ? Kategori::query()->count() : 0;
        $tempatCount = Schema::hasTable('tempat_penyimpanan') ? DB::table('tempat_penyimpanan')->count() : 0;
        $resepsionisCount = Schema::hasTable('users') && Schema::hasTable('roles')
            ? User::query()->whereHas('role', fn ($q) => $q->where('name', Role::RESEPSIONIS))->count()
            : 0;
        $totalLostCount = Schema::hasTable('laporan_kehilangan') ? LaporanKehilangan::query()->count() : 0;
        $totalFoundCount = Schema::hasTable('laporan_penemuan') ? LaporanPenemuan::query()->count() : 0;

        return view('dashboard.admin', [
            'lokasiCount' => $lokasiCount,
            'kategoriCount' => $kategoriCount,
            'tempatCount' => $tempatCount,
            'resepsionisCount' => $resepsionisCount,
            'totalLostCount' => $totalLostCount,
            'totalFoundCount' => $totalFoundCount,
        ]);
    }
}
