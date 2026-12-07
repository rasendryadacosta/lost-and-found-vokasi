<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KategoriController extends Controller
{
    // Tampilkan daftar master kategori barang dengan pencarian dan pagination.
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $kategoris = Kategori::query()
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = '%'.Str::lower($search).'%';
                $query->whereRaw('LOWER(nama_kategori) LIKE ?', [$pattern]);
            })
            ->orderByDesc('is_active')
            ->orderBy('nama_kategori')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategoris.index', [
            'kategoris' => $kategoris,
            'search' => $search,
        ]);
    }

    // Tampilkan formulir tambah data master kategori barang.
    public function create(): View
    {
        return view('admin.kategoris.form', [
            'kategori' => new Kategori(['is_active' => true]),
        ]);
    }

    // Validasi dan simpan kategori barang baru ke database.
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateKategori($request);

        $kategori = new Kategori([
            'nama_kategori' => $data['nama_kategori'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        try {
            $kategori->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nama_kategori' => 'Nama kategori ini sudah terdaftar.']);
        }

        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Data kategori barang berhasil ditambahkan.');
    }

    // Tampilkan formulir ubah kategori saat halaman detail resource diakses.
    public function show(Kategori $kategori): View
    {
        return view('admin.kategoris.form', [
            'kategori' => $kategori,
        ]);
    }

    // Tampilkan formulir ubah kategori barang.
    public function edit(Kategori $kategori): View
    {
        return view('admin.kategoris.form', [
            'kategori' => $kategori,
        ]);
    }

    // Validasi dan perbarui nama kategori atau status aktifnya.
    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $data = $this->validateKategori($request, $kategori->id);

        $kategori->nama_kategori = $data['nama_kategori'];
        $kategori->is_active = $request->boolean('is_active');

        try {
            $kategori->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nama_kategori' => 'Nama kategori ini sudah terdaftar.']);
        }

        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Data kategori barang berhasil diperbarui.');
    }

    // Hapus kategori hanya jika belum dirujuk oleh laporan kehilangan atau penemuan.
    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->isUsedInTransactions()) {
            return redirect()
                ->route('admin.kategoris.index')
                ->with('error', 'Kategori tidak bisa dihapus karena sudah dipakai pada laporan transaksi. Nonaktifkan kategori jika tidak ingin dipakai lagi.');
        }

        try {
            $kategori->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.kategoris.index')
                ->with('error', 'Kategori masih dirujuk data lain sehingga tidak bisa dihapus.');
        }

        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', 'Data kategori barang berhasil dihapus.');
    }

    // Ubah status aktif/nonaktif kategori tanpa menghapus riwayat laporan lama.
    public function toggleStatus(Kategori $kategori): RedirectResponse
    {
        $kategori->is_active = ! $kategori->is_active;
        $kategori->save();

        $statusLabel = $kategori->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.kategoris.index')
            ->with('success', "Kategori {$kategori->nama_kategori} berhasil {$statusLabel}.");
    }

    /**
     * Validasi nama kategori secara case-insensitive agar tidak terjadi duplikasi.
     *
     * @return array{nama_kategori: string}
     */
    private function validateKategori(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        $namaKategori = trim($data['nama_kategori']);

        $duplicate = Kategori::query()
            ->whereRaw('LOWER(nama_kategori) = ?', [Str::lower($namaKategori)])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'nama_kategori' => 'Nama kategori ini sudah terdaftar.',
            ]);
        }

        return ['nama_kategori' => $namaKategori];
    }
}
