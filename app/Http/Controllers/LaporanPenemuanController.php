<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\LaporanPenemuan;
use App\Models\Lokasi;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LaporanPenemuanController extends Controller
{
    // Tampilkan daftar laporan penemuan: User melihat miliknya sendiri, Resepsionis melihat semua laporan.
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $lokasiId = $request->query('lokasi_id');
        $kategoriId = $request->query('kategori_id');
        $status = $request->query('status');
        // User melihat semua laporan; filter "Laporan saya" membatasi ke laporan miliknya.
        $onlyMine = $user->hasRole(Role::USER) && $request->boolean('milik');

        $laporans = LaporanPenemuan::query()
            ->with(['lokasi', 'kategori', 'penemu', 'pencatat'])
            ->when($onlyMine, fn ($query) => $query->where('user_id', $user->id))
            ->when($lokasiId !== null && $lokasiId !== '', fn ($query) => $query->where('lokasi_id', (int) $lokasiId))
            ->when($kategoriId !== null && $kategoriId !== '', fn ($query) => $query->where('kategori_id', (int) $kategoriId))
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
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
            ->paginate(10)
            ->withQueryString();

        return view('laporan_penemuan.index', [
            'laporans' => $laporans,
            'lokasis' => Lokasi::query()->orderBy('nama_gedung')->get(),
            'kategoris' => Kategori::query()->orderBy('nama_kategori')->get(),
            'search' => $search,
            'selectedLokasiId' => $lokasiId,
            'selectedKategoriId' => $kategoriId,
            'selectedStatus' => $status,
            'isResepsionis' => $user->hasRole(Role::RESEPSIONIS),
            'onlyMine' => $onlyMine,
        ]);
    }

    // Tampilkan form T2 Laporan Penemuan (untuk User atau pencatatan langsung oleh Resepsionis).
    public function create(Request $request): View
    {
        return view('laporan_penemuan.create', [
            'lokasis' => Lokasi::active()->orderBy('nama_gedung')->get(),
            'kategoris' => Kategori::active()->orderBy('nama_kategori')->get(),
            'isResepsionis' => $request->user()->hasRole(Role::RESEPSIONIS),
        ]);
    }

    // Validasi gedung M1, kategori M2, unggah foto opsional, dan simpan laporan penemuan berstatus menunggu_dititipkan.
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isResepsionis = $user->hasRole(Role::RESEPSIONIS);
        $activeKategoriIds = Kategori::active()->pluck('id')->all();

        $data = $request->validate([
            'nama_gedung' => ['required', 'string', 'max:100'],
            'detail_lokasi' => ['required', 'string', 'max:255'],
            'waktu_ditemukan' => ['required', 'date'],
            'kategori_id' => ['required', 'integer', Rule::in($activeKategoriIds)],
            'nama_barang' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'nama_penemu' => [$isResepsionis ? 'required' : 'nullable', 'string', 'max:255'],
            'kontak_penemu' => ['nullable', 'string', 'max:30'],
        ], [
            'nama_gedung.required' => 'Gedung temuan wajib diisi.',
            'detail_lokasi.required' => 'Detail ruangan atau area temuan wajib diisi.',
            'waktu_ditemukan.required' => 'Waktu ditemukan wajib diisi.',
            'waktu_ditemukan.date' => 'Format waktu ditemukan tidak valid.',
            'kategori_id.required' => 'Kategori barang wajib dipilih.',
            'kategori_id.in' => 'Kategori barang tidak ditemukan atau sedang nonaktif.',
            'nama_barang.required' => 'Nama barang temuan wajib diisi.',
            'deskripsi.required' => 'Deskripsi barang temuan wajib diisi.',
            'foto.image' => 'File foto barang harus berupa gambar.',
            'foto.mimes' => 'Format foto yang didukung: JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto barang maksimal 2 MB.',
            'nama_penemu.required' => 'Nama penemu wajib diisi saat mencatat laporan langsung.',
        ]);

        // Cocokkan input nama gedung dengan daftar gedung aktif pada master M1.
        $namaGedungInput = Str::lower(trim($data['nama_gedung']));
        $lokasi = Lokasi::active()
            ->whereRaw('LOWER(nama_gedung) = ?', [$namaGedungInput])
            ->first();

        if (! $lokasi) {
            $available = Lokasi::active()->orderBy('nama_gedung')->pluck('nama_gedung')->implode(', ');

            throw ValidationException::withMessages([
                'nama_gedung' => $available !== ''
                    ? "Gedung tidak ditemukan atau nonaktif. Pilihan gedung aktif: {$available}."
                    : 'Belum ada gedung aktif di master lokasi.',
            ]);
        }

        $namaPenemu = $isResepsionis
            ? trim((string) $data['nama_penemu'])
            : (isset($data['nama_penemu']) && trim($data['nama_penemu']) !== '' ? trim($data['nama_penemu']) : $user->name);

        $kontakPenemu = isset($data['kontak_penemu']) && trim($data['kontak_penemu']) !== ''
            ? trim($data['kontak_penemu'])
            : ($isResepsionis ? null : $user->phone);

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('laporan-penemuan', 'public')
            : null;

        $laporan = LaporanPenemuan::query()->create([
            'user_id' => $isResepsionis ? null : $user->id,
            'recorded_by' => $user->id,
            'lokasi_id' => $lokasi->id,
            'kategori_id' => (int) $data['kategori_id'],
            'nama_barang' => trim($data['nama_barang']),
            'deskripsi' => trim($data['deskripsi']),
            'detail_lokasi' => trim($data['detail_lokasi']),
            'waktu_ditemukan' => $data['waktu_ditemukan'],
            'foto_path' => $fotoPath,
            'nama_penemu' => $namaPenemu,
            'kontak_penemu' => $kontakPenemu,
            'status' => LaporanPenemuan::STATUS_MENUNGGU_DITITIPKAN,
        ]);

        return redirect()
            ->route('laporan-penemuan.show', $laporan)
            ->with('success', 'Laporan penemuan berhasil disimpan.');
    }

    // Tampilkan rincian laporan penemuan dengan cek kepemilikan untuk role User.
    public function show(Request $request, LaporanPenemuan $laporanPenemuan): View
    {
        $user = $request->user();

        $laporanPenemuan->load(['lokasi', 'kategori', 'penemu', 'pencatat']);

        return view('laporan_penemuan.show', [
            'laporan' => $laporanPenemuan,
            'isResepsionis' => $user->hasRole(Role::RESEPSIONIS),
            // Kontak penemu hanya untuk penemu sendiri dan Resepsionis.
            'canSeeContact' => $user->hasRole(Role::RESEPSIONIS) || $laporanPenemuan->isOwnedBy($user),
            'canClaim' => $laporanPenemuan->status === LaporanPenemuan::STATUS_TERSEDIA_DIKLAIM,
        ]);
    }
}
