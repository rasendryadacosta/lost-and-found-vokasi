<?php

namespace App\Http\Controllers;

use App\Models\DetailLaporanKehilangan;
use App\Models\Klaim;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\SerahTerima;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SerahTerimaController extends Controller
{
    // Tampilkan antrean klaim disetujui yang siap diserahkan dan riwayat serah terima barang (T5).
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $lokasiId = $request->query('lokasi_id');

        $siapDiserahkans = Klaim::query()
            ->with([
                'laporanPenemuan.kategori',
                'laporanPenemuan.lokasi',
                'laporanPenemuan.penerimaanTitipan.lokasi',
                'laporanPenemuan.penerimaanTitipan.tempatPenyimpanan',
                'pemeriksa',
            ])
            ->where('status', Klaim::STATUS_DISETUJUI)
            ->doesntHave('serahTerima')
            ->whereHas('laporanPenemuan', fn ($query) => $query->where('status', LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL))
            ->when($lokasiId !== null && $lokasiId !== '', function ($query) use ($lokasiId): void {
                $query->whereHas('laporanPenemuan.penerimaanTitipan', fn ($titipanQuery) => $titipanQuery->where('lokasi_id', (int) $lokasiId));
            })
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(nama_pengklaim) LIKE ?', [$pattern])
                        ->orWhereHas('laporanPenemuan', fn ($temuanQuery) => $temuanQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern]));
                });
            })
            ->orderByDesc('waktu_verifikasi')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'siap_page')
            ->withQueryString();

        $riwayatSerahTerimas = SerahTerima::query()
            ->with([
                'klaim',
                'laporanPenemuan.kategori',
                'laporanPenemuan.penerimaanTitipan.lokasi',
                'laporanPenemuan.penerimaanTitipan.tempatPenyimpanan',
                'penyerah',
            ])
            ->when($lokasiId !== null && $lokasiId !== '', function ($query) use ($lokasiId): void {
                $query->whereHas('laporanPenemuan.penerimaanTitipan', fn ($titipanQuery) => $titipanQuery->where('lokasi_id', (int) $lokasiId));
            })
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(nama_penerima) LIKE ?', [$pattern])
                        ->orWhereHas('laporanPenemuan', fn ($temuanQuery) => $temuanQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern]));
                });
            })
            ->orderByDesc('waktu_serah_terima')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        return view('serah-terima.index', [
            'siapDiserahkans' => $siapDiserahkans,
            'riwayatSerahTerimas' => $riwayatSerahTerimas,
            'lokasis' => Lokasi::query()->orderBy('nama_gedung')->get(),
            'search' => $search,
            'selectedLokasiId' => $lokasiId,
        ]);
    }

    // Tampilkan form T5 pencatatan serah terima untuk klaim yang berstatus disetujui.
    public function create(Klaim $klaim): View|RedirectResponse
    {
        $klaim->load([
            'laporanPenemuan.kategori',
            'laporanPenemuan.lokasi',
            'laporanPenemuan.penerimaanTitipan.lokasi',
            'laporanPenemuan.penerimaanTitipan.tempatPenyimpanan',
            'detailKehilangan.kategori',
            'pemeriksa',
        ]);

        if (
            $klaim->status !== Klaim::STATUS_DISETUJUI
            || $klaim->serahTerima()->exists()
            || $klaim->laporanPenemuan?->status !== LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL
        ) {
            return redirect()
                ->route('resepsionis.serah-terima.index')
                ->with('error', 'Hanya klaim yang disetujui dan belum diserahkan yang dapat diproses pada serah terima.');
        }

        return view('serah-terima.create', [
            'klaim' => $klaim,
        ]);
    }

    // Simpan T5 serah terima secara atomik, ubah status barang menjadi diserahkan, dan tutup status klaim/T1 terkait.
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'klaim_id' => ['required', 'integer', 'exists:klaims,id'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'kontak_penerima' => ['nullable', 'string', 'max:30'],
            'waktu_serah_terima' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'klaim_id.required' => 'Klaim kepemilikan wajib dipilih.',
            'klaim_id.exists' => 'Data klaim tidak ditemukan.',
            'nama_penerima.required' => 'Nama penerima barang wajib diisi.',
            'nama_penerima.max' => 'Nama penerima maksimal 255 karakter.',
            'kontak_penerima.max' => 'Kontak penerima maksimal 30 karakter.',
            'waktu_serah_terima.required' => 'Waktu serah terima wajib diisi.',
            'waktu_serah_terima.date' => 'Format waktu serah terima tidak valid.',
            'catatan.max' => 'Catatan serah terima maksimal 1000 karakter.',
        ]);

        try {
            $serahTerima = DB::transaction(function () use ($data, $request): SerahTerima {
                // Kunci baris klaim dan barang temuan agar serah terima tidak tercatat ganda.
                $klaim = Klaim::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['klaim_id']);

                $laporan = LaporanPenemuan::query()
                    ->lockForUpdate()
                    ->findOrFail($klaim->laporan_penemuan_id);

                if (
                    $klaim->status !== Klaim::STATUS_DISETUJUI
                    || $laporan->status !== LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL
                    || SerahTerima::query()->where('klaim_id', $klaim->id)->exists()
                    || SerahTerima::query()->where('laporan_penemuan_id', $laporan->id)->exists()
                ) {
                    throw ValidationException::withMessages([
                        'klaim_id' => 'Hanya klaim berstatus disetujui yang belum diserahkan yang dapat diproses.',
                    ]);
                }

                $serahTerima = SerahTerima::query()->create([
                    'klaim_id' => $klaim->id,
                    'laporan_penemuan_id' => $laporan->id,
                    'handed_over_by' => $request->user()->id,
                    'nama_penerima' => trim($data['nama_penerima']),
                    'kontak_penerima' => isset($data['kontak_penerima']) && trim($data['kontak_penerima']) !== ''
                        ? trim($data['kontak_penerima'])
                        : null,
                    'waktu_serah_terima' => $data['waktu_serah_terima'],
                    'catatan' => isset($data['catatan']) && trim($data['catatan']) !== ''
                        ? trim($data['catatan'])
                        : null,
                ]);

                $laporan->update([
                    'status' => LaporanPenemuan::STATUS_DISERAHKAN,
                ]);

                $klaim->update([
                    'status' => Klaim::STATUS_SELESAI,
                ]);

                // Tutup detail laporan kehilangan T1 yang ditautkan dan header-nya bila semua detail selesai.
                if ($klaim->detail_laporan_kehilangan_id !== null) {
                    $detail = DetailLaporanKehilangan::query()
                        ->lockForUpdate()
                        ->find($klaim->detail_laporan_kehilangan_id);

                    if ($detail && $detail->status !== DetailLaporanKehilangan::STATUS_SELESAI) {
                        $detail->update([
                            'status' => DetailLaporanKehilangan::STATUS_SELESAI,
                        ]);

                        $masihTerbuka = DetailLaporanKehilangan::query()
                            ->where('laporan_kehilangan_id', $detail->laporan_kehilangan_id)
                            ->where('status', '!=', DetailLaporanKehilangan::STATUS_SELESAI)
                            ->exists();

                        if (! $masihTerbuka) {
                            LaporanKehilangan::query()
                                ->where('id', $detail->laporan_kehilangan_id)
                                ->update(['status' => LaporanKehilangan::STATUS_SELESAI]);
                        }
                    }
                }

                return $serahTerima;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'klaim_id' => 'Klaim atau barang temuan ini sudah pernah diserahkan.',
            ]);
        }

        return redirect()
            ->route('resepsionis.serah-terima.show', $serahTerima)
            ->with('success', 'Serah terima barang berhasil dicatat. Status barang kini Diserahkan.');
    }

    // Tampilkan rincian serah terima barang beserta informasi klaim, barang temuan, dan penyerah.
    public function show(SerahTerima $serahTerima): View
    {
        $serahTerima->load([
            'klaim.pemeriksa',
            'klaim.detailKehilangan.kategori',
            'laporanPenemuan.kategori',
            'laporanPenemuan.lokasi',
            'laporanPenemuan.penerimaanTitipan.lokasi',
            'laporanPenemuan.penerimaanTitipan.tempatPenyimpanan',
            'penyerah',
        ]);

        return view('serah-terima.show', [
            'serahTerima' => $serahTerima,
        ]);
    }
}
