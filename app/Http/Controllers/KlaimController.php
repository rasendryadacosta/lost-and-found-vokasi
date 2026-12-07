<?php

namespace App\Http\Controllers;

use App\Models\DetailLaporanKehilangan;
use App\Models\Klaim;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KlaimController extends Controller
{
    // Tampilkan barang tersedia untuk diklaim dan riwayat klaim kepemilikan (T4).
    public function index(Request $request): View
    {
        $user = $request->user();
        $isResepsionis = $this->isResepsionis($user);
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $tersedias = LaporanPenemuan::query()
            ->with(['kategori', 'penerimaanTitipan.lokasi'])
            ->where('status', LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM)
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereRaw('LOWER(nama_barang) LIKE ?', ['%'.Str::lower($search).'%']);
            })
            ->orderByDesc('waktu_ditemukan')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'tersedia_page')
            ->withQueryString();

        $riwayatKlaims = Klaim::query()
            ->with([
                'laporanPenemuan.kategori',
                'laporanPenemuan.penerimaanTitipan.lokasi',
                'pemeriksa',
                'serahTerima',
            ])
            // User hanya melihat klaim miliknya, Resepsionis melihat seluruh klaim.
            ->when(! $isResepsionis, fn ($query) => $query->where('user_id', $user->id))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(nama_pengklaim) LIKE ?', [$pattern])
                        ->orWhereHas('laporanPenemuan', function ($temuanQuery) use ($pattern): void {
                            $temuanQuery->whereRaw('LOWER(nama_barang) LIKE ?', [$pattern]);
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = ? THEN 0 ELSE 1 END", [Klaim::STATUS_DIAJUKAN])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        $pendingCount = $isResepsionis
            ? Klaim::query()->where('status', Klaim::STATUS_DIAJUKAN)->count()
            : 0;

        return view('klaim.index', [
            'tersedias' => $tersedias,
            'riwayatKlaims' => $riwayatKlaims,
            'search' => $search,
            'selectedStatus' => $status,
            'isResepsionis' => $isResepsionis,
            'pendingCount' => $pendingCount,
        ]);
    }

    // Tampilkan form T4 untuk mengajukan klaim atas barang temuan yang sudah dititipkan.
    public function create(Request $request, LaporanPenemuan $laporanPenemuan): View|RedirectResponse
    {
        if ($laporanPenemuan->status !== LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM) {
            return redirect()
                ->route('klaim.index')
                ->with('error', 'Barang temuan ini belum dititipkan atau tidak lagi tersedia untuk diklaim.');
        }

        $user = $request->user();

        $laporanPenemuan->load(['kategori', 'penerimaanTitipan.lokasi']);

        return view('klaim.create', [
            'laporanPenemuan' => $laporanPenemuan,
            'detailKehilangans' => $this->detailKehilanganOptions($user),
            'isResepsionis' => $this->isResepsionis($user),
        ]);
    }

    // Simpan T4 pengajuan klaim dengan status diajukan, barang tetap tersedia_diklaim sampai klaim diputuskan.
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isResepsionis = $this->isResepsionis($user);
        $detailIds = $this->detailKehilanganOptions($user)->pluck('id')->all();

        $data = $request->validate([
            'laporan_penemuan_id' => ['required', 'integer', 'exists:laporan_penemuans,id'],
            'detail_laporan_kehilangan_id' => ['nullable', 'integer', Rule::in($detailIds)],
            // Nama dan kontak pengklaim hanya diisi manual oleh Resepsionis untuk pemilik tanpa akun.
            'nama_pengklaim' => [$isResepsionis ? 'required' : 'nullable', 'string', 'max:255'],
            'kontak_pengklaim' => ['nullable', 'string', 'max:30'],
            'ciri_khusus_bukti' => ['required', 'string', 'max:2000'],
        ], [
            'laporan_penemuan_id.required' => 'Barang temuan wajib dipilih.',
            'laporan_penemuan_id.exists' => 'Barang temuan tidak ditemukan.',
            'detail_laporan_kehilangan_id.in' => 'Laporan kehilangan yang ditautkan tidak valid.',
            'nama_pengklaim.required' => 'Nama pengklaim wajib diisi.',
            'nama_pengklaim.max' => 'Nama pengklaim maksimal 255 karakter.',
            'kontak_pengklaim.max' => 'Kontak pengklaim maksimal 30 karakter.',
            'ciri_khusus_bukti.required' => 'Ciri khusus atau bukti kepemilikan wajib diisi.',
            'ciri_khusus_bukti.max' => 'Ciri khusus atau bukti kepemilikan maksimal 2000 karakter.',
        ]);

        $klaim = DB::transaction(function () use ($data, $user, $isResepsionis): Klaim {
            // Kunci baris temuan agar status barang tidak berubah saat klaim sedang disimpan.
            $laporan = LaporanPenemuan::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['laporan_penemuan_id']);

            if ($laporan->status !== LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM) {
                throw ValidationException::withMessages([
                    'laporan_penemuan_id' => 'Barang temuan ini tidak lagi tersedia untuk diklaim.',
                ]);
            }

            // Cegah User mengajukan klaim ganda untuk barang yang sama selama klaim sebelumnya belum diperiksa.
            if (
                ! $isResepsionis
                && Klaim::query()
                    ->where('laporan_penemuan_id', $laporan->id)
                    ->where('user_id', $user->id)
                    ->where('status', Klaim::STATUS_DIAJUKAN)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'laporan_penemuan_id' => 'Anda sudah mengajukan klaim untuk barang ini dan masih menunggu pemeriksaan.',
                ]);
            }

            return Klaim::query()->create([
                'laporan_penemuan_id' => $laporan->id,
                'detail_laporan_kehilangan_id' => isset($data['detail_laporan_kehilangan_id'])
                    ? (int) $data['detail_laporan_kehilangan_id']
                    : null,
                'user_id' => $isResepsionis ? null : $user->id,
                'recorded_by' => $user->id,
                'nama_pengklaim' => $isResepsionis ? trim($data['nama_pengklaim']) : $user->name,
                'kontak_pengklaim' => $isResepsionis
                    ? (isset($data['kontak_pengklaim']) && trim($data['kontak_pengklaim']) !== '' ? trim($data['kontak_pengklaim']) : null)
                    : $user->phone,
                'ciri_khusus_bukti' => trim($data['ciri_khusus_bukti']),
                'status' => Klaim::STATUS_DIAJUKAN,
            ]);
        });

        return redirect()
            ->route('klaim.show', $klaim)
            ->with('success', 'Klaim berhasil diajukan dan menunggu pemeriksaan Resepsionis.');
    }

    // Tampilkan rincian klaim beserta barang, hasil pemeriksaan, dan serah terima bila sudah ada.
    public function show(Request $request, Klaim $klaim): View
    {
        $user = $request->user();
        $isResepsionis = $this->isResepsionis($user);

        // User hanya boleh membuka klaim miliknya, Resepsionis boleh membuka semua klaim.
        if (! $isResepsionis && ! $klaim->isOwnedBy($user)) {
            abort(403);
        }

        $klaim->load([
            'laporanPenemuan.kategori',
            'laporanPenemuan.lokasi',
            'laporanPenemuan.penerimaanTitipan.lokasi',
            'laporanPenemuan.penerimaanTitipan.tempatPenyimpanan',
            'detailKehilangan.kategori',
            'pengklaim',
            'pencatat',
            'pemeriksa',
            'serahTerima.penyerah',
        ]);

        return view('klaim.show', [
            'klaim' => $klaim,
            'isResepsionis' => $isResepsionis,
        ]);
    }

    // Periksa pengajuan klaim oleh Resepsionis (setujui/tolak) dengan catatan pemeriksa dan penguncian transaksi.
    public function verifikasi(Request $request, Klaim $klaim): RedirectResponse
    {
        $user = $request->user();

        if (! $this->isResepsionis($user)) {
            abort(403);
        }

        $data = $request->validate([
            'keputusan' => ['required', Rule::in([Klaim::STATUS_DISETUJUI, Klaim::STATUS_DITOLAK])],
            'catatan_pemeriksaan' => ['required', 'string', 'max:1000'],
        ], [
            'keputusan.required' => 'Keputusan pemeriksaan klaim wajib dipilih.',
            'keputusan.in' => 'Keputusan pemeriksaan hanya boleh Disetujui atau Ditolak.',
            'catatan_pemeriksaan.required' => 'Catatan pemeriksa wajib diisi.',
            'catatan_pemeriksaan.max' => 'Catatan pemeriksa maksimal 1000 karakter.',
        ]);

        $keputusan = $data['keputusan'];
        $catatan = trim($data['catatan_pemeriksaan']);

        try {
            DB::transaction(function () use ($klaim, $user, $keputusan, $catatan): void {
                // Kunci baris klaim dan barang temuan agar tidak terjadi keputusan ganda secara bersamaan.
                $lockedKlaim = Klaim::query()
                    ->lockForUpdate()
                    ->findOrFail($klaim->id);

                if (! $lockedKlaim->isDiajukan()) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Hanya klaim berstatus diajukan yang boleh diperiksa.',
                    ]);
                }

                $laporan = LaporanPenemuan::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedKlaim->laporan_penemuan_id);

                $now = now();

                if ($keputusan === Klaim::STATUS_DISETUJUI) {
                    $sudahAdaDisetujui = Klaim::query()
                        ->where('laporan_penemuan_id', $laporan->id)
                        ->where('id', '!=', $lockedKlaim->id)
                        ->whereIn('status', [Klaim::STATUS_DISETUJUI, Klaim::STATUS_SELESAI])
                        ->exists();

                    if ($laporan->status !== LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM || $sudahAdaDisetujui) {
                        throw ValidationException::withMessages([
                            'keputusan' => 'Barang temuan ini sudah memiliki klaim yang disetujui atau tidak lagi tersedia.',
                        ]);
                    }

                    $lockedKlaim->update([
                        'status' => Klaim::STATUS_DISETUJUI,
                        'verified_by' => $user->id,
                        'waktu_verifikasi' => $now,
                        'catatan_pemeriksaan' => $catatan,
                    ]);

                    $laporan->update([
                        'status' => LaporanPenemuan::STATUS_MENUNGGU_DIAMBIL,
                    ]);

                    // Tolak klaim lain yang masih diajukan pada barang temuan yang sama.
                    Klaim::query()
                        ->where('laporan_penemuan_id', $laporan->id)
                        ->where('id', '!=', $lockedKlaim->id)
                        ->where('status', Klaim::STATUS_DIAJUKAN)
                        ->update([
                            'status' => Klaim::STATUS_DITOLAK,
                            'verified_by' => $user->id,
                            'waktu_verifikasi' => $now,
                            'catatan_pemeriksaan' => 'Ditolak otomatis karena klaim lain pada barang yang sama telah disetujui.',
                        ]);

                    return;
                }

                $lockedKlaim->update([
                    'status' => Klaim::STATUS_DITOLAK,
                    'verified_by' => $user->id,
                    'waktu_verifikasi' => $now,
                    'catatan_pemeriksaan' => $catatan,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'keputusan' => 'Barang temuan ini sudah memiliki klaim yang disetujui.',
            ]);
        }

        $pesan = $keputusan === Klaim::STATUS_DISETUJUI
            ? 'Klaim disetujui. Status barang kini Menunggu diambil dan siap untuk serah terima.'
            : 'Klaim telah ditolak dengan catatan pemeriksa.';

        return redirect()
            ->route('klaim.show', $klaim)
            ->with('success', $pesan);
    }

    // Cek apakah akun yang login berperan sebagai Resepsionis (nama role tersimpan di tabel roles).
    private function isResepsionis(User $user): bool
    {
        return $user->role?->name === 'resepsionis';
    }

    // Ambil detail laporan kehilangan terbuka yang boleh ditautkan: milik sendiri untuk User, semua untuk Resepsionis.
    private function detailKehilanganOptions(User $user): Collection
    {
        return DetailLaporanKehilangan::query()
            ->where('status', LaporanKehilangan::STATUS_TERBUKA)
            ->whereIn('laporan_kehilangan_id', LaporanKehilangan::query()
                ->when(! $this->isResepsionis($user), fn ($query) => $query->where('user_id', $user->id))
                ->select('id'))
            ->orderByDesc('id')
            ->get();
    }
}
