<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lokasi;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LokasiController extends Controller
{
    // Tampilkan daftar master lokasi gedung dengan pencarian dan pagination.
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $lokasis = Lokasi::query()
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->whereRaw('LOWER(nama_gedung) LIKE ?', [$pattern]);
            })
            ->orderByDesc('is_active')
            ->orderBy('nama_gedung')
            ->paginate(10)
            ->withQueryString();

        return view('admin.lokasis.index', [
            'lokasis' => $lokasis,
            'search' => $search,
        ]);
    }

    // Tampilkan formulir tambah data master lokasi gedung.
    public function create(): View
    {
        return view('admin.lokasis.form', [
            'lokasi' => new Lokasi(['is_active' => true]),
        ]);
    }

    // Validasi dan simpan lokasi gedung baru ke database.
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateLokasi($request);

        $lokasi = new Lokasi([
            'nama_gedung' => $data['nama_gedung'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        try {
            $lokasi->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nama_gedung' => 'Nama gedung ini sudah terdaftar.']);
        }

        return redirect()
            ->route('admin.lokasis.index')
            ->with('success', 'Data lokasi gedung berhasil ditambahkan.');
    }

    // Tampilkan detail lokasi atau arahkan ke halaman ubah sesuai alur admin.
    public function show(Lokasi $lokasi): View
    {
        return view('admin.lokasis.form', [
            'lokasi' => $lokasi,
        ]);
    }

    // Tampilkan formulir ubah lokasi gedung.
    public function edit(Lokasi $lokasi): View
    {
        return view('admin.lokasis.form', [
            'lokasi' => $lokasi,
        ]);
    }

    // Validasi dan perbarui nama gedung atau status aktifnya.
    public function update(Request $request, Lokasi $lokasi): RedirectResponse
    {
        $data = $this->validateLokasi($request, $lokasi->id);

        $lokasi->nama_gedung = $data['nama_gedung'];
        $lokasi->is_active = $request->boolean('is_active');

        try {
            $lokasi->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nama_gedung' => 'Nama gedung ini sudah terdaftar.']);
        }

        return redirect()
            ->route('admin.lokasis.index')
            ->with('success', 'Data lokasi gedung berhasil diperbarui.');
    }

    // Hapus lokasi hanya jika belum pernah dirujuk oleh laporan atau transaksi lain.
    public function destroy(Lokasi $lokasi): RedirectResponse
    {
        if ($lokasi->isUsedInTransactions()) {
            return redirect()
                ->route('admin.lokasis.index')
                ->with('error', 'Lokasi tidak bisa dihapus karena sudah dipakai pada laporan atau tempat penyimpanan. Nonaktifkan lokasi jika tidak ingin dipakai lagi.');
        }

        try {
            $lokasi->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.lokasis.index')
                ->with('error', 'Lokasi masih dirujuk data lain sehingga tidak bisa dihapus.');
        }

        return redirect()
            ->route('admin.lokasis.index')
            ->with('success', 'Data lokasi gedung berhasil dihapus.');
    }

    // Ubah status aktif/nonaktif lokasi gedung tanpa menghapus riwayat data lama.
    public function toggleStatus(Lokasi $lokasi): RedirectResponse
    {
        $lokasi->is_active = ! $lokasi->is_active;
        $lokasi->save();

        $statusLabel = $lokasi->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.lokasis.index')
            ->with('success', "{$lokasi->nama_gedung} berhasil {$statusLabel}.");
    }

    /**
     * Validasi nama gedung secara case-insensitive agar tidak terjadi duplikasi.
     *
     * @return array{nama_gedung: string}
     */
    private function validateLokasi(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_gedung.required' => 'Nama gedung wajib diisi.',
            'nama_gedung.max' => 'Nama gedung maksimal 100 karakter.',
        ]);

        $namaGedung = trim($data['nama_gedung']);

        $duplicate = Lokasi::query()
            ->whereRaw('LOWER(nama_gedung) = ?', [Str::lower($namaGedung)])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'nama_gedung' => 'Nama gedung ini sudah terdaftar.',
            ]);
        }

        return ['nama_gedung' => $namaGedung];
    }
}
