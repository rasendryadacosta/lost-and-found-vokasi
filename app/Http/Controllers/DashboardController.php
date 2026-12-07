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

        $myLostReports = Schema::hasTable('laporan_kehilangans')
            ? LaporanKehilangan::query()
                ->with(['lokasi', 'details'])
                ->where('user_id', $user->id)
                ->orderByDesc('waktu_kejadian')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        $myFoundReports = Schema::hasTable('laporan_penemuans')
            ? LaporanPenemuan::query()
                ->with(['lokasi', 'kategori'])
                ->where('user_id', $user->id)
                ->orderByDesc('waktu_ditemukan')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        $myClaims = Schema::hasTable('klaims')
            ? DB::table('klaims')
                ->join('laporan_penemuans', 'laporan_penemuans.id', '=', 'klaims.laporan_penemuan_id')
                ->join('lokasis', 'lokasis.id', '=', 'laporan_penemuans.lokasi_id')
                ->where('klaims.user_id', $user->id)
                ->orderByDesc('klaims.created_at')
                ->limit(8)
                ->get([
                    'klaims.id',
                    'klaims.status',
                    'klaims.created_at',
                    'laporan_penemuans.nama_barang',
                    'lokasis.nama_gedung',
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
        $pendingTitipanCount = Schema::hasTable('laporan_penemuans')
            ? LaporanPenemuan::query()->where('status', LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN)->count()
            : 0;

        $pendingKlaimCount = Schema::hasTable('klaims')
            ? DB::table('klaims')->where('status', 'diajukan')->count()
            : 0;

        $readyHandoverCount = Schema::hasTable('laporan_penemuans')
            ? LaporanPenemuan::query()->where('status', LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL)->count()
            : 0;

        $pendingFindings = Schema::hasTable('laporan_penemuans')
            ? LaporanPenemuan::query()
                ->with(['lokasi', 'kategori'])
                ->where('status', LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN)
                ->orderByDesc('waktu_ditemukan')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
            : collect();

        $openLostReports = Schema::hasTable('laporan_kehilangans')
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
        $lokasiCount = Schema::hasTable('lokasis') ? Lokasi::query()->count() : 0;
        $kategoriCount = Schema::hasTable('kategoris') ? Kategori::query()->count() : 0;
        $tempatCount = Schema::hasTable('tempat_penyimpanans') ? DB::table('tempat_penyimpanans')->count() : 0;
        $resepsionisCount = Schema::hasTable('users') && Schema::hasTable('roles')
            ? User::query()->whereHas('role', fn ($q) => $q->where('name', Role::RESEPSIONIS))->count()
            : 0;
        $totalLostCount = Schema::hasTable('laporan_kehilangans') ? LaporanKehilangan::query()->count() : 0;
        $totalFoundCount = Schema::hasTable('laporan_penemuans') ? LaporanPenemuan::query()->count() : 0;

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
