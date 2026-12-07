<?php

namespace App\Http\Controllers;

use App\Models\Klaim;
use App\Models\Lokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    // Tampilkan rekapitulasi klaim dan barang temuan berbasis Query Builder (join, groupBy, count) untuk Admin.
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi_id' => ['nullable', 'integer', 'exists:lokasi,id'],
        ], [
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'lokasi_id.integer' => 'Pilihan gedung tidak valid.',
            'lokasi_id.exists' => 'Gedung yang dipilih tidak ditemukan.',
        ]);

        $tanggalMulai = $filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filters['tanggal_selesai'] ?? null;
        $lokasiId = isset($filters['lokasi_id']) && $filters['lokasi_id'] !== '' ? (int) $filters['lokasi_id'] : null;

        // Rekap jumlah klaim per status menggunakan Query Builder (join, groupBy, count).
        $klaimPerStatusRaw = DB::table('klaim')
            ->join('laporan_penemuan', 'laporan_penemuan.id', '=', 'klaim.laporan_penemuan_id')
            ->when($tanggalMulai, fn ($query) => $query->whereDate('klaim.created_at', '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn ($query) => $query->whereDate('klaim.created_at', '<=', $tanggalSelesai))
            ->when($lokasiId !== null, fn ($query) => $query->where('laporan_penemuan.lokasi_id', $lokasiId))
            ->select('klaim.status')
            ->selectRaw('COUNT(klaim.id) as total_klaim')
            ->groupBy('klaim.status')
            ->get()
            ->keyBy('status');

        $urutanStatusKlaim = [
            Klaim::STATUS_DIAJUKAN,
            Klaim::STATUS_DISETUJUI,
            Klaim::STATUS_DITOLAK,
            Klaim::STATUS_SELESAI,
        ];

        $klaimPerStatus = collect($urutanStatusKlaim)->map(function (string $status) use ($klaimPerStatusRaw): object {
            return (object) [
                'status' => $status,
                'total_klaim' => (int) ($klaimPerStatusRaw[$status]->total_klaim ?? 0),
            ];
        });

        // Rekap jumlah klaim per kategori barang menggunakan Query Builder (join, groupBy, count).
        $klaimPerKategori = DB::table('klaim')
            ->join('laporan_penemuan', 'laporan_penemuan.id', '=', 'klaim.laporan_penemuan_id')
            ->join('kategori', 'kategori.id', '=', 'laporan_penemuan.kategori_id')
            ->when($tanggalMulai, fn ($query) => $query->whereDate('klaim.created_at', '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn ($query) => $query->whereDate('klaim.created_at', '<=', $tanggalSelesai))
            ->when($lokasiId !== null, fn ($query) => $query->where('laporan_penemuan.lokasi_id', $lokasiId))
            ->select('kategori.id', 'kategori.nama_kategori')
            ->selectRaw('COUNT(klaim.id) as total_klaim')
            ->selectRaw('SUM(CASE WHEN klaim.status = ? THEN 1 ELSE 0 END) as diajukan', [Klaim::STATUS_DIAJUKAN])
            ->selectRaw('SUM(CASE WHEN klaim.status = ? THEN 1 ELSE 0 END) as disetujui', [Klaim::STATUS_DISETUJUI])
            ->selectRaw('SUM(CASE WHEN klaim.status = ? THEN 1 ELSE 0 END) as ditolak', [Klaim::STATUS_DITOLAK])
            ->selectRaw('SUM(CASE WHEN klaim.status = ? THEN 1 ELSE 0 END) as selesai', [Klaim::STATUS_SELESAI])
            ->groupBy('kategori.id', 'kategori.nama_kategori')
            ->orderByDesc('total_klaim')
            ->orderBy('kategori.nama_kategori')
            ->get();

        // Rekap barang temuan diterima titipan & diserahkan per kategori barang (join, groupBy, count).
        $temuanPerKategori = DB::table('laporan_penemuan')
            ->join('kategori', 'kategori.id', '=', 'laporan_penemuan.kategori_id')
            ->leftJoin('penerimaan_titipan', 'penerimaan_titipan.laporan_penemuan_id', '=', 'laporan_penemuan.id')
            ->leftJoin('serah_terima', 'serah_terima.laporan_penemuan_id', '=', 'laporan_penemuan.id')
            ->when($tanggalMulai, fn ($query) => $query->whereDate('laporan_penemuan.waktu_ditemukan', '>=', $tanggalMulai))
            ->when($tanggalSelesai, fn ($query) => $query->whereDate('laporan_penemuan.waktu_ditemukan', '<=', $tanggalSelesai))
            ->when($lokasiId !== null, fn ($query) => $query->where('laporan_penemuan.lokasi_id', $lokasiId))
            ->select('kategori.id', 'kategori.nama_kategori')
            ->selectRaw('COUNT(laporan_penemuan.id) as total_temuan')
            ->selectRaw('COUNT(penerimaan_titipan.id) as total_diterima')
            ->selectRaw('COUNT(serah_terima.id) as total_diserahkan')
            ->groupBy('kategori.id', 'kategori.nama_kategori')
            ->orderByDesc('total_temuan')
            ->orderBy('kategori.nama_kategori')
            ->get();

        // Rekap barang temuan dan serah terima per gedung (M1) dengan Query Builder.
        $rekapPerGedung = DB::table('lokasi')
            ->leftJoin('laporan_penemuan', function ($join) use ($tanggalMulai, $tanggalSelesai): void {
                $join->on('laporan_penemuan.lokasi_id', '=', 'lokasi.id');
                if ($tanggalMulai) {
                    $join->whereDate('laporan_penemuan.waktu_ditemukan', '>=', $tanggalMulai);
                }
                if ($tanggalSelesai) {
                    $join->whereDate('laporan_penemuan.waktu_ditemukan', '<=', $tanggalSelesai);
                }
            })
            ->leftJoin('serah_terima', 'serah_terima.laporan_penemuan_id', '=', 'laporan_penemuan.id')
            ->when($lokasiId !== null, fn ($query) => $query->where('lokasi.id', $lokasiId))
            ->select('lokasi.id', 'lokasi.nama_gedung')
            ->selectRaw('COUNT(laporan_penemuan.id) as total_temuan')
            ->selectRaw('COUNT(serah_terima.id) as total_diserahkan')
            ->groupBy('lokasi.id', 'lokasi.nama_gedung')
            ->orderBy('lokasi.nama_gedung')
            ->get();

        $totalKlaim = $klaimPerStatus->sum('total_klaim');
        $totalTemuan = $temuanPerKategori->sum('total_temuan');
        $totalDiterima = $temuanPerKategori->sum('total_diterima');
        $totalDiserahkan = $temuanPerKategori->sum('total_diserahkan');

        return view('admin.rekap.index', [
            'klaimPerStatus' => $klaimPerStatus,
            'klaimPerKategori' => $klaimPerKategori,
            'temuanPerKategori' => $temuanPerKategori,
            'rekapPerGedung' => $rekapPerGedung,
            'lokasis' => Lokasi::query()->orderBy('nama_gedung')->get(),
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'selectedLokasiId' => $lokasiId,
            'ringkasan' => [
                'total_temuan' => $totalTemuan,
                'total_diterima' => $totalDiterima,
                'total_klaim' => $totalKlaim,
                'total_diserahkan' => $totalDiserahkan,
            ],
        ]);
    }
}
