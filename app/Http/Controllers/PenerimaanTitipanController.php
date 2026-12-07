<?php

namespace App\Http\Controllers;

use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\PenerimaanTitipan;
use App\Models\TempatPenyimpanan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenerimaanTitipanController extends Controller
{
    // Tampilkan antrean barang temuan menunggu dititipkan dan riwayat penerimaan titipan (T3).
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $lokasiId = $request->query('lokasi_id');

        $pendingTemuans = LaporanPenemuan::query()
            ->with(['lokasi', 'kategori', 'penemu', 'pencatat'])
            ->where('status', LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN)
            ->doesntHave('penerimaanTitipan')
            ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(detail_lokasi) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(nama_penemu) LIKE ?', [$pattern]);
                });
            })
            ->orderByDesc('waktu_ditemukan')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'pending_page')
            ->withQueryString();

        $riwayatTitipans = PenerimaanTitipan::query()
            ->with(['laporanPenemuan.kategori', 'laporanPenemuan.lokasi', 'tempatPenyimpanan', 'lokasi', 'penerima'])
            ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereHas('laporanPenemuan', function ($temuanQuery) use ($pattern): void {
                        $temuanQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(nama_penemu) LIKE ?', [$pattern]);
                    })->orWhereHas('tempatPenyimpanan', fn ($tempatQuery) => $tempatQuery->whereRaw('LOWER(nama_tempat) LIKE ?', [$pattern]));
                });
            })
            ->orderByDesc('waktu_penerimaan')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        return view('penerimaan_titipan.index', [
            'pendingTemuans' => $pendingTemuans,
            'riwayatTitipans' => $riwayatTitipans,
            'lokasis' => Lokasi::query()->orderBy('nama_gedung')->get(),
            'search' => $search,
            'selectedLokasiId' => $lokasiId,
        ]);
    }

    // Tampilkan form T3 untuk mencocokkan barang temuan fisik dan memilih tempat penyimpanan M3.
    public function create(LaporanPenemuan $laporanPenemuan): View|RedirectResponse
    {
        if (
            $laporanPenemuan->status !== LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN
            || $laporanPenemuan->penerimaanTitipan()->exists()
        ) {
            return redirect()
                ->route('penerimaan-titipan.index')
                ->with('error', 'Barang temuan ini sudah diterima titipannya atau tidak lagi menunggu dititipkan.');
        }

        $laporanPenemuan->load(['lokasi', 'kategori', 'penemu', 'pencatat']);

        $tempatPenyimpanans = TempatPenyimpanan::active()
            ->with('lokasi')
            ->whereHas('lokasi', fn ($query) => $query->where('is_active', true))
            ->orderBy('lokasi_id')
            ->orderBy('nama_tempat')
            ->get();

        return view('penerimaan_titipan.create', [
            'laporanPenemuan' => $laporanPenemuan,
            'tempatPenyimpanans' => $tempatPenyimpanans,
        ]);
    }

    // Simpan T3 penerimaan titipan dan ubah status barang temuan menjadi tersedia_diklaim secara atomik.
    public function store(Request $request): RedirectResponse
    {
        $activeTempatIds = TempatPenyimpanan::active()
            ->whereHas('lokasi', fn ($query) => $query->where('is_active', true))
            ->pluck('id')
            ->all();

        $data = $request->validate([
            'laporan_penemuan_id' => ['required', 'integer', 'exists:laporan_penemuans,id'],
            'tempat_penyimpanan_id' => ['required', 'integer', Rule::in($activeTempatIds)],
            'waktu_penerimaan' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'laporan_penemuan_id.required' => 'Laporan penemuan wajib dipilih.',
            'laporan_penemuan_id.exists' => 'Laporan penemuan tidak ditemukan.',
            'tempat_penyimpanan_id.required' => 'Tempat penyimpanan (M3) wajib dipilih.',
            'tempat_penyimpanan_id.in' => 'Tempat penyimpanan tidak ditemukan atau sedang nonaktif.',
            'waktu_penerimaan.required' => 'Waktu penerimaan titipan wajib diisi.',
            'waktu_penerimaan.date' => 'Format waktu penerimaan tidak valid.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        try {
            $penerimaan = DB::transaction(function () use ($data, $request): PenerimaanTitipan {
                // Kunci baris temuan agar dua resepsionis tidak bisa menerima barang yang sama bersamaan.
                $laporan = LaporanPenemuan::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['laporan_penemuan_id']);

                if (
                    $laporan->status !== LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN
                    || PenerimaanTitipan::query()->where('laporan_penemuan_id', $laporan->id)->exists()
                ) {
                    throw ValidationException::withMessages([
                        'laporan_penemuan_id' => 'Laporan penemuan ini sudah pernah diterima titipannya.',
                    ]);
                }

                $tempat = TempatPenyimpanan::query()->findOrFail((int) $data['tempat_penyimpanan_id']);

                $titipan = PenerimaanTitipan::query()->create([
                    'laporan_penemuan_id' => $laporan->id,
                    'tempat_penyimpanan_id' => $tempat->id,
                    'lokasi_id' => $tempat->lokasi_id,
                    'received_by' => $request->user()->id,
                    'waktu_penerimaan' => $data['waktu_penerimaan'],
                    'catatan' => isset($data['catatan']) && trim($data['catatan']) !== '' ? trim($data['catatan']) : null,
                ]);

                $laporan->status = LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM;
                $laporan->save();

                return $titipan;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'laporan_penemuan_id' => 'Laporan penemuan ini sudah pernah diterima titipannya.',
            ]);
        }

        return redirect()
            ->route('penerimaan-titipan.show', $penerimaan)
            ->with('success', 'Penerimaan titipan berhasil dicatat. Status barang kini Tersedia Diklaim.');
    }

    // Tampilkan rincian penerimaan titipan beserta lokasi penyimpanan dan petugas penerima.
    public function show(PenerimaanTitipan $penerimaanTitipan): View
    {
        $penerimaanTitipan->load([
            'laporanPenemuan.kategori',
            'laporanPenemuan.lokasi',
            'laporanPenemuan.pencatat',
            'tempatPenyimpanan.lokasi',
            'lokasi',
            'penerima',
        ]);

        return view('penerimaan_titipan.show', [
            'titipan' => $penerimaanTitipan,
        ]);
    }
}
