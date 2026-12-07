<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lokasi;
use App\Models\TempatPenyimpanan;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TempatPenyimpananController extends Controller
{
    // Tampilkan daftar master M3 tempat penyimpanan dengan filter gedung, pencarian, dan pagination.
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $lokasiId = $request->query('lokasi_id');

        $tempatPenyimpanans = TempatPenyimpanan::query()
            ->with('lokasi')
            ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw('LOWER(nama_tempat) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(keterangan, \'\')) LIKE ?', [$pattern])
                        ->orWhereHas('lokasi', fn ($lokasiQuery) => $lokasiQuery->whereRaw('LOWER(nama_gedung) LIKE ?', [$pattern]));
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('lokasi_id')
            ->orderBy('nama_tempat')
            ->paginate(10)
            ->withQueryString();

        return view('admin.tempat_penyimpanans.index', [
            'tempatPenyimpanans' => $tempatPenyimpanans,
            'lokasis' => Lokasi::query()->orderBy('nama_gedung')->get(),
            'search' => $search,
            'selectedLokasiId' => $lokasiId,
        ]);
    }

    // Tampilkan formulir tambah data master M3 tempat penyimpanan.
    public function create(): View
    {
        return view('admin.tempat_penyimpanans.form', [
            'tempatPenyimpanan' => new TempatPenyimpanan(['is_active' => true]),
            'lokasis' => Lokasi::active()->orderBy('nama_gedung')->get(),
        ]);
    }

    // Validasi dan simpan tempat penyimpanan baru ke database.
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTempatPenyimpanan($request);

        $tempatPenyimpanan = new TempatPenyimpanan([
            'lokasi_id' => $data['lokasi_id'],
            'nama_tempat' => $data['nama_tempat'],
            'keterangan' => $data['keterangan'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        try {
            $tempatPenyimpanan->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nama_tempat' => 'Nama tempat penyimpanan sudah terdaftar di gedung tersebut.',
            ]);
        }

        return redirect()
            ->route('admin.tempat-penyimpanans.index')
            ->with('success', 'Data tempat penyimpanan berhasil ditambahkan.');
    }

    // Tampilkan formulir detail/ubah tempat penyimpanan sesuai alur admin.
    public function show(TempatPenyimpanan $tempatPenyimpanan): View
    {
        return $this->edit($tempatPenyimpanan);
    }

    // Tampilkan formulir ubah tempat penyimpanan.
    public function edit(TempatPenyimpanan $tempatPenyimpanan): View
    {
        $lokasis = Lokasi::query()
            ->where(function ($query) use ($tempatPenyimpanan): void {
                $query->where('is_active', true)
                    ->orWhere('id', $tempatPenyimpanan->lokasi_id);
            })
            ->orderBy('nama_gedung')
            ->get();

        return view('admin.tempat_penyimpanans.form', [
            'tempatPenyimpanan' => $tempatPenyimpanan,
            'lokasis' => $lokasis,
        ]);
    }

    // Validasi dan perbarui data tempat penyimpanan.
    public function update(Request $request, TempatPenyimpanan $tempatPenyimpanan): RedirectResponse
    {
        $data = $this->validateTempatPenyimpanan($request, $tempatPenyimpanan);

        $tempatPenyimpanan->fill([
            'lokasi_id' => $data['lokasi_id'],
            'nama_tempat' => $data['nama_tempat'],
            'keterangan' => $data['keterangan'],
            'is_active' => $request->boolean('is_active'),
        ]);

        try {
            $tempatPenyimpanan->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nama_tempat' => 'Nama tempat penyimpanan sudah terdaftar di gedung tersebut.',
            ]);
        }

        return redirect()
            ->route('admin.tempat-penyimpanans.index')
            ->with('success', 'Data tempat penyimpanan berhasil diperbarui.');
    }

    // Hapus tempat penyimpanan hanya jika belum dirujuk oleh transaksi T3 penerimaan titipan.
    public function destroy(TempatPenyimpanan $tempatPenyimpanan): RedirectResponse
    {
        if ($tempatPenyimpanan->isUsedInTransactions()) {
            return redirect()
                ->route('admin.tempat-penyimpanans.index')
                ->with('error', 'Tempat penyimpanan tidak bisa dihapus karena sudah dipakai pada transaksi penerimaan titipan. Nonaktifkan tempat penyimpanan jika tidak ingin dipakai lagi.');
        }

        try {
            $tempatPenyimpanan->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.tempat-penyimpanans.index')
                ->with('error', 'Tempat penyimpanan masih dirujuk transaksi lain sehingga tidak bisa dihapus.');
        }

        return redirect()
            ->route('admin.tempat-penyimpanans.index')
            ->with('success', 'Data tempat penyimpanan berhasil dihapus.');
    }

    // Ubah status aktif/nonaktif tempat penyimpanan tanpa menghapus riwayat penitipan lama.
    public function toggleStatus(TempatPenyimpanan $tempatPenyimpanan): RedirectResponse
    {
        $tempatPenyimpanan->is_active = ! $tempatPenyimpanan->is_active;
        $tempatPenyimpanan->save();

        $statusLabel = $tempatPenyimpanan->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.tempat-penyimpanans.index')
            ->with('success', "{$tempatPenyimpanan->nama_tempat} berhasil {$statusLabel}.");
    }

    /**
     * Validasi gedung M1 aktif dan cegah duplikasi nama tempat di gedung yang sama.
     *
     * @return array{lokasi_id: int, nama_tempat: string, keterangan: ?string}
     */
    private function validateTempatPenyimpanan(Request $request, ?TempatPenyimpanan $existing = null): array
    {
        $allowedLokasiIds = Lokasi::query()
            ->where(function ($query) use ($existing): void {
                $query->where('is_active', true);
                if ($existing !== null) {
                    $query->orWhere('id', $existing->lokasi_id);
                }
            })
            ->pluck('id')
            ->all();

        $data = $request->validate([
            'lokasi_id' => ['required', 'integer', Rule::in($allowedLokasiIds)],
            'nama_tempat' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'lokasi_id.required' => 'Gedung lokasi (M1) wajib dipilih.',
            'lokasi_id.in' => 'Gedung lokasi tidak ditemukan atau sedang nonaktif.',
            'nama_tempat.required' => 'Nama tempat penyimpanan wajib diisi.',
            'nama_tempat.max' => 'Nama tempat penyimpanan maksimal 100 karakter.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        $lokasiId = (int) $data['lokasi_id'];
        $namaTempat = trim($data['nama_tempat']);
        $keterangan = isset($data['keterangan']) && trim($data['keterangan']) !== ''
            ? trim($data['keterangan'])
            : null;

        $duplicate = TempatPenyimpanan::query()
            ->where('lokasi_id', $lokasiId)
            ->whereRaw('LOWER(nama_tempat) = ?', [Str::lower($namaTempat)])
            ->when($existing !== null, fn ($query) => $query->where('id', '!=', $existing->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'nama_tempat' => 'Nama tempat penyimpanan sudah terdaftar di gedung tersebut.',
            ]);
        }

        return [
            'lokasi_id' => $lokasiId,
            'nama_tempat' => $namaTempat,
            'keterangan' => $keterangan,
        ];
    }
}
