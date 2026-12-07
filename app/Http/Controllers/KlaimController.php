<?php

namespace App\Http\Controllers;

use App\Models\DetailLaporanKehilangan;
use App\Models\Klaim;
use App\Models\LaporanKehilangan;
use App\Models\LaporanPenemuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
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
            ->with(['laporanPenemuan.kategori', 'laporanPenemuan.penerimaanTitipan.lokasi'])
            // User hanya melihat klaim miliknya, Resepsionis melihat seluruh klaim.
            ->when(! $isResepsionis, fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        return view('klaim.index', [
            'tersedias' => $tersedias,
            'riwayatKlaims' => $riwayatKlaims,
            'search' => $search,
            'isResepsionis' => $isResepsionis,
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

        // User hanya boleh membuka klaim miliknya, Resepsionis boleh membuka semua klaim.
        if (! $this->isResepsionis($user) && ! $klaim->isOwnedBy($user)) {
            abort(403);
        }

        $klaim->load([
            'laporanPenemuan.kategori',
            'laporanPenemuan.penerimaanTitipan.lokasi',
            'laporanPenemuan.penerimaanTitipan.tempatPenyimpanan',
            'detailKehilangan',
            'pencatat',
            'pemeriksa',
            'serahTerima',
        ]);

        return view('klaim.show', [
            'klaim' => $klaim,
        ]);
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
